<?php

namespace App\Services;

use App\Enums\TaskStatus;
use App\Models\Solution;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class LikeService
{
    /**
     * Переключает лайк пользователя для переданной сущности.
     */
    public function toggle(Model $likeable, User $user): void
    {
        $existing = $likeable->likes()->where('user_id', $user->id)->first();

        if ($existing) {
            $existing->delete();

            return;
        }

        $likeable->likes()->create(['user_id' => $user->id]);
    }

    /**
     * Проверяет, что тренажёр опубликован и доступен для социальных действий.
     */
    public function ensureTaskIsApproved(Task $task): void
    {
        if ($task->status() !== TaskStatus::APPROVED) {
            abort(404);
        }
    }

    /**
     * Проверяет, что решение принадлежит опубликованному тренажёру.
     */
    public function ensureSolutionIsPublic(Solution $solution): void
    {
        $solution->loadMissing('task');
        $this->ensureTaskIsApproved($solution->task);
    }
}