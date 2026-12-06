<?php

namespace Tests\Feature;

use App\Enums\SolutionSessionStatus;
use App\Enums\SolutionVerificationStatus;
use App\Enums\TaskStatus;
use App\Enums\TaskTestGenerationStatus;
use App\Jobs\VerifySolutionJob;
use App\Models\Role;
use App\Models\Solution;
use App\Models\SolutionSession;
use App\Models\Task;
use App\Models\User;
use App\Services\SolutionService;
use App\Services\SolutionVerificationResult;
use App\Services\SolutionVerificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\Support\TaskTestFixtures;
use Tests\TestCase;

class SolutionVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_submit_queues_verification_and_redirects_to_solve(): void
    {
        Queue::fake();

        [$user, $task] = $this->userAndTask();
        SolutionSession::query()->create([
            'user_id' => $user->id,
            'task_id' => $task->id,
            'status' => SolutionSessionStatus::IN_PROGRESS,
            'payload' => '',
        ]);

        $response = $this->actingAs($user)->post(route('tasks.solve.submit', $task), [
            'code' => 'return 42;',
        ]);

        $response->assertRedirect(route('tasks.solve', $task));
        Queue::assertPushed(VerifySolutionJob::class);
        $this->assertDatabaseMissing('solutions', ['task_id' => $task->id]);
    }

    public function test_passing_verification_creates_solution_and_finishes_session(): void
    {
        [$user, $task] = $this->userAndTask();
        $session = SolutionSession::query()->create([
            'user_id' => $user->id,
            'task_id' => $task->id,
            'status' => SolutionSessionStatus::IN_PROGRESS,
            'payload' => 'return input + 1;',
            'verification_status' => SolutionVerificationStatus::Pending,
        ]);

        $this->mockVerification($this->passingResult());

        $job = new VerifySolutionJob($session->id, $user->id.':'.$task->id);
        $job->handle(
            $this->app->make(SolutionVerificationService::class),
            $this->app->make(SolutionService::class),
        );

        $this->assertDatabaseHas('solutions', [
            'session_id' => $session->id,
            'task_id' => $task->id,
        ]);
        $session->refresh();
        $this->assertSame(SolutionSessionStatus::FINISHED, $session->status);
        $this->assertSame(SolutionVerificationStatus::Passed, $session->verification_status);
    }

    public function test_failed_verification_does_not_create_solution(): void
    {
        [$user, $task] = $this->userAndTask();
        $session = SolutionSession::query()->create([
            'user_id' => $user->id,
            'task_id' => $task->id,
            'status' => SolutionSessionStatus::IN_PROGRESS,
            'payload' => 'return 0;',
            'verification_status' => SolutionVerificationStatus::Pending,
        ]);

        $this->mockVerification(new SolutionVerificationResult(
            false,
            [
                ['name' => 'solve increments', 'status' => 'failed', 'message' => 'expected 2'],
            ],
            'Не пройдено тестов: 1 из 1',
            null,
        ));

        $job = new VerifySolutionJob($session->id, $user->id.':'.$task->id);
        $job->handle(
            $this->app->make(SolutionVerificationService::class),
            $this->app->make(SolutionService::class),
        );

        $this->assertSame(0, Solution::query()->count());
        $session->refresh();
        $this->assertSame(SolutionSessionStatus::IN_PROGRESS, $session->status);
        $this->assertSame(SolutionVerificationStatus::Failed, $session->verification_status);
        $this->assertNotNull($session->verification_report);
    }

    public function test_solve_page_redirects_to_solutions_after_successful_publish(): void
    {
        [$user, $task] = $this->userAndTask();
        Cache::put('solution-published:'.$user->id.':'.$task->id, true, now()->addMinute());

        $response = $this->actingAs($user)->get(route('tasks.solve', $task));

        $response->assertRedirect(route('tasks.show', [
            'task' => $task,
            'tab' => 'solutions',
        ]));
    }

    public function test_solve_poll_returns_redirect_after_successful_publish(): void
    {
        [$user, $task] = $this->userAndTask();
        Cache::put('solution-published:'.$user->id.':'.$task->id, true, now()->addMinute());

        $response = $this->actingAs($user)->getJson(route('tasks.solve.poll', $task));

        $response->assertOk();
        $response->assertJsonPath(
            'redirect',
            route('tasks.show', ['task' => $task, 'tab' => 'solutions']),
        );
    }

    public function test_submit_with_sync_queue_publishes_on_pass(): void
    {
        [$user, $task] = $this->userAndTask();
        $session = SolutionSession::query()->create([
            'user_id' => $user->id,
            'task_id' => $task->id,
            'status' => SolutionSessionStatus::IN_PROGRESS,
            'payload' => '',
        ]);

        $this->mockVerification($this->passingResult());

        $body = 'return input + 1;';

        $this->actingAs($user)->post(route('tasks.solve.submit', $task), [
            'code' => $body,
        ])->assertRedirect(route('tasks.solve', $task));

        $this->actingAs($user)->get(route('tasks.solve', $task))->assertRedirect(route('tasks.show', [
            'task' => $task,
            'tab' => 'solutions',
        ]));

        $this->assertDatabaseHas('solutions', [
            'session_id' => $session->id,
        ]);
        $session->refresh();
        $this->assertSame(SolutionSessionStatus::FINISHED, $session->status);
        $this->assertSame($body, $session->payload);
    }

    public function test_failed_solution_creation_rolls_back_publish(): void
    {
        [$user, $task] = $this->userAndTask();
        $session = SolutionSession::query()->create([
            'user_id' => $user->id,
            'task_id' => $task->id,
            'status' => SolutionSessionStatus::IN_PROGRESS,
            'payload' => 'return input + 1;',
        ]);

        Solution::creating(static function (): void {
            throw new RuntimeException('Solution creation failed');
        });

        try {
            app(SolutionService::class)->applyVerificationResult($session, $this->passingResult());
            $this->fail('Expected solution creation to fail.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Solution creation failed', $exception->getMessage());
        } finally {
            Solution::flushEventListeners();
        }

        $this->assertSame(0, Solution::query()->count());
        $this->assertSame(SolutionSessionStatus::IN_PROGRESS, $session->fresh()->status);
    }

    public function test_task_without_autotests_is_not_solvable(): void
    {
        $role = Role::factory()->create(['name' => 'User']);
        $user = User::factory()->create(['role_id' => $role->id]);
        $task = Task::query()->create([
            'user_id' => $user->id,
            'title' => 'Sample',
            'description' => 'Desc',
            'content' => 'Write code',
            'answer' => '42',
            'status' => TaskStatus::APPROVED,
            'function_parameters' => TaskTestFixtures::FUNCTION_PARAMETERS,
            'reference_code' => TaskTestFixtures::REFERENCE_BODY,
            'automated_test_code' => '',
            'test_generation_status' => TaskTestGenerationStatus::Failed,
        ]);

        $this->actingAs($user)->get(route('tasks.solve', $task))->assertNotFound();
    }

    /**
     * @return array{0: User, 1: Task}
     */
    private function userAndTask(): array
    {
        $role = Role::factory()->create(['name' => 'User']);
        $user = User::factory()->create(['role_id' => $role->id]);
        $task = Task::query()->create([
            'user_id' => $user->id,
            'title' => 'Sample',
            'description' => 'Desc',
            'content' => 'Write code',
            'answer' => '42',
            'status' => TaskStatus::APPROVED,
            ...TaskTestFixtures::publishedTaskTestAttributes(),
        ]);

        return [$user, $task];
    }

    private function mockVerification(SolutionVerificationResult $result): void
    {
        $this->mock(SolutionVerificationService::class, function ($mock) use ($result): void {
            $mock->shouldReceive('verify')->andReturn($result);
        });
    }

    private function passingResult(): SolutionVerificationResult
    {
        return new SolutionVerificationResult(
            true,
            [
                ['name' => 'solve increments', 'status' => 'passed', 'message' => null],
            ],
            null,
            null,
        );
    }
}