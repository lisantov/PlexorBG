<?php

namespace App\Actions\Task;

use App\Models\Task;

class UpdateTaskAction
{
    /**
     * Обновляет поля тренажёра из проверенных данных формы.
     *
     * @param  array{title: string, description: string, content: string, reference_code: string, answer: string}  $data
     */
    public function execute(Task $task, array $data): void
    {
        $task->update([
            'title' => $data['title'],
            'description' => $data['description'],
            'content' => $data['content'],
            'reference_code' => $data['reference_code'],
            'answer' => $data['answer'],
        ]);
    }
}