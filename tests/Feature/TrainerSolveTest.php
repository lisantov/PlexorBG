<?php

namespace Tests\Feature;

use App\Enums\SolutionSessionStatus;
use App\Enums\TaskStatus;
use App\Models\Role;
use App\Models\Solution;
use App\Models\SolutionSession;
use App\Models\Task;
use App\Models\User;
use App\Services\Trainers\SolutionSessionService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class TrainerSolveTest extends TestCase
{
    use RefreshDatabase;

    public function test_auth_user_can_open_solve_editor(): void
    {
        $role = Role::factory()->create(['name' => 'User']);
        $user = User::factory()->create(['role_id' => $role->id]);
        $task = $this->approvedTask($user);

        $response = $this->actingAs($user)->get(route('trainers.solve', $task));

        $response->assertOk();
        $this->assertDatabaseHas('solution_sessions', [
            'user_id' => $user->id,
            'task_id' => $task->id,
            'status' => SolutionSessionStatus::IN_PROGRESS->value,
        ]);
    }

    public function test_user_can_submit_solution_in_session(): void
    {
        $role = Role::factory()->create(['name' => 'User']);
        $user = User::factory()->create(['role_id' => $role->id]);
        $task = $this->approvedTask($user);
        $session = SolutionSession::query()->create([
            'user_id' => $user->id,
            'task_id' => $task->id,
            'status' => SolutionSessionStatus::IN_PROGRESS,
            'payload' => '',
        ]);

        $response = $this->actingAs($user)->post(route('trainers.solve.submit', $task), [
            'code' => 'print(42)',
        ]);

        $response->assertRedirect(route('trainers.show', [
            'task' => $task,
            'tab' => 'solutions',
        ]));
        $this->assertDatabaseHas('solutions', [
            'user_id' => $user->id,
            'task_id' => $task->id,
            'session_id' => $session->id,
            'code' => 'print(42)',
        ]);
        $session->refresh();
        $this->assertSame('print(42)', $session->payload);
    }

    public function test_reset_clears_editor_only(): void
    {
        $role = Role::factory()->create(['name' => 'User']);
        $user = User::factory()->create(['role_id' => $role->id]);
        $task = $this->approvedTask($user);
        $session = SolutionSession::query()->create([
            'user_id' => $user->id,
            'task_id' => $task->id,
            'status' => SolutionSessionStatus::IN_PROGRESS,
            'payload' => 'draft',
        ]);
        Solution::query()->create([
            'user_id' => $user->id,
            'task_id' => $task->id,
            'session_id' => $session->id,
            'code' => 'saved',
        ]);

        $response = $this->actingAs($user)->post(route('trainers.solve.reset', $task));

        $response->assertRedirect();
        $session->refresh();
        $this->assertSame('', $session->payload);
        $this->assertDatabaseHas('solutions', [
            'session_id' => $session->id,
            'code' => 'saved',
        ]);
    }

    public function test_finish_redirects_to_trainer_page(): void
    {
        $role = Role::factory()->create(['name' => 'User']);
        $user = User::factory()->create(['role_id' => $role->id]);
        $task = $this->approvedTask($user);
        $session = SolutionSession::query()->create([
            'user_id' => $user->id,
            'task_id' => $task->id,
            'status' => SolutionSessionStatus::IN_PROGRESS,
            'payload' => 'code',
        ]);

        $response = $this->actingAs($user)->post(route('trainers.solve.finish', $task), [
            'code' => 'final code',
        ]);

        $response->assertRedirect(route('trainers.show', $task));
        $session->refresh();
        $this->assertSame(SolutionSessionStatus::FINISHED, $session->status);
        $this->assertSame('final code', $session->payload);
    }

    public function test_editor_reuses_active_session_and_opens_new_one_after_finish(): void
    {
        $role = Role::factory()->create(['name' => 'User']);
        $user = User::factory()->create(['role_id' => $role->id]);
        $task = $this->approvedTask($user);

        $this->actingAs($user)->get(route('trainers.solve', $task))->assertOk();
        $this->actingAs($user)->get(route('trainers.solve', $task))->assertOk();
        $this->assertSame(1, SolutionSession::query()->count());

        $session = SolutionSession::query()->firstOrFail();
        $session->update(['payload' => 'draft']);
        $this->actingAs($user)->post(route('trainers.solve.finish', $task))->assertRedirect(route('trainers.show', $task));
        $session->refresh();
        $this->assertSame(SolutionSessionStatus::FINISHED, $session->status);
        $this->assertSame('draft', $session->payload);

        $this->actingAs($user)->get(route('trainers.solve', $task))->assertOk();
        $this->assertSame(2, SolutionSession::query()->count());
        $this->assertDatabaseHas('solution_sessions', [
            'user_id' => $user->id,
            'task_id' => $task->id,
            'status' => SolutionSessionStatus::IN_PROGRESS->value,
            'payload' => '',
        ]);
    }

    public function test_other_users_session_cannot_be_submitted_finished_or_reset(): void
    {
        $role = Role::factory()->create(['name' => 'User']);
        $owner = User::factory()->create(['role_id' => $role->id]);
        $other = User::factory()->create(['role_id' => $role->id]);
        $task = $this->approvedTask($owner);
        $session = SolutionSession::query()->create([
            'user_id' => $owner->id,
            'task_id' => $task->id,
            'status' => SolutionSessionStatus::IN_PROGRESS,
            'payload' => 'draft',
        ]);

        $this->actingAs($other)->post(route('trainers.solve.submit', $task), ['code' => 'new'])->assertNotFound();
        $this->actingAs($other)->post(route('trainers.solve.finish', $task))->assertNotFound();
        $this->actingAs($other)->post(route('trainers.solve.reset', $task))->assertNotFound();

        $this->assertSame('draft', $session->fresh()->payload);
        $this->assertSame(0, Solution::query()->count());
    }

    public function test_unapproved_task_is_not_solvable(): void
    {
        $role = Role::factory()->create(['name' => 'User']);
        $user = User::factory()->create(['role_id' => $role->id]);
        $task = $this->approvedTask($user);
        $task->update(['status' => TaskStatus::CREATED]);

        $this->actingAs($user)->get(route('trainers.solve', $task))->assertNotFound();
        $this->actingAs($user)->post(route('trainers.solve.submit', $task), ['code' => 'code'])->assertNotFound();
        $this->assertSame(0, SolutionSession::query()->count());
    }

    public function test_service_reports_unapproved_task_as_model_not_found(): void
    {
        $role = Role::factory()->create(['name' => 'User']);
        $user = User::factory()->create(['role_id' => $role->id]);
        $task = $this->approvedTask($user);
        $task->update(['status' => TaskStatus::CREATED]);

        $this->expectException(ModelNotFoundException::class);
        $this->expectExceptionMessage(Task::class);

        app(SolutionSessionService::class)->findOrCreate($user, $task);
    }

    public function test_service_reports_missing_owned_active_session_as_model_not_found(): void
    {
        $role = Role::factory()->create(['name' => 'User']);
        $user = User::factory()->create(['role_id' => $role->id]);
        $task = $this->approvedTask($user);

        $this->expectException(ModelNotFoundException::class);
        $this->expectExceptionMessage(SolutionSession::class);

        app(SolutionSessionService::class)->reset($user, $task);
    }

    public function test_failed_solution_creation_rolls_back_session_payload(): void
    {
        $role = Role::factory()->create(['name' => 'User']);
        $user = User::factory()->create(['role_id' => $role->id]);
        $task = $this->approvedTask($user);
        $session = SolutionSession::query()->create([
            'user_id' => $user->id,
            'task_id' => $task->id,
            'status' => SolutionSessionStatus::IN_PROGRESS,
            'payload' => 'draft',
        ]);

        Solution::creating(static function (): void {
            throw new RuntimeException('Solution creation failed');
        });

        try {
            app(SolutionSessionService::class)->submit($user, $task, 'new code');
            $this->fail('Expected solution creation to fail.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Solution creation failed', $exception->getMessage());
        } finally {
            Solution::flushEventListeners();
        }

        $this->assertSame('draft', $session->fresh()->payload);
        $this->assertSame(0, Solution::query()->count());
    }

    private function approvedTask(User $user): Task
    {
        return Task::query()->create([
            'user_id' => $user->id,
            'title' => 'Sample',
            'description' => 'Desc',
            'content' => 'Write code',
            'reference_code' => '',
            'answer' => '42',
            'status' => TaskStatus::APPROVED,
        ]);
    }
}
