<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Enums\TaskTestGenerationIntent;
use App\Enums\TaskTestGenerationStatus;
use App\Jobs\GenerateTaskTestsJob;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use App\Services\TaskTestAiGenerator;
use App\Services\TaskTestGenerationService;
use App\Services\TaskTestRunner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Support\TaskTestFixtures;
use Tests\TestCase;

class TaskTestGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_update_with_changed_reference_queues_regeneration(): void
    {
        Queue::fake();

        $admin = User::factory()->create([
            'role_id' => Role::factory()->create(['name' => 'Admin'])->id,
        ]);

        $task = Task::query()->create([
            'user_id' => $admin->id,
            'title' => 'Task',
            'description' => 'Desc',
            'content' => 'Body',
            'answer' => 'x',
            'status' => TaskStatus::APPROVED,
            ...TaskTestFixtures::publishedTaskTestAttributes(),
        ]);

        $this->actingAs($admin)->put(route('admin.tasks.update', $task), [
            'title' => $task->title,
            'description' => $task->description,
            'content' => $task->content,
            'function_parameters' => TaskTestFixtures::FUNCTION_PARAMETERS,
            'reference_code' => TaskTestFixtures::REFERENCE_BODY."\n// changed",
            'answer' => $task->answer,
        ])->assertRedirect();

        Queue::assertPushed(GenerateTaskTestsJob::class, function (GenerateTaskTestsJob $job) use ($task): bool {
            return $job->taskId === $task->id
                && $job->intent === TaskTestGenerationIntent::Regenerate;
        });

        $task->refresh();
        $this->assertSame(TaskTestGenerationStatus::Pending, $task->test_generation_status);
    }

    public function test_regeneration_failure_keeps_previous_test_suite(): void
    {
        $admin = User::factory()->create([
            'role_id' => Role::factory()->create(['name' => 'Admin'])->id,
        ]);

        $previousTests = TaskTestFixtures::VITEST_JS;

        $task = Task::query()->create([
            'user_id' => $admin->id,
            'title' => 'Task',
            'description' => 'Desc',
            'content' => 'Body',
            'function_parameters' => TaskTestFixtures::FUNCTION_PARAMETERS,
            'reference_code' => TaskTestFixtures::REFERENCE_BODY,
            'answer' => 'x',
            'status' => TaskStatus::APPROVED,
            'automated_test_code' => $previousTests,
            'test_generation_status' => TaskTestGenerationStatus::Succeeded,
            'tests_generated_at' => now(),
        ]);

        $this->mock(TaskTestAiGenerator::class, function ($mock): void {
            $mock->shouldReceive('generateForTask')
                ->andReturn(<<<'TS'
import { describe, expect, it } from 'vitest';
import { solve } from './solution.mjs';
describe('x', () => {
    it('fails', () => expect(solve(1)).toBe(99));
});
TS);
        });

        $job = new GenerateTaskTestsJob($task->id, TaskTestGenerationIntent::Regenerate);
        $job->handle(
            $this->app->make(TaskTestGenerationService::class),
            $this->app->make(TaskTestAiGenerator::class),
            $this->app->make(TaskTestRunner::class),
        );

        $task->refresh();
        $this->assertSame(TaskTestGenerationStatus::Failed, $task->test_generation_status);
        $this->assertSame($previousTests, $task->automated_test_code);
        $this->assertSame(TaskStatus::APPROVED, $task->status());
    }

    public function test_failed_job_keeps_application_on_moderation(): void
    {
        $author = User::factory()->create([
            'role_id' => Role::factory()->create(['name' => 'User'])->id,
        ]);

        $task = Task::query()->create([
            'user_id' => $author->id,
            'title' => 'Task',
            'description' => 'Desc',
            'content' => 'Body',
            'function_parameters' => TaskTestFixtures::FUNCTION_PARAMETERS,
            'reference_code' => TaskTestFixtures::REFERENCE_BODY,
            'answer' => 'x',
            'status' => TaskStatus::CREATED,
            'test_generation_status' => TaskTestGenerationStatus::Pending,
        ]);

        $this->mock(TaskTestAiGenerator::class, function ($mock): void {
            $mock->shouldReceive('generateForTask')
                ->andReturn(<<<'TS'
import { describe, expect, it } from 'vitest';
import { solve } from './solution.mjs';
describe('x', () => {
    it('fails', () => expect(solve(1)).toBe(99));
});
TS);
        });

        $job = new GenerateTaskTestsJob($task->id, TaskTestGenerationIntent::Approve);
        $job->handle(
            $this->app->make(TaskTestGenerationService::class),
            $this->app->make(TaskTestAiGenerator::class),
            $this->app->make(TaskTestRunner::class),
        );

        $task->refresh();
        $this->assertSame(TaskStatus::CREATED, $task->status());
        $this->assertSame(TaskTestGenerationStatus::Failed, $task->test_generation_status);
        $this->assertNull($task->automated_test_code);
        $this->assertNotNull($task->test_generation_error);
    }

    public function test_successful_job_publishes_task_on_approve_intent(): void
    {
        $author = User::factory()->create([
            'role_id' => Role::factory()->create(['name' => 'User'])->id,
        ]);

        $task = Task::query()->create([
            'user_id' => $author->id,
            'title' => 'Task',
            'description' => 'Desc',
            'content' => 'Body',
            'function_parameters' => TaskTestFixtures::FUNCTION_PARAMETERS,
            'reference_code' => TaskTestFixtures::REFERENCE_BODY,
            'answer' => 'x',
            'status' => TaskStatus::CREATED,
            'test_generation_status' => TaskTestGenerationStatus::Pending,
        ]);

        $this->runTaskTestGenerationJob($task, TaskTestGenerationIntent::Approve);

        $this->assertSame(TaskStatus::APPROVED, $task->status());
        $this->assertSame(TaskTestGenerationStatus::Succeeded, $task->test_generation_status);
        $this->assertNotEmpty($task->automated_test_code);
    }
}