<?php

namespace App\Services;

use App\Enums\NewsStatus;
use App\Models\Commentary;
use App\Models\News;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class NewsService
{
    /**
     * Возвращает последние новости для главной страницы.
     *
     * @return list<array<string, mixed>>
     */
    public function latestForHome(int $limit = 3): array
    {
        return $this->publishedQuery()
            ->latest()
            ->limit($limit)
            ->get()
            ->map(fn (News $news) => $this->homeCard($news))
            ->all();
    }

    /**
     * Формирует список новостей для публичного каталога.
     *
     * @return array{items: list<array<string, mixed>>, sort: string, search: string}
     */
    public function listForIndex(string $sort, string $search, ?User $user): array
    {
        $sort = $this->normalizeSort($sort);
        $search = $this->normalizeSearch($search);

        $query = $this->publishedQuery()
            ->with('author:id,login')
            ->withCount('comments')
            ->withLikeMeta($user);

        $query->whereTitleContains($search);

        if ($sort === 'likes') {
            $query->orderByDesc('likes_count')->latest();
        } else {
            $query->latest();
        }

        $items = $query->get()->map(fn (News $news) => $this->indexCard($news));

        return [
            'items' => $items->values()->all(),
            'sort' => $sort,
            'search' => $search,
        ];
    }

    /**
     * Собирает данные для страницы одной новости.
     *
     * @return array{news: array<string, mixed>, comments: list<array<string, mixed>>, comments_count: int}
     */
    public function showPayload(News $news, ?User $user, CommentaryService $comments): array
    {
        $news->load('author:id,login');
        $news->loadCount('likes');

        if ($user) {
            $news->setAttribute(
                'liked_by_user',
                $news->likes()->where('user_id', $user->id)->exists()
            );
        }

        $flat = $comments->flatFor($news, $user);

        return [
            'news' => $this->detailCard($news),
            'comments' => Commentary::toTree($flat),
            'comments_count' => $flat->count(),
        ];
    }

    /**
     * Возвращает новости для вкладки админ-панели.
     *
     * @return list<array<string, mixed>>
     */
    public function listForAdmin(?NewsStatus $status, string $search, string $sort): array
    {
        $search = $this->normalizeSearch($search);
        $sort = $this->normalizeSort($sort);

        $query = News::query()
            ->with('author:id,login')
            ->withCount('likes');

        if ($status !== null) {
            $query->where('status', $status);
        }

        $query->whereTitleContains($search);

        if ($sort === 'likes') {
            $query->orderByDesc('likes_count')->latest();
        } else {
            $query->latest();
        }

        return $query
            ->get()
            ->map(fn (News $item) => [
                'id' => $item->id,
                'title' => $item->title,
                'author' => $item->author?->login,
                'status' => $item->status()->value,
                'created_at' => $item->created_at?->toIso8601String(),
            ])
            ->all();
    }

    /**
     * Разбирает параметр фильтра статуса новостей в админ-панели.
     */
    public function parseAdminStatusFilter(string $value): ?NewsStatus
    {
        if ($value === '' || $value === 'all') {
            return null;
        }

        return NewsStatus::tryFrom($value);
    }

    /**
     * Проверяет, доступна ли новость для публичного просмотра.
     */
    public function ensurePubliclyVisible(News $news, ?User $user): void
    {
        if ($news->status() === NewsStatus::PUBLISHED) {
            return;
        }

        if ($user?->isAdmin()) {
            return;
        }

        abort(404);
    }

    /**
     * Сохраняет изображение новости на диск public.
     */
    public function storeImage(UploadedFile $file): string
    {
        $path = $file->store('news', 'public');

        if ($path === false) {
            throw new \RuntimeException('Unable to store news image.');
        }

        return $path;
    }

    /**
     * Удаляет файл изображения, если он существует.
     */
    public function deleteImage(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * Приводит параметр сортировки к допустимому значению.
     */
    public function normalizeSort(string $sort): string
    {
        if (! in_array($sort, ['latest', 'likes'], true)) {
            return 'latest';
        }

        return $sort;
    }

    /**
     * Обрезает строку поиска до допустимой длины.
     */
    public function normalizeSearch(string $search): string
    {
        $search = trim($search);

        if (strlen($search) > 100) {
            $search = mb_substr($search, 0, 100);
        }

        return $search;
    }

    /**
     * Базовый запрос только для опубликованных новостей.
     */
    private function publishedQuery()
    {
        return News::query()->where('status', NewsStatus::PUBLISHED);
    }

    /**
     * Формирует карточку новости для главной страницы.
     *
     * @return array<string, mixed>
     */
    private function homeCard(News $news): array
    {
        return [
            'id' => $news->id,
            'title' => $news->title,
            'image_url' => $news->imageUrl(),
            'created_at' => $news->created_at?->toIso8601String(),
        ];
    }

    /**
     * Формирует карточку новости для списка.
     *
     * @return array<string, mixed>
     */
    private function indexCard(News $news): array
    {
        return [
            'id' => $news->id,
            'title' => $news->title,
            'content' => $news->content,
            'image_url' => $news->imageUrl(),
            'author' => $news->author?->login,
            'created_at' => $news->created_at?->toIso8601String(),
            'comments_count' => $news->comments_count,
            ...$news->likeProps(),
        ];
    }

    /**
     * Формирует полное описание новости для страницы просмотра.
     *
     * @return array<string, mixed>
     */
    private function detailCard(News $news): array
    {
        return [
            'id' => $news->id,
            'title' => $news->title,
            'content' => $news->content,
            'image_url' => $news->imageUrl(),
            'author' => $news->author?->login,
            'created_at' => $news->created_at?->toIso8601String(),
            ...$news->likeProps(),
        ];
    }
}
