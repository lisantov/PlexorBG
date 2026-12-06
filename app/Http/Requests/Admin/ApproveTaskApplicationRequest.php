<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ApproveTaskApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canModerateTaskApplications() ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'function_parameters' => ['sometimes', 'nullable', 'string', 'max:255', 'regex:/^[\w$,\s]+$/'],
            'sample_input' => ['sometimes', 'nullable', 'string'],
            'reference_code' => ['sometimes', 'nullable', 'string'],
            'answer' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
