<?php

namespace Tests;

use App\Enums\TaskTestGenerationIntent;
use App\Jobs\GenerateTaskTestsJob;
use App\Models\Task;
use App\Services\TaskTestAiGenerator;
use App\Services\TaskTestGenerationService;
use App\Services\TaskTestRunner;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Support\TaskTestFixtures;

abstract class TestCase extends BaseTestCase
{
    protected function mockTaskTestAiWithFixture(): void
    {
        $this->mock(TaskTestAiGenerator::class, function ($mock): void {
            $mock->shouldReceive('generateForTask')
                ->andReturn(TaskTestFixtures::VITEST_JS);
        });
    }

    protected function runTaskTestGenerationJob(Task $task, TaskTestGenerationIntent $intent): void
    {
        $this->mockTaskTestAiWithFixture();

        $job = new GenerateTaskTestsJob($task->id, $intent);
        $job->handle(
            $this->app->make(TaskTestGenerationService::class),
            $this->app->make(TaskTestAiGenerator::class),
            $this->app->make(TaskTestRunner::class),
        );

        $task->refresh();
    }
}
