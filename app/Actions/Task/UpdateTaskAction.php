<?php

namespace App\Actions\Task;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Support\TaskFieldSanitizer;

class UpdateTaskAction
{
    /**
     * Обновляет поля тренажёра из проверенных данных формы.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(Task $task, array $data): void
    {
        $data = TaskFieldSanitizer::sanitize($data);

        $updates = [
            'title' => $data['title'],
            'description' => $data['description'],
            'content' => $data['content'],
            'reference_code' => $data['reference_code'],
            'function_parameters' => $data['function_parameters'],
            'sample_input' => $data['sample_input'] ?? null,
            'answer' => $data['answer'],
        ];

        if (isset($data['status'])) {
            $updates['status'] = $data['status'];
        }

        $task->update($updates);
    }
}