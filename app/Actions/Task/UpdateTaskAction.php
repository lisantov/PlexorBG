<?php

namespace App\Actions\Task;

use App\Enums\TaskStatus;
use App\Models\Task;

class UpdateTaskAction
{
    /**
     * Обновляет поля тренажёра из проверенных данных формы.
     *
     * @param  array{title: string, description: string, content: string, reference_code: string, answer: string, status?: TaskStatus}  $data
     */
    public function execute(Task $task, array $data): void
    {
        $updates = [
            'title' => $data['title'],
            'description' => $data['description'],
            'content' => $data['content'],
            'reference_code' => $data['reference_code'],
            'answer' => $data['answer'],
        ];

        if (isset($data['status'])) {
            $updates['status'] = $data['status'];
        }

        $task->update($updates);
    }
}