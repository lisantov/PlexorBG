<?php

namespace App\Jobs;

use App\Enums\SolutionSessionStatus;
use App\Enums\SolutionVerificationStatus;
use App\Models\SolutionSession;
use App\Services\SolutionService;
use App\Services\SolutionVerificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Log;

class VerifySolutionJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 120;

    public function __construct(
        public string $sessionId,
        public string $overlapKey,
    ) {}

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return [
            new WithoutOverlapping($this->overlapKey)->expireAfter(180),
        ];
    }

    /**
     * @return list<string>
     */
    public function tags(): array
    {
        return ['solution-verify', 'session:'.$this->sessionId];
    }

    public function handle(
        SolutionVerificationService $verification,
        SolutionService $solutions,
    ): void {
        $session = SolutionSession::query()
            ->with('task')
            ->find($this->sessionId);

        if ($session === null) {
            return;
        }

        if ($session->status() !== SolutionSessionStatus::IN_PROGRESS) {
            return;
        }

        $session->update(['verification_status' => SolutionVerificationStatus::Running]);

        $result = $verification->verify($session->task, $session->payload);

        $solutions->applyVerificationResult($session, $result);

        Log::info('VerifySolutionJob finished', [
            'session_id' => $this->sessionId,
            'task_id' => $session->task_id,
            'passed' => $result->passed,
            'runner_error' => $result->isRunnerError,
            'test_count' => count($result->tests),
            'summary' => $result->summary,
        ]);
    }
}