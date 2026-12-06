<?php

namespace App\Actions\Task;

use App\Enums\TaskStatus;
use App\Models\Task;

class ArchiveTaskAction
{
    public function execute(Task $task): void
    {
        $task->update(['status' => TaskStatus::ARCHIVED]);
    }
}
