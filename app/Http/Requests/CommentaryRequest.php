<?php

namespace App\Http\Requests;

use App\Models\Commentary;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CommentaryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $commentable = $this->commentableFromRoute();

        $parentRules = ['nullable', 'uuid'];

        if ($commentable !== null) {
            $parentRules[] = Rule::exists(Commentary::class, 'id')->where(function ($query) use ($commentable) {
                $query
                    ->where('commentable_type', $commentable->getMorphClass())
                    ->where('commentable_id', $commentable->getKey());
            });
        }

        return [
            'content' => ['required', 'string', 'max:2000'],
            'parent_id' => $parentRules,
        ];
    }

    private function commentableFromRoute(): ?Model
    {
        foreach (['news', 'task', 'solution'] as $parameter) {
            $value = $this->route($parameter);

            if ($value instanceof Model) {
                return $value;
            }
        }

        return null;
    }
}