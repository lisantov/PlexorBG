<?php

namespace App\Support;

final class TaskFieldSanitizer
{
    /**
     * Нормализует поля тренажёра перед сохранением.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function sanitize(array $data): array
    {
        $parameters = TaskSolutionCode::normalizeParameters(
            isset($data['function_parameters']) && is_string($data['function_parameters'])
                ? $data['function_parameters']
                : null,
        );

        $data['function_parameters'] = $parameters;

        if (array_key_exists('reference_code', $data) && is_string($data['reference_code'])) {
            $data['reference_code'] = TaskSolutionCode::normalizeBody(
                $data['reference_code'],
                $parameters,
            );
            TaskSolutionCode::ensureBodyOnly($data['reference_code']);
        }

        if (array_key_exists('sample_input', $data) && is_string($data['sample_input'])) {
            $data['sample_input'] = trim($data['sample_input']);
        }

        return $data;
    }
}