<?php

namespace Tests\Feature;

use App\Enums\SolutionSessionStatus;
use App\Enums\TaskStatus;
use App\Models\Role;
use App\Models\Solution;
use App\Models\SolutionSession;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\TaskTestFixtures;
use Tests\TestCase;

class ProfileSolutionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_my_solutions_page_lists_user_solutions_with_task_links(): void
    {
        $role = Role::factory()->create(['name' => 'User']);
        $user = User::factory()->create(['role_id' => $role->id]);
        $task = Task::query()->create([
            'user_id' => $user->id,
            'title' => 'Sample task',
            'description' => 'Desc',
            'content' => 'Body',
            'answer' => '42',
            'status' => TaskStatus::APPROVED,
            ...TaskTestFixtures::publishedTaskTestAttributes(),
        ]);

        $session = SolutionSession::query()->create([
            'user_id' => $user->id,
            'task_id' => $task->id,
            'status' => SolutionSessionStatus::FINISHED,
            'payload' => 'print(1)',
        ]);

        Solution::query()->create([
            'user_id' => $user->id,
            'task_id' => $task->id,
            'session_id' => $session->id,
            'code' => 'print(1)',
        ]);

        $this->actingAs($user)
            ->get(route('user.solutions.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('profile/Solutions')
                ->has('solutions', 1)
                ->where('solutions.0.task_title', 'Sample task')
                ->where('solutions.0.code', 'print(1)'));
    }
}