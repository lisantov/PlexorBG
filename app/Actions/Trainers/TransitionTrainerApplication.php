<?php

namespace App\Actions\Trainers;

use App\Enums\TaskStatus;
use App\Models\Task;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class TransitionTrainerApplication
{
    /**
     * @param  array{reference_code?: string|null, answer?: string|null}  $edits
     */
    public function approve(Task $task, array $edits): void
    {
        $this->ensurePending($task);

        $updates = ['status' => TaskStatus::APPROVED];

        foreach (['reference_code', 'answer'] as $field) {
            if (isset($edits[$field]) && trim($edits[$field]) !== '') {
                $updates[$field] = $edits[$field];
            }
        }

        $task->update($updates);
    }

    public function reject(Task $task): void
    {
        $this->ensurePending($task);

        $task->update(['status' => TaskStatus::REJECTED]);
    }

    private function ensurePending(Task $task): void
    {
        if ($task->status() !== TaskStatus::CREATED) {
            throw (new ModelNotFoundException)->setModel(Task::class, [$task->getKey()]);
        }
    }
}
