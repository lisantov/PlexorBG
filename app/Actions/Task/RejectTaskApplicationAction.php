<?php

namespace App\Actions\Task;

use App\Enums\TaskStatus;
use App\Models\Task;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class RejectTaskApplicationAction
{
    public function execute(Task $task): void
    {
        if ($task->status() !== TaskStatus::CREATED) {
            throw (new ModelNotFoundException)->setModel(Task::class, [$task->getKey()]);
        }

        $task->update(['status' => TaskStatus::REJECTED]);
    }
}
