<?php

namespace App\Services;

use App\Enums\TaskStatus;
use App\Models\Commentary;
use App\Models\Solution;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Carbon;

class TaskService
{
    /**
     * Возвращает топ тренажёров по лайкам за указанный период.
     *
     * @return list<array<string, mixed>>
     */
    public function topTrainersSince(Carbon $since): array
    {
        return array_values(Task::query()
            ->with('user:id,login')
            ->where('status', TaskStatus::APPROVED)
            ->withCount([
                'likes as period_likes_count' => fn ($query) => $query->where(
                    'created_at',
                    '>=',
                    $since
                ),
            ])
            ->orderByDesc('period_likes_count')
            ->latest()
            ->limit(3)
            ->get()
            ->map(fn (Task $task) => [
                'id' => $task->id,
                'title' => $task->title,
                'description' => $task->description,
                'likes_count' => (int) $task->getAttribute('period_likes_count'),
            ])
            ->all());
    }

    /**
     * Формирует список опубликованных тренажёров для каталога.
     *
     * @return array{items: list<array<string, mixed>>, sort: string, search: string}
     */
    public function listApprovedForIndex(string $sort, string $search, ?User $user): array
    {
        $sort = $this->normalizeSort($sort);
        $search = $this->normalizeSearch($search);

        $query = Task::query()
            ->where('status', TaskStatus::APPROVED)
            ->withCount('comments')
            ->withLikeMeta($user);

        $query->whereTitleContains($search);

        if ($sort === 'likes') {
            $query->orderByDesc('likes_count')->latest();
        } else {
            $query->latest();
        }

        $items = $query->get()->map(fn (Task $task) => [
                'id' => $task->id,
                'title' => $task->title,
                'description' => $task->description,
                'created_at' => $task->created_at?->toIso8601String(),
                'comments_count' => $task->comments_count,
                ...$task->likeProps(),
            ]);

        return [
            'items' => $items->values()->all(),
            'sort' => $sort,
            'search' => $search,
        ];
    }

    /**
     * Собирает данные для страницы опубликованного тренажёра.
     *
     * @return array<string, mixed>
     */
    public function showApprovedPayload(
        Task $task,
        ?User $user,
        string $tab,
        string $solutionSort,
        CommentaryService $comments,
    ): array {
        if ($task->status() !== TaskStatus::APPROVED) {
            abort(404);
        }

        if (! in_array($tab, ['task', 'solutions', 'comments'], true)) {
            $tab = 'task';
        }

        $solutionSort = $this->normalizeSort($solutionSort);

        $task->loadCount('likes');

        if ($user) {
            $task->setAttribute(
                'liked_by_user',
                $task->likes()->where('user_id', $user->id)->exists()
            );
        }

        $flatTaskComments = $comments->flatFor($task, $user);

        $solutionsQuery = Solution::query()
            ->where('task_id', $task->id)
            ->with('user:id,login')
            ->withCount('comments')
            ->withLikeMeta($user);

        if ($solutionSort === 'likes') {
            $solutionsQuery->orderByDesc('likes_count')->latest();
        } else {
            $solutionsQuery->latest();
        }

        $solutions = $solutionsQuery->get();

        $commentsBySolution = Commentary::query()
            ->where('commentable_type', Solution::class)
            ->whereIn('commentable_id', $solutions->pluck('id'))
            ->with('user:id,login')
            ->withLikeMeta($user)
            ->orderBy('created_at')
            ->get()
            ->groupBy('commentable_id');

        $solutionsPayload = $solutions->map(function (Solution $solution) use ($commentsBySolution) {
            $flat = $commentsBySolution->get($solution->id, collect());

            return [
                'id' => $solution->id,
                'author' => $solution->user?->login,
                'code' => $solution->code,
                'created_at' => $solution->created_at?->toIso8601String(),
                'comments' => Commentary::toTree($flat),
                'comments_count' => $flat->count(),
                ...$solution->likeProps(),
            ];
        });

        return [
            'tab' => $tab,
            'solution_sort' => $solutionSort,
            'trainer' => [
                'id' => $task->id,
                'title' => $task->title,
                'description' => $task->description,
                'content' => $task->content,
                'created_at' => $task->created_at?->toIso8601String(),
                ...$task->likeProps(),
            ],
            'solutions' => $solutionsPayload->values()->all(),
            'solutions_count' => $solutionsPayload->count(),
            'comments' => Commentary::toTree($flatTaskComments),
            'comments_count' => $flatTaskComments->count(),
        ];
    }

    /**
     * Возвращает заявки пользователя на создание тренажёров.
     *
     * @return list<array<string, mixed>>
     */
    public function userApplications(User $user): array
    {
        return Task::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [
                TaskStatus::CREATED,
                TaskStatus::APPROVED,
                TaskStatus::REJECTED,
                TaskStatus::ARCHIVED,
            ])
            ->latest()
            ->get()
            ->map(fn (Task $task) => [
                'id' => $task->id,
                'title' => $task->title,
                'description' => $task->description,
                'status' => $task->status()->value,
                'created_at' => $task->created_at?->toIso8601String(),
            ])
            ->all();
    }

    /**
     * Список опубликованных тренажёров для админ-панели.
     *
     * @return list<array<string, mixed>>
     */
    public function listForAdmin(?TaskStatus $status = null): array
    {
        $query = Task::query()->latest();

        if ($status !== null) {
            $query->where('status', $status);
        }

        return $query
            ->get()
            ->map(fn (Task $item) => [
                'id' => $item->id,
                'title' => $item->title,
                'description' => $item->description,
                'status' => $item->status()->value,
                'created_at' => $item->created_at?->toIso8601String(),
            ])
            ->all();
    }

    /**
     * Разбирает параметр фильтра статуса тренажёров в админ-панели.
     */
    public function parseAdminStatusFilter(string $value): ?TaskStatus
    {
        if ($value === '' || $value === 'all') {
            return null;
        }

        return TaskStatus::tryFrom($value);
    }

    /**
     * Список ожидающих заявок на тренажёры для админ-панели.
     *
     * @return list<array<string, mixed>>
     */
    public function listPendingApplicationsForAdmin(): array
    {
        return $this->mapPendingApplicationList(
            Task::query()
                ->where('status', TaskStatus::CREATED)
                ->whereHas('user.role', fn ($query) => $query->where('name', '!=', 'Admin'))
        );
    }

    /**
     * Список ожидающих заявок для модератора (без собственных заявок).
     *
     * @return list<array<string, mixed>>
     */
    public function listPendingApplicationsForModerator(User $moderator): array
    {
        return $this->mapPendingApplicationList(
            Task::query()
                ->where('status', TaskStatus::CREATED)
                ->where('user_id', '!=', $moderator->id)
                ->whereHas('user.role', fn ($query) => $query->where('name', '!=', 'Admin'))
        );
    }

    /**
     * Проверяет, что пользователь может рассматривать конкретную заявку.
     */
    public function ensureUserCanModerateApplication(Task $task, User $user): void
    {
        $this->ensurePendingApplication($task);

        if (! $user->canModerateTrainerApplications()) {
            abort(403);
        }

        if ($user->isModerator() && ! $user->isAdmin() && $task->user_id === $user->id) {
            abort(404);
        }
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<Task>  $query
     * @return list<array<string, mixed>>
     */
    private function mapPendingApplicationList($query): array
    {
        return $query
            ->with('user:id,login')
            ->latest()
            ->get()
            ->map(fn (Task $item) => [
                'id' => $item->id,
                'title' => $item->title,
                'description' => $item->description,
                'author' => $item->user?->login,
                'created_at' => $item->created_at?->toIso8601String(),
            ])
            ->all();
    }

    /**
     * Проверяет, что заявка находится в статусе ожидания рассмотрения.
     */
    public function ensurePendingApplication(Task $task): void
    {
        if ($task->status() !== TaskStatus::CREATED) {
            abort(404);
        }
    }

    /**
     * Формирует данные тренажёра для страницы решения задачи.
     *
     * @return array<string, mixed>
     */
    public function solveTrainerPayload(Task $task): array
    {
        return [
            'id' => $task->id,
            'title' => $task->title,
            'description' => $task->description,
            'content' => $task->content,
        ];
    }

    /**
     * Приводит параметр сортировки к допустимому значению.
     */
    private function normalizeSort(string $sort): string
    {
        if (! in_array($sort, ['latest', 'likes'], true)) {
            return 'latest';
        }

        return $sort;
    }

    /**
     * Обрезает строку поиска до допустимой длины.
     */
    private function normalizeSearch(string $search): string
    {
        $search = trim($search);

        if (strlen($search) > 100) {
            $search = mb_substr($search, 0, 100);
        }

        return $search;
    }
}