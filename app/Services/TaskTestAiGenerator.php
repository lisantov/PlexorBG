<?php

namespace App\Services;

use App\Models\Task;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class TaskTestAiGenerator
{
    /**
     * Генерирует исходный код Vitest для эталонного решения тренажёра.
     */
    public function generateForTask(Task $task): string
    {
        $apiKey = config('task_tests.xai.api_key');

        if (! is_string($apiKey) || $apiKey === '') {
            throw new RuntimeException('XAI_API_KEY не задан.');
        }

        $response = Http::baseUrl((string) config('task_tests.xai.base_url'))
            ->withToken($apiKey)
            ->timeout((int) config('task_tests.xai.timeout'))
            ->post('/chat/completions', [
                'model' => (string) config('task_tests.xai.model'),
                'messages' => [
                    ['role' => 'system', 'content' => $this->systemPrompt()],
                    ['role' => 'user', 'content' => $this->userPrompt($task)],
                ],
                'temperature' => 0.2,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('xAI API error: '.$response->body());
        }

        $content = $response->json('choices.0.message.content');

        if (! is_string($content) || trim($content) === '') {
            throw new RuntimeException('xAI вернул пустой ответ.');
        }

        $code = $this->extractCode($content);
        $this->validateGeneratedCode($code);

        return $code;
    }

    private function systemPrompt(): string
    {
        return <<<'TXT'
You write Vitest unit tests for JavaScript training tasks.
Output only the TypeScript test file body (no markdown fences, no explanation).
Requirements:
- Use vitest: describe, it, expect
- import { solve } from './solution.mjs';
- solve is an ES module named export; call it with inputs matching the task
- 5 to 15 test cases including edge cases
- No network, DOM, fs, or child_process
- No external npm imports beyond vitest and the solution module
TXT;
    }

    private function userPrompt(Task $task): string
    {
        return sprintf(
            "Title: %s\nDescription: %s\nProblem statement:\n%s\n\nFunction parameters: solve(%s)\nSample input: %s\nSample output: %s\n\nReference module (assembled):\n%s",
            $task->title,
            $task->description,
            $task->content,
            $task->functionParameters(),
            $task->sample_input ?? '—',
            $task->answer,
            $task->assembledReferenceCode(),
        );
    }

    private function extractCode(string $content): string
    {
        if (preg_match('/```(?:typescript|ts)?\s*([\s\S]*?)```/i', $content, $matches)) {
            return trim($matches[1]);
        }

        return trim($content);
    }

    private function validateGeneratedCode(string $code): void
    {
        if (strlen($code) > (int) config('task_tests.runner.max_test_code_length')) {
            throw new RuntimeException('Сгенерированный код автотестов слишком длинный.');
        }

        if (! Str::contains($code, 'describe(') || ! Str::contains($code, './solution.mjs')) {
            throw new RuntimeException('Ответ ИИ не похож на файл Vitest.');
        }
    }
}