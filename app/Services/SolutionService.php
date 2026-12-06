<?php

namespace App\Services;

use App\Enums\SolutionSessionStatus;
use App\Enums\TaskStatus;
use App\Models\Solution;
use App\Models\SolutionSession;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

class SolutionService
{
    /**
     * Список опубликованных решений пользователя для профиля.
     *
     * @return list<array<string, mixed>>
     */
    public function listForProfile(User $user): array
    {
        return Solution::query()
            ->where('user_id', $user->id)
            ->with('task:id,title')
            ->latest()
            ->get()
            ->map(fn (Solution $solution) => [
                'id' => $solution->id,
                'code' => $solution->code,
                'created_at' => $solution->created_at?->toIso8601String(),
                'trainer_id' => $solution->task_id,
                'trainer_title' => $solution->task?->title,
            ])
            ->all();
    }

    /**
     * Находит активную сессию или создаёт новую для пользователя и тренажёра.
     */
    public function findOrCreateSession(User $user, Task $task): SolutionSession
    {
        $this->ensureSolvable($task);

        $existing = $this->activeSessionQuery($user, $task)->first();

        if ($existing !== null) {
            return $existing;
        }

        return SolutionSession::query()->create([
            'user_id' => $user->id,
            'task_id' => $task->id,
            'status' => SolutionSessionStatus::IN_PROGRESS,
            'payload' => '',
        ]);
    }

    /**
     * Сохраняет код решения и создаёт запись решения в транзакции.
     */
    public function submit(User $user, Task $task, string $code): void
    {
        $this->ensureSolvable($task);

        DB::transaction(function () use ($user, $task, $code): void {
            $session = $this->activeSessionFor($user, $task);
            $session->update(['payload' => $code]);

            Solution::query()->create([
                'user_id' => $user->id,
                'task_id' => $task->id,
                'session_id' => $session->id,
                'code' => $code,
            ]);
        });
    }

    /**
     * Завершает активную сессию решения, при необходимости сохраняя код.
     */
    public function finish(User $user, Task $task, ?string $code): void
    {
        $this->ensureSolvable($task);

        $updates = ['status' => SolutionSessionStatus::FINISHED];
        if ($code !== null) {
            $updates['payload'] = $code;
        }

        $this->activeSessionFor($user, $task)->update($updates);
    }

    /**
     * Сбрасывает код в активной сессии решения.
     */
    public function reset(User $user, Task $task): void
    {
        $this->ensureSolvable($task);

        $this->activeSessionFor($user, $task)->update(['payload' => '']);
    }

    /**
     * Проверяет, что тренажёр опубликован и доступен для решения.
     */
    private function ensureSolvable(Task $task): void
    {
        if ($task->status() !== TaskStatus::APPROVED) {
            throw (new ModelNotFoundException)->setModel(Task::class, $task->getKey());
        }
    }

    /**
     * Возвращает активную сессию или выбрасывает исключение, если её нет.
     */
    private function activeSessionFor(User $user, Task $task): SolutionSession
    {
        return $this->activeSessionQuery($user, $task)->firstOrFail();
    }

    /**
     * Строит запрос для поиска незавершённой сессии пользователя.
     *
     * @return Builder<SolutionSession>
     */
    private function activeSessionQuery(User $user, Task $task): Builder
    {
        return SolutionSession::query()
            ->where('task_id', $task->id)
            ->where('user_id', $user->id)
            ->where('status', SolutionSessionStatus::IN_PROGRESS);
    }
}