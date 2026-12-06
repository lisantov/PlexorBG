<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Role;
use App\Models\Solution;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\TaskTestFixtures;
use Tests\TestCase;

class SolutionSortTest extends TestCase
{
    use RefreshDatabase;

    public function test_task_solutions_can_be_sorted_by_likes(): void
    {
        $role = Role::factory()->create(['name' => 'User']);
        $author = User::factory()->create(['role_id' => $role->id]);
        $liker = User::factory()->create(['role_id' => $role->id]);

        $task = Task::query()->create([
            'user_id' => $author->id,
            'title' => 'Task',
            'description' => 'D',
            'content' => 'C',
            'answer' => '1',
            'status' => TaskStatus::APPROVED,
            ...TaskTestFixtures::publishedTaskTestAttributes(),
        ]);

        $older = $this->makeSolution($author, $task, 'old');
        $newer = $this->makeSolution($author, $task, 'new');

        $newer->likes()->create(['user_id' => $liker->id]);

        $this->get(route('tasks.show', [
            'task' => $task,
            'tab' => 'solutions',
            'solution_sort' => 'likes',
        ]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('solution_sort', 'likes')
                ->where('solutions.0.id', $newer->id)
                ->where('solutions.1.id', $older->id));
    }

    private function makeSolution(User $user, Task $task, string $code): Solution
    {
        $session = \App\Models\SolutionSession::query()->create([
            'user_id' => $user->id,
            'task_id' => $task->id,
            'status' => \App\Enums\SolutionSessionStatus::FINISHED,
            'payload' => $code,
        ]);

        return Solution::query()->create([
            'user_id' => $user->id,
            'task_id' => $task->id,
            'session_id' => $session->id,
            'code' => $code,
        ]);
    }
}