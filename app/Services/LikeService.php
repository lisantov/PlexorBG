<?php

namespace App\Services;

use App\Enums\TaskStatus;
use App\Models\Solution;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class LikeService
{
    public function toggle(Model $likeable, User $user): void
    {
        $existing = $likeable->likes()->where('user_id', $user->id)->first();

        if ($existing) {
            $existing->delete();

            return;
        }

        $likeable->likes()->create(['user_id' => $user->id]);
    }

    public function ensureTaskIsApproved(Task $task): void
    {
        if ($task->status() !== TaskStatus::APPROVED) {
            abort(404);
        }
    }

    public function ensureSolutionIsPublic(Solution $solution): void
    {
        $solution->loadMissing('task');
        $this->ensureTaskIsApproved($solution->task);
    }
}
