<?php

namespace App\Actions\Task;

use App\Enums\TaskStatus;
use App\Models\Task;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class ApproveTaskApplicationAction
{
    /**
     * Одобряет заявку и при необходимости обновляет эталонный код и ответ.
     *
     * @param  array{reference_code?: string|null, answer?: string|null}  $edits
     */
    public function execute(Task $task, array $edits): void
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

    /**
     * Проверяет, что заявка ещё не рассмотрена.
     */
    private function ensurePending(Task $task): void
    {
        if ($task->status() !== TaskStatus::CREATED) {
            throw (new ModelNotFoundException)->setModel(Task::class, [$task->getKey()]);
        }
    }
}