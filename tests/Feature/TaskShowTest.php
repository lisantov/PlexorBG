<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\TaskTestFixtures;
use Tests\TestCase;

class TaskShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_task_page_includes_condition_and_samples(): void
    {
        $author = User::factory()->create([
            'role_id' => Role::factory()->create(['name' => 'User'])->id,
        ]);

        $task = Task::query()->create([
            'user_id' => $author->id,
            'title' => 'Sum',
            'description' => 'Short',
            'content' => 'Add two integers.',
            'answer' => '5',
            'status' => TaskStatus::APPROVED,
            ...TaskTestFixtures::publishedTaskTestAttributes(),
            'function_parameters' => 'a, b',
            'sample_input' => '2, 3',
        ]);

        $this->get(route('tasks.show', $task))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('task.content', 'Add two integers.')
                ->where('task.function_parameters', 'a, b')
                ->where('task.sample_input', '2, 3')
                ->where('task.sample_output', '5'));
    }
}