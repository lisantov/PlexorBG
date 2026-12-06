<?php

namespace App\Http\Requests\Admin;

use App\Enums\TaskStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'function_parameters' => ['required', 'string', 'max:255', 'regex:/^[\w$,\s]+$/'],
            'sample_input' => ['nullable', 'string'],
            'reference_code' => ['nullable', 'string'],
            'answer' => ['required', 'string'],
            'status' => ['sometimes', Rule::enum(TaskStatus::class)],
        ];
    }
}
