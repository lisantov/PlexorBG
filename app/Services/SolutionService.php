<?php

namespace App\Services;

use App\Enums\SolutionSessionStatus;
use App\Enums\SolutionVerificationStatus;
use App\Enums\TaskStatus;
use App\Enums\TaskTestGenerationStatus;
use App\Jobs\VerifySolutionJob;
use App\Models\Solution;
use App\Models\SolutionSession;
use App\Models\Task;
use App\Models\User;
use App\Support\TaskSolutionCode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SolutionService
{
    /**
     * Список опубликованных решений пользователя для профиля.
     *
     * @return list<array<string, mixed>>
     */
    public function listForProfile(User $user): array
    {
        return Solution::query()
            ->where('user_id', $user->id)
            ->with('task:id,title')
            ->latest()
            ->get()
            ->map(fn (Solution $solution) => [
                'id' => $solution->id,
                'code' => $solution->code,
                'created_at' => $solution->created_at?->toIso8601String(),
                'task_id' => $solution->task_id,
                'task_title' => $solution->task?->title,
            ])
            ->all();
    }

    /**
     * Находит активную сессию или создаёт новую для пользователя и тренажёра.
     */
    public function findOrCreateSession(User $user, Task $task): SolutionSession
    {
        $this->ensureSolvable($task);

        $existing = $this->activeSessionQuery($user, $task)->first();

        if ($existing !== null) {
            return $existing;
        }

        return SolutionSession::query()->create([
            'user_id' => $user->id,
            'task_id' => $task->id,
            'status' => SolutionSessionStatus::IN_PROGRESS,
            'payload' => '',
            'verification_status' => SolutionVerificationStatus::None,
        ]);
    }

    /**
     * Сохраняет тело решения и ставит асинхронную проверку Vitest.
     */
    public function submit(User $user, Task $task, string $code): void
    {
        $this->ensureSolvable($task);

        [$body] = $this->normalizeSolutionCode($task, $code);

        $session = $this->activeSessionFor($user, $task);
        $this->ensureNotVerifying($session);

        $session->update([
            'payload' => $body,
            'verification_status' => SolutionVerificationStatus::Pending,
            'verification_report' => null,
            'verification_checked_at' => null,
        ]);

        VerifySolutionJob::dispatch($session->id, $user->id.':'.$task->id);
    }

    /**
     * Применяет результат прогона Vitest (вызывается из очереди).
     */
    public function applyVerificationResult(SolutionSession $session, SolutionVerificationResult $result): void
    {
        $session->refresh();

        if ($session->status() !== SolutionSessionStatus::IN_PROGRESS) {
            return;
        }

        $session->loadMissing('task');

        if ($result->passed) {
            $assembled = TaskSolutionCode::assemble(
                $session->task->functionParameters(),
                $session->payload,
            );

            DB::transaction(function () use ($session, $assembled): void {
                Solution::query()->create([
                    'user_id' => $session->user_id,
                    'task_id' => $session->task_id,
                    'session_id' => $session->id,
                    'code' => $assembled,
                ]);

                $session->update([
                    'status' => SolutionSessionStatus::FINISHED,
                    'verification_status' => SolutionVerificationStatus::Passed,
                    'verification_report' => null,
                    'verification_checked_at' => now(),
                ]);
            });

            $this->rememberPublicationRedirect($session->user_id, $session->task_id);

            return;
        }

        $verificationStatus = $result->isRunnerError
            ? SolutionVerificationStatus::Error
            : SolutionVerificationStatus::Failed;

        $session->update([
            'verification_status' => $verificationStatus,
            'verification_report' => $result->toReportArray(),
            'verification_checked_at' => now(),
        ]);
    }

    /**
     * Завершает активную сессию решения, при необходимости сохраняя код.
     */
    public function finish(User $user, Task $task, ?string $code): void
    {
        $this->ensureSolvable($task);

        $session = $this->activeSessionFor($user, $task);
        $this->ensureNotVerifying($session);

        $updates = ['status' => SolutionSessionStatus::FINISHED];
        if ($code !== null) {
            [$body] = $this->normalizeSolutionCode($task, $code);
            $updates['payload'] = $body;
        }

        $session->update($updates);
    }

    /**
     * Сбрасывает код в активной сессии решения.
     */
    public function reset(User $user, Task $task): void
    {
        $this->ensureSolvable($task);

        $session = $this->activeSessionFor($user, $task);
        $this->ensureNotVerifying($session);

        $session->update([
            'payload' => '',
            'verification_status' => SolutionVerificationStatus::None,
            'verification_report' => null,
            'verification_checked_at' => null,
        ]);
    }

    /**
     * @return array{0: string, 1: string} Тело и собранный модуль.
     */
    private function normalizeSolutionCode(Task $task, string $code): array
    {
        $parameters = $task->functionParameters();
        $body = TaskSolutionCode::normalizeBody($code, $parameters);
        TaskSolutionCode::ensureBodyOnly($body, 'code');

        return [
            $body,
            TaskSolutionCode::assemble($parameters, $body),
        ];
    }

    private function ensureSolvable(Task $task): void
    {
        if ($task->status() !== TaskStatus::APPROVED) {
            throw (new ModelNotFoundException)->setModel(Task::class, $task->getKey());
        }

        if ($task->testGenerationStatus() !== TaskTestGenerationStatus::Succeeded) {
            throw (new ModelNotFoundException)->setModel(Task::class, $task->getKey());
        }

        if (trim((string) $task->automated_test_code) === '') {
            throw (new ModelNotFoundException)->setModel(Task::class, $task->getKey());
        }
    }

    private function ensureNotVerifying(SolutionSession $session): void
    {
        $status = $session->verificationStatus();

        if ($status === SolutionVerificationStatus::Pending || $status === SolutionVerificationStatus::Running) {
            throw ValidationException::withMessages([
                'code' => 'Сейчас выполняется проверка решения. Подождите завершения.',
            ]);
        }
    }

    /**
     * Нужно ли один раз показать успех публикации (кеш от job или недавнее решение в БД).
     */
    public function takePublicationCelebration(User $user, Task $task): bool
    {
        $key = $this->publicationRedirectCacheKey($user->id, $task->id);

        if (Cache::pull($key) === true) {
            return true;
        }

        if (! $this->hasRecentSuccessfulPublication($user, $task)) {
            return false;
        }

        return Cache::add(
            'solution-publish-seen:'.$user->id.':'.$task->id,
            true,
            now()->addHour(),
        );
    }

    public function optionalActiveSession(User $user, Task $task): ?SolutionSession
    {
        return $this->activeSessionQuery($user, $task)->first();
    }

    private function hasRecentSuccessfulPublication(User $user, Task $task): bool
    {
        return SolutionSession::query()
            ->where('user_id', $user->id)
            ->where('task_id', $task->id)
            ->where('status', SolutionSessionStatus::FINISHED)
            ->where('verification_status', SolutionVerificationStatus::Passed)
            ->where('verification_checked_at', '>=', now()->subMinutes(5))
            ->whereHas('solutions', fn ($query) => $query->where('user_id', $user->id))
            ->exists();
    }

    private function rememberPublicationRedirect(string $userId, string $taskId): void
    {
        Cache::put(
            $this->publicationRedirectCacheKey($userId, $taskId),
            true,
            now()->addMinutes(3),
        );
    }

    private function publicationRedirectCacheKey(string $userId, string $taskId): string
    {
        return 'solution-published:'.$userId.':'.$taskId;
    }

    /**
     * @return array<string, mixed>
     */
    public function sessionPayloadForEditor(SolutionSession $session): array
    {
        return [
            'id' => $session->id,
            'code' => $session->payload,
            'status' => $session->status()->value,
            'verification_status' => $session->verificationStatus()->value,
            'verification_report' => $session->verification_report,
            'verification_checked_at' => $session->verification_checked_at?->toIso8601String(),
        ];
    }

    /**
     * Возвращает активную сессию или выбрасывает исключение, если её нет.
     */
    private function activeSessionFor(User $user, Task $task): SolutionSession
    {
        return $this->activeSessionQuery($user, $task)->firstOrFail();
    }

    /**
     * Строит запрос для поиска незавершённой сессии пользователя.
     *
     * @return Builder<SolutionSession>
     */
    private function activeSessionQuery(User $user, Task $task): Builder
    {
        return SolutionSession::query()
            ->where('task_id', $task->id)
            ->where('user_id', $user->id)
            ->where('status', SolutionSessionStatus::IN_PROGRESS);
    }
}
