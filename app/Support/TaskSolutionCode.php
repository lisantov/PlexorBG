<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

final class TaskSolutionCode
{
    public const DEFAULT_PARAMETERS = 'input';

    /**
     * Собирает полный модуль эталона/решения из параметров и тела функции.
     */
    public static function assemble(string $parameters, string $body): string
    {
        $parameters = self::normalizeParameters($parameters);
        $body = trim($body);

        return sprintf("export function solve(%s) {\n%s\n}\n", $parameters, $body);
    }

    /**
     * Возвращает только тело функции, отбрасывая обёртку export function solve.
     */
    public static function normalizeBody(string $code, string $parameters): string
    {
        $code = trim($code);

        if ($code === '') {
            return '';
        }

        $pattern = '/^export\s+function\s+solve\s*\(\s*[^)]*\s*\)\s*\{\s*([\s\S]*?)\s*\}\s*$/u';

        if (preg_match($pattern, $code, $matches) === 1) {
            return trim($matches[1]);
        }

        self::ensureBodyOnly($code);

        return $code;
    }

    /**
     * Запрещает повторное объявление функции в редактируемой части.
     */
    public static function ensureBodyOnly(string $body, string $errorField = 'reference_code'): void
    {
        if (preg_match('/\bexport\s+function\s+solve\s*\(/', $body) === 1) {
            throw ValidationException::withMessages([
                $errorField => 'Редактируйте только тело функции — сигнатура задаётся отдельно.',
            ]);
        }
    }

    /**
     * Нормализует список параметров для сигнатуры solve.
     */
    public static function normalizeParameters(?string $parameters): string
    {
        $parameters = trim((string) ($parameters ?? ''));

        if ($parameters === '') {
            $parameters = self::DEFAULT_PARAMETERS;
        }

        $parts = array_map(trim(...), explode(',', $parameters));
        $parts = array_values(array_filter($parts, fn (string $part) => $part !== ''));

        if ($parts === []) {
            throw ValidationException::withMessages([
                'function_parameters' => 'Укажите хотя бы один параметр функции.',
            ]);
        }

        foreach ($parts as $name) {
            if (preg_match('/^[A-Za-z_$][\w$]*$/', $name) !== 1) {
                throw ValidationException::withMessages([
                    'function_parameters' => "Недопустимое имя параметра: {$name}",
                ]);
            }
        }

        return implode(', ', $parts);
    }

    public static function openingLine(string $parameters): string
    {
        return sprintf('export function solve(%s) {', self::normalizeParameters($parameters));
    }

    public static function closingLine(): string
    {
        return '}';
    }
}