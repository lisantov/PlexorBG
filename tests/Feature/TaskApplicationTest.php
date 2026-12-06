<?php

namespace Tests\Feature;

use App\Actions\Task\RejectTaskApplicationAction;
use App\Enums\TaskStatus;
use App\Enums\TaskTestGenerationIntent;
use App\Enums\TaskTestGenerationStatus;
use App\Jobs\GenerateTaskTestsJob;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Support\TaskTestFixtures;
use Tests\TestCase;

class TaskApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_submit_task_application(): void
    {
        $role = Role::factory()->create(['name' => 'User']);
        $user = User::factory()->create(['role_id' => $role->id]);

        $response = $this->actingAs($user)->post(route('task-applications.store'), [
            'title' => 'Sum two numbers',
            'description' => 'Warm-up kata',
            'content' => 'Read a and b, print a+b',
            'function_parameters' => TaskTestFixtures::FUNCTION_PARAMETERS,
            'reference_code' => TaskTestFixtures::REFERENCE_BODY,
            'answer' => '42',
        ]);

        $response->assertRedirect(route('task-applications.index'));

        $this->assertDatabaseHas('tasks', [
            'user_id' => $user->id,
            'title' => 'Sum two numbers',
            'reference_code' => TaskTestFixtures::REFERENCE_BODY,
            'status' => TaskStatus::CREATED->value,
        ]);
    }

    public function test_admin_cannot_submit_task_application(): void
    {
        $adminRole = Role::factory()->create(['name' => 'Admin']);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);

        $response = $this->actingAs($admin)->post(route('task-applications.store'), [
            'title' => 'Admin kata',
            'description' => 'Should fail',
            'content' => 'Nope',
        ]);

        $response->assertForbidden();

        $this->assertDatabaseMissing('tasks', [
            'user_id' => $admin->id,
            'title' => 'Admin kata',
        ]);
    }

    public function test_admin_approve_queues_generation_without_immediate_publish(): void
    {
        Queue::fake();

        $adminRole = Role::factory()->create(['name' => 'Admin']);
        $userRole = Role::factory()->create(['name' => 'User']);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);
        $author = User::factory()->create(['role_id' => $userRole->id]);

        $task = $this->pendingTask($author);

        $this->actingAs($admin)->post(route('admin.task-applications.approve', $task))
            ->assertRedirect(route('admin.applications.index'));

        Queue::assertPushed(GenerateTaskTestsJob::class, fn (GenerateTaskTestsJob $job) => $job->taskId === $task->id
            && $job->intent === TaskTestGenerationIntent::Approve);

        $task->refresh();
        $this->assertSame(TaskStatus::CREATED, $task->status());
        $this->assertSame(TaskTestGenerationStatus::Pending, $task->test_generation_status);
    }

    public function test_admin_can_approve_application_with_edits(): void
    {
        Queue::fake();

        $admin = User::factory()->create(['role_id' => Role::factory()->create(['name' => 'Admin'])->id]);
        $author = User::factory()->create(['role_id' => Role::factory()->create(['name' => 'User'])->id]);
        $task = $this->pendingTask($author);

        $this->actingAs($admin)->post(route('admin.task-applications.approve', $task), [
            'function_parameters' => TaskTestFixtures::FUNCTION_PARAMETERS,
            'reference_code' => TaskTestFixtures::REFERENCE_BODY,
            'answer' => 'expected output',
        ])->assertRedirect(route('admin.applications.index'));

        $task->refresh();
        $this->assertSame(TaskTestFixtures::REFERENCE_BODY, $task->reference_code);
        $this->assertSame('expected output', $task->answer);
        $this->assertSame(TaskTestGenerationStatus::Pending, $task->test_generation_status);
    }

    public function test_successful_generation_after_approve_publishes_task(): void
    {
        $admin = User::factory()->create(['role_id' => Role::factory()->create(['name' => 'Admin'])->id]);
        $author = User::factory()->create(['role_id' => Role::factory()->create(['name' => 'User'])->id]);
        $task = $this->pendingTask($author);

        Queue::fake();

        $this->actingAs($admin)->post(route('admin.task-applications.approve', $task));

        $this->runTaskTestGenerationJob($task, TaskTestGenerationIntent::Approve);

        $this->assertSame(TaskStatus::APPROVED, $task->status());
        $this->assertSame(TaskTestGenerationStatus::Succeeded, $task->test_generation_status);
    }

    public function test_admin_can_reject_application_without_changing_its_author_or_fields(): void
    {
        $admin = User::factory()->create(['role_id' => Role::factory()->create(['name' => 'Admin'])->id]);
        $author = User::factory()->create(['role_id' => Role::factory()->create(['name' => 'User'])->id]);
        $task = $this->pendingTask($author);

        $this->actingAs($admin)
            ->post(route('admin.task-applications.reject', $task))
            ->assertRedirect(route('admin.applications.index'));

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'user_id' => $author->id,
            'reference_code' => TaskTestFixtures::REFERENCE_BODY,
            'answer' => 'original answer',
            'status' => TaskStatus::REJECTED->value,
        ]);
    }

    public function test_approval_ignores_empty_optional_edits(): void
    {
        Queue::fake();

        $admin = User::factory()->create(['role_id' => Role::factory()->create(['name' => 'Admin'])->id]);
        $author = User::factory()->create(['role_id' => Role::factory()->create(['name' => 'User'])->id]);
        $task = $this->pendingTask($author);

        $this->actingAs($admin)
            ->post(route('admin.task-applications.approve', $task), [
                'reference_code' => '',
                'answer' => null,
            ])
            ->assertRedirect(route('admin.applications.index'));

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'reference_code' => TaskTestFixtures::REFERENCE_BODY,
            'answer' => 'original answer',
            'status' => TaskStatus::CREATED->value,
            'test_generation_status' => TaskTestGenerationStatus::Pending->value,
        ]);
    }

    public function test_decided_applications_cannot_be_approved_or_rejected_again(): void
    {
        $admin = User::factory()->create(['role_id' => Role::factory()->create(['name' => 'Admin'])->id]);
        $author = User::factory()->create(['role_id' => Role::factory()->create(['name' => 'User'])->id]);

        foreach ([TaskStatus::APPROVED, TaskStatus::REJECTED] as $status) {
            $task = $this->pendingTask($author);
            $task->update(['status' => $status]);

            $this->actingAs($admin)
                ->post(route('admin.task-applications.approve', $task), ['answer' => 'changed'])
                ->assertNotFound();
            $this->actingAs($admin)
                ->post(route('admin.task-applications.reject', $task))
                ->assertNotFound();

            $this->assertDatabaseHas('tasks', [
                'id' => $task->id,
                'status' => $status->value,
                'answer' => 'original answer',
            ]);
        }
    }

    public function test_transition_action_reports_a_decided_application_as_missing_model(): void
    {
        $author = User::factory()->create(['role_id' => Role::factory()->create(['name' => 'User'])->id]);
        $task = $this->pendingTask($author);
        $task->update(['status' => TaskStatus::APPROVED]);

        try {
            app(RejectTaskApplicationAction::class)->execute($task);
            $this->fail('A decided application should not transition again.');
        } catch (ModelNotFoundException $exception) {
            $this->assertSame(Task::class, $exception->getModel());
            $this->assertSame([$task->getKey()], $exception->getIds());
        }

        $this->assertSame(TaskStatus::APPROVED, $task->fresh()?->status());
    }

    public function test_moderator_can_submit_task_application(): void
    {
        $role = Role::factory()->create(['name' => 'Moderator']);
        $user = User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($user)
            ->post(route('task-applications.store'), [
                'title' => 'Moderator kata',
                'description' => 'Desc',
                'content' => 'Body',
                'function_parameters' => TaskTestFixtures::FUNCTION_PARAMETERS,
                'reference_code' => TaskTestFixtures::REFERENCE_BODY,
                'answer' => '42',
            ])
            ->assertRedirect(route('task-applications.index'));

        $this->assertDatabaseHas('tasks', [
            'user_id' => $user->id,
            'status' => TaskStatus::CREATED->value,
        ]);
    }

    public function test_moderator_does_not_see_own_application_in_moderation_list(): void
    {
        $moderatorRole = Role::factory()->create(['name' => 'Moderator']);
        $userRole = Role::factory()->create(['name' => 'User']);
        $moderator = User::factory()->create(['role_id' => $moderatorRole->id]);
        $author = User::factory()->create(['role_id' => $userRole->id]);

        $own = $this->pendingTask($moderator);
        $other = $this->pendingTask($author);

        $this->actingAs($moderator)
            ->get(route('task-applications.moderation.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('applications', 1)
                ->where('applications.0.id', $other->id));

        $this->actingAs($moderator)
            ->get(route('task-applications.moderation.show', $own))
            ->assertNotFound();
    }

    public function test_moderator_can_approve_someone_elses_application(): void
    {
        Queue::fake();

        $moderator = User::factory()->create(['role_id' => Role::factory()->create(['name' => 'Moderator'])->id]);
        $author = User::factory()->create(['role_id' => Role::factory()->create(['name' => 'User'])->id]);
        $task = $this->pendingTask($author);

        $this->actingAs($moderator)
            ->post(route('task-applications.moderation.approve', $task))
            ->assertRedirect(route('task-applications.moderation.index'));

        $task->refresh();
        $this->assertSame(TaskTestGenerationStatus::Pending, $task->test_generation_status);
    }

    public function test_regular_user_cannot_access_moderation_routes(): void
    {
        $user = User::factory()->create([
            'role_id' => Role::factory()->create(['name' => 'User'])->id,
        ]);

        $this->actingAs($user)
            ->get(route('task-applications.moderation.index'))
            ->assertRedirect(route('home'));
    }

    public function test_moderator_cannot_access_admin_panel(): void
    {
        $moderator = User::factory()->create([
            'role_id' => Role::factory()->create(['name' => 'Moderator'])->id,
        ]);

        $this->actingAs($moderator)
            ->get(route('admin.index'))
            ->assertRedirect(route('home'));
    }

    private function pendingTask(User $author): Task
    {
        return Task::query()->create([
            'user_id' => $author->id,
            'title' => 'Pending task',
            'description' => 'Description',
            'content' => 'Instructions',
            'function_parameters' => TaskTestFixtures::FUNCTION_PARAMETERS,
            'reference_code' => TaskTestFixtures::REFERENCE_BODY,
            'answer' => 'original answer',
            'status' => TaskStatus::CREATED,
        ]);
    }
}