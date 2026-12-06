<?php

namespace App\Actions\Task;

use App\Models\Task;
use App\Services\TaskTestGenerationService;

class ApproveTaskApplicationAction
{
    public function __construct(private readonly TaskTestGenerationService $testGeneration) {}

    public function execute(Task $task, array $edits): void
    {
        $this->testGeneration->scheduleForApproval($task, $edits);
    }
}
