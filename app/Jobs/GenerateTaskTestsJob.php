<?php

namespace App\Jobs;

use App\Enums\TaskTestGenerationIntent;
use App\Models\Task;
use App\Services\TaskTestAiGenerator;
use App\Services\TaskTestGenerationService;
use App\Services\TaskTestRunner;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;

class GenerateTaskTestsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 120;

    public function __construct(
        public string $taskId,
        public TaskTestGenerationIntent $intent,
    ) {}

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return [
            new WithoutOverlapping($this->taskId)->expireAfter(180),
        ];
    }

    /**
     * @return list<string>
     */
    public function tags(): array
    {
        return ['task-tests', 'task:'.$this->taskId];
    }

    public function handle(
        TaskTestGenerationService $generation,
        TaskTestAiGenerator $ai,
        TaskTestRunner $runner,
    ): void {
        $task = Task::query()->find($this->taskId);

        if ($task === null) {
            return;
        }

        $generation->process($task, $this->intent, $ai, $runner);
    }
}
