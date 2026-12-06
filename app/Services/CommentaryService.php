<?php

namespace App\Services;

use App\Models\Commentary;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class CommentaryService
{
    /**
     * Создаёт комментарий к полиморфной сущности.
     */
    public function store(Model $commentable, User $user, string $content, ?string $parentId = null): Commentary
    {
        return $commentable->comments()->create([
            'user_id' => $user->id,
            'content' => $content,
            'parent_id' => $parentId,
        ]);
    }

    /**
     * Загружает плоский список комментариев с автором для сущности.
     *
     * @return Collection<int, Commentary>
     */
    public function flatFor(Model $commentable): Collection
    {
        return Commentary::query()
            ->whereMorphedTo('commentable', $commentable)
            ->with('user:id,login')
            ->orderBy('created_at')
            ->get();
    }

    /**
     * Строит древовидное представление комментариев для фронтенда.
     *
     * @return list<array<string, mixed>>
     */
    public function treeFor(Model $commentable): array
    {
        return Commentary::toTree($this->flatFor($commentable));
    }
}