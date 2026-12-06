<?php

namespace App\Actions\Task;

use App\Models\Task;
use App\Services\TaskTestGenerationService;

class ApproveTaskApplicationAction
{
    public function __construct(private readonly TaskTestGenerationService $testGeneration) {}

    /**
     * Запускает генерацию автотестов и отложенную публикацию заявки.
     *
     * @param  array{reference_code?: string|null, answer?: string|null}  $edits
     */
    public function execute(Task $task, array $edits): void
    {
        $this->testGeneration->scheduleForApproval($task, $edits);
    }
}