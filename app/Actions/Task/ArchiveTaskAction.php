<?php

namespace App\Actions\Task;

use App\Enums\TaskStatus;
use App\Models\Task;

class ArchiveTaskAction
{
    /**
     * Переводит тренажёр в архив вместо физического удаления.
     */
    public function execute(Task $task): void
    {
        $task->update(['status' => TaskStatus::ARCHIVED]);
    }
}