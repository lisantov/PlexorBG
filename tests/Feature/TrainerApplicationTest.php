<?php

namespace Tests\Feature;

use App\Actions\Trainers\TransitionTrainerApplication;
use App\Enums\TaskStatus;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrainerApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_submit_trainer_application(): void
    {
        $role = Role::factory()->create(['name' => 'User']);
        $user = User::factory()->create(['role_id' => $role->id]);

        $response = $this->actingAs($user)->post(route('trainer-applications.store'), [
            'title' => 'Sum two numbers',
            'description' => 'Warm-up kata',
            'content' => 'Read a and b, print a+b',
            'reference_code' => 'a, b = map(int, input().split())\nprint(a + b)',
            'answer' => '42',
        ]);

        $response->assertRedirect(route('trainer-applications.index'));

        $this->assertDatabaseHas('tasks', [
            'user_id' => $user->id,
            'title' => 'Sum two numbers',
            'description' => 'Warm-up kata',
            'content' => 'Read a and b, print a+b',
            'reference_code' => 'a, b = map(int, input().split())\\nprint(a + b)',
            'answer' => '42',
            'status' => TaskStatus::CREATED->value,
        ]);
    }

    public function test_admin_cannot_submit_trainer_application(): void
    {
        $adminRole = Role::factory()->create(['name' => 'Admin']);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);

        $response = $this->actingAs($admin)->post(route('trainer-applications.store'), [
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

    public function test_admin_can_approve_application_without_changes(): void
    {
        $adminRole = Role::factory()->create(['name' => 'Admin']);
        $userRole = Role::factory()->create(['name' => 'User']);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);
        $author = User::factory()->create(['role_id' => $userRole->id]);

        $task = Task::query()->create([
            'user_id' => $author->id,
            'title' => 'Pending task',
            'description' => 'Desc',
            'content' => 'Do work',
            'reference_code' => 'print("ok")',
            'answer' => 'ok',
            'status' => TaskStatus::CREATED,
        ]);

        $response = $this->actingAs($admin)->post(
            route('admin.trainer-applications.approve', $task),
        );

        $response->assertRedirect(route('admin.index', ['tab' => 'applications']));

        $task->refresh();
        $this->assertSame(TaskStatus::APPROVED, $task->status);
        $this->assertSame('print("ok")', $task->reference_code);
        $this->assertSame('ok', $task->answer);
    }

    public function test_admin_can_approve_application_with_edits(): void
    {
        $adminRole = Role::factory()->create(['name' => 'Admin']);
        $userRole = Role::factory()->create(['name' => 'User']);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);
        $author = User::factory()->create(['role_id' => $userRole->id]);

        $task = Task::query()->create([
            'user_id' => $author->id,
            'title' => 'Pending task',
            'description' => 'Desc',
            'content' => 'Do work',
            'reference_code' => 'print("ok")',
            'answer' => 'ok',
            'status' => TaskStatus::CREATED,
        ]);

        $response = $this->actingAs($admin)->post(
            route('admin.trainer-applications.approve', $task),
            [
                'reference_code' => 'print("fixed")',
                'answer' => 'expected output',
            ],
        );

        $response->assertRedirect(route('admin.index', ['tab' => 'applications']));

        $task->refresh();
        $this->assertSame(TaskStatus::APPROVED, $task->status);
        $this->assertSame('print("fixed")', $task->reference_code);
        $this->assertSame('expected output', $task->answer);
    }

    public function test_admin_can_reject_application_without_changing_its_author_or_fields(): void
    {
        $admin = User::factory()->create(['role_id' => Role::factory()->create(['name' => 'Admin'])->id]);
        $author = User::factory()->create(['role_id' => Role::factory()->create(['name' => 'User'])->id]);
        $task = $this->pendingTask($author);

        $this->actingAs($admin)
            ->post(route('admin.trainer-applications.reject', $task))
            ->assertRedirect(route('admin.index', ['tab' => 'applications']));

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'user_id' => $author->id,
            'title' => 'Pending task',
            'reference_code' => 'original code',
            'answer' => 'original answer',
            'status' => TaskStatus::REJECTED->value,
        ]);
    }

    public function test_approval_ignores_empty_optional_edits(): void
    {
        $admin = User::factory()->create(['role_id' => Role::factory()->create(['name' => 'Admin'])->id]);
        $author = User::factory()->create(['role_id' => Role::factory()->create(['name' => 'User'])->id]);
        $task = $this->pendingTask($author);

        $this->actingAs($admin)
            ->post(route('admin.trainer-applications.approve', $task), [
                'reference_code' => '',
                'answer' => null,
            ])
            ->assertRedirect(route('admin.index', ['tab' => 'applications']));

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'user_id' => $author->id,
            'reference_code' => 'original code',
            'answer' => 'original answer',
            'status' => TaskStatus::APPROVED->value,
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
                ->post(route('admin.trainer-applications.approve', $task), ['answer' => 'changed'])
                ->assertNotFound();
            $this->actingAs($admin)
                ->post(route('admin.trainer-applications.reject', $task))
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
            app(TransitionTrainerApplication::class)->reject($task);
            $this->fail('A decided application should not transition again.');
        } catch (ModelNotFoundException $exception) {
            $this->assertSame(Task::class, $exception->getModel());
            $this->assertSame([$task->getKey()], $exception->getIds());
        }

        $this->assertSame(TaskStatus::APPROVED, $task->fresh()?->status());
    }

    private function pendingTask(User $author): Task
    {
        return Task::query()->create([
            'user_id' => $author->id,
            'title' => 'Pending task',
            'description' => 'Description',
            'content' => 'Instructions',
            'reference_code' => 'original code',
            'answer' => 'original answer',
            'status' => TaskStatus::CREATED,
        ]);
    }
}
