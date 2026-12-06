<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ApproveTrainerApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canModerateTrainerApplications() ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'reference_code' => ['sometimes', 'nullable', 'string'],
            'answer' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
