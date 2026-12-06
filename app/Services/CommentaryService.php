<?php

namespace App\Services;

use App\Models\Commentary;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class CommentaryService
{
    public function store(Model $commentable, User $user, string $content, ?string $parentId = null): Commentary
    {
        return $commentable->comments()->create([
            'user_id' => $user->id,
            'content' => $content,
            'parent_id' => $parentId,
        ]);
    }

    public function flatFor(Model $commentable, ?User $user = null): Collection
    {
        return Commentary::query()
            ->whereMorphedTo('commentable', $commentable)
            ->with('user:id,login')
            ->withLikeMeta($user)
            ->orderBy('created_at')
            ->get();
    }

    public function treeFor(Model $commentable, ?User $user = null): array
    {
        return Commentary::toTree($this->flatFor($commentable, $user));
    }
}
