<?php

namespace App\Services;

use App\Enums\TaskStatus;
use App\Enums\TaskTestGenerationIntent;
use App\Enums\TaskTestGenerationStatus;
use App\Jobs\GenerateTaskTestsJob;
use App\Models\Task;
use App\Support\TaskFieldSanitizer;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Throwable;

class TaskTestGenerationService
{
    /**
     * Ставит в очередь генерацию автотестов для одобрения заявки.
     *
     * @param  array{reference_code?: string|null, answer?: string|null}  $edits
     */
    public function scheduleForApproval(Task $task, array $edits): void
    {
        $this->ensurePendingApplication($task);

        if ($task->isTestGenerationPending()) {
            throw ValidationException::withMessages([
                'application' => 'Генерация автотестов уже выполняется.',
            ]);
        }

        $this->applyOptionalEdits($task, $edits);
        $reference = $task->referenceBody();

        if ($reference === '') {
            throw ValidationException::withMessages([
                'reference_code' => 'Для одобрения нужен непустой эталонный код (JS/TS).',
            ]);
        }

        $this->markPending($task);
        GenerateTaskTestsJob::dispatch($task->id, TaskTestGenerationIntent::Approve);
    }

    /**
     * Создаёт тренажёр и ставит генерацию для публикации админом.
     *
     * @param  array<string, mixed>  $fields
     */
    public function scheduleAdminPublish(Task $task): void
    {
        $reference = $task->referenceBody();

        if ($reference === '') {
            throw ValidationException::withMessages([
                'reference_code' => 'Для публикации нужен эталонный код (JS/TS).',
            ]);
        }

        if ($task->status() !== TaskStatus::CREATED) {
            throw new InvalidArgumentException('Admin publish expects CREATED task.');
        }

        $this->markPending($task);
        GenerateTaskTestsJob::dispatch($task->id, TaskTestGenerationIntent::AdminPublish);
    }

    /**
     * Ставит регенерацию после смены эталона у опубликованного тренажёра.
     */
    public function scheduleRegeneration(Task $task): void
    {
        if ($task->status() !== TaskStatus::APPROVED) {
            return;
        }

        if ($task->isTestGenerationPending()) {
            throw ValidationException::withMessages([
                'reference_code' => 'Дождитесь завершения текущей генерации автотестов.',
            ]);
        }

        $reference = $task->referenceBody();

        if ($reference === '') {
            throw ValidationException::withMessages([
                'reference_code' => 'Эталонный код не может быть пустым.',
            ]);
        }

        $this->markPending($task);
        GenerateTaskTestsJob::dispatch($task->id, TaskTestGenerationIntent::Regenerate);
    }

    /**
     * Генерирует, прогоняет эталон и сохраняет результат (вызывается из джобы).
     */
    public function process(
        Task $task,
        TaskTestGenerationIntent $intent,
        TaskTestAiGenerator $ai,
        TaskTestRunner $runner,
    ): void {
        $previousTestCode = $task->automated_test_code;

        try {
            $testCode = $ai->generateForTask($task);
            $run = $runner->runForTask($task, $testCode);

            if (! $run->passed) {
                $this->handleFailure($task, $intent, $run->error ?? 'Прогон Vitest не удался.', $previousTestCode);

                return;
            }

            $this->handleSuccess($task, $intent, $testCode);
        } catch (Throwable $exception) {
            $this->handleFailure($task, $intent, $exception->getMessage(), $previousTestCode);
        }
    }

    private function handleSuccess(Task $task, TaskTestGenerationIntent $intent, string $testCode): void
    {
        $updates = [
            'automated_test_code' => $testCode,
            'test_generation_status' => TaskTestGenerationStatus::Succeeded,
            'test_generation_error' => null,
            'tests_generated_at' => now(),
        ];

        if ($intent === TaskTestGenerationIntent::Approve || $intent === TaskTestGenerationIntent::AdminPublish) {
            $updates['status'] = TaskStatus::APPROVED;
        }

        $task->update($updates);
    }

    /**
     * @param  string|null  $previousTestCode  Сьют до регенерации (для отката).
     */
    private function handleFailure(
        Task $task,
        TaskTestGenerationIntent $intent,
        string $message,
        ?string $previousTestCode,
    ): void {
        $error = Str::limit($message, 65000);

        $updates = [
            'test_generation_status' => TaskTestGenerationStatus::Failed,
            'test_generation_error' => $error,
        ];

        if ($intent === TaskTestGenerationIntent::Approve || $intent === TaskTestGenerationIntent::AdminPublish) {
            $updates['status'] = TaskStatus::CREATED;
            $updates['automated_test_code'] = null;
            $updates['tests_generated_at'] = null;
        } elseif ($intent === TaskTestGenerationIntent::Regenerate && $previousTestCode !== null) {
            $updates['automated_test_code'] = $previousTestCode;
        }

        $task->update($updates);
    }

    private function markPending(Task $task): void
    {
        $task->update([
            'test_generation_status' => TaskTestGenerationStatus::Pending,
            'test_generation_error' => null,
        ]);
    }

    /**
     * @param  array{reference_code?: string|null, answer?: string|null}  $edits
     */
    private function applyOptionalEdits(Task $task, array $edits): void
    {
        $candidate = array_intersect_key($edits, array_flip([
            'reference_code',
            'answer',
            'function_parameters',
            'sample_input',
        ]));

        $hasReferenceEdit = isset($candidate['reference_code'])
            && trim((string) $candidate['reference_code']) !== '';

        foreach (['reference_code', 'answer', 'function_parameters', 'sample_input'] as $field) {
            if (isset($candidate[$field]) && is_string($candidate[$field]) && trim($candidate[$field]) === '') {
                unset($candidate[$field]);
            }
        }

        if ($candidate === []) {
            return;
        }

        $merged = [
            'function_parameters' => $task->functionParameters(),
            'reference_code' => $task->referenceBody(),
            ...$candidate,
        ];

        $sanitized = TaskFieldSanitizer::sanitize($merged);

        $updates = [];

        if ($hasReferenceEdit || isset($sanitized['reference_code'])) {
            $updates['reference_code'] = $sanitized['reference_code'];
        }

        if (isset($edits['answer']) && trim((string) $edits['answer']) !== '') {
            $updates['answer'] = $sanitized['answer'];
        }

        if (isset($edits['function_parameters']) && trim((string) $edits['function_parameters']) !== '') {
            $updates['function_parameters'] = $sanitized['function_parameters'];
        }

        if (array_key_exists('sample_input', $edits)) {
            $updates['sample_input'] = $sanitized['sample_input'] ?? null;
        }

        if ($updates !== []) {
            $task->update($updates);
            $task->refresh();
        }
    }

    private function ensurePendingApplication(Task $task): void
    {
        if ($task->status() !== TaskStatus::CREATED) {
            throw (new ModelNotFoundException)->setModel(Task::class, [$task->getKey()]);
        }
    }
}
