<?php

namespace App\Actions\Task;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use App\Support\TaskFieldSanitizer;
use InvalidArgumentException;

class CreateTaskAction
{
    /**
     * Создаёт тренажёр или заявку с указанным статусом.
     *
     * @param  array<string, mixed>  $fields
     */
    public function execute(User $author, array $fields, TaskStatus $status): Task
    {
        $fields = TaskFieldSanitizer::sanitize($fields);

        return Task::query()->create([
            'user_id' => $author->id,
            'title' => $this->requiredString($fields, 'title'),
            'description' => $this->requiredString($fields, 'description'),
            'content' => $this->requiredString($fields, 'content'),
            'reference_code' => $this->optionalString($fields, 'reference_code'),
            'function_parameters' => $this->requiredString($fields, 'function_parameters'),
            'sample_input' => $this->nullableString($fields, 'sample_input'),
            'answer' => $this->requiredString($fields, 'answer'),
            'status' => $status,
        ]);
    }

    /**
     * Извлекает обязательное строковое поле из массива данных.
     *
     * @param  array<string, mixed>  $fields
     */
    private function requiredString(array $fields, string $name): string
    {
        $value = $fields[$name] ?? null;

        if (! is_string($value)) {
            throw new InvalidArgumentException("Task field {$name} must be a string.");
        }

        return $value;
    }

    /**
     * Извлекает необязательное строковое поле с пустой строкой по умолчанию.
     *
     * @param  array<string, mixed>  $fields
     */
    private function optionalString(array $fields, string $name): string
    {
        if (($fields[$name] ?? null) === null) {
            return '';
        }

        return $this->requiredString($fields, $name);
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    private function nullableString(array $fields, string $name): ?string
    {
        $value = $fields[$name] ?? null;

        if ($value === null || $value === '') {
            return null;
        }

        return $this->requiredString($fields, $name);
    }
}