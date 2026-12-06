<?php

namespace App\Actions\Task;

use App\Models\Task;

class DeleteTaskAction
{
    /**
     * Удаляет тренажёр из базы данных.
     */
    public function execute(Task $task): void
    {
        $task->delete();
    }
}