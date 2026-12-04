<?php

namespace App\Actions\Trainers;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;

class CreateTrainer
{
    /**
     * @param  array<string, mixed>  $fields
     */
    public function __invoke(User $author, array $fields, TaskStatus $status): Task
    {
        return Task::query()->create([
            'user_id' => $author->id,
            'title' => $this->requiredString($fields, 'title'),
            'description' => $this->requiredString($fields, 'description'),
            'content' => $this->requiredString($fields, 'content'),
            'reference_code' => $this->optionalString($fields, 'reference_code'),
            'answer' => $this->requiredString($fields, 'answer'),
            'status' => $status,
        ]);
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    private function requiredString(array $fields, string $name): string
    {
        $value = $fields[$name] ?? null;

        if (! is_string($value)) {
            throw new \InvalidArgumentException("Trainer field {$name} must be a string.");
        }

        return $value;
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    private function optionalString(array $fields, string $name): string
    {
        if (($fields[$name] ?? null) === null) {
            return '';
        }

        return $this->requiredString($fields, $name);
    }
}
