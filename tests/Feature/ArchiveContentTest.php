<?php

namespace Tests\Feature;

use App\Enums\NewsStatus;
use App\Enums\TaskStatus;
use App\Models\News;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\TaskTestFixtures;
use Tests\TestCase;

class ArchiveContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_archives_news_instead_of_deleting_row(): void
    {
        $admin = User::factory()->create([
            'role_id' => Role::factory()->create(['name' => 'Admin'])->id,
        ]);

        $news = News::query()->create([
            'author_id' => $admin->id,
            'title' => 'To archive',
            'content' => 'Body',
            'status' => NewsStatus::PUBLISHED,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.news.destroy', $news))
            ->assertRedirect(route('admin.news.index'));

        $news->refresh();

        $this->assertSame(NewsStatus::ARCHIVED, $news->status());
        $this->assertDatabaseHas('news', ['id' => $news->id]);
    }

    public function test_admin_archives_task_instead_of_deleting_row(): void
    {
        $admin = User::factory()->create([
            'role_id' => Role::factory()->create(['name' => 'Admin'])->id,
        ]);

        $task = Task::query()->create([
            'user_id' => $admin->id,
            'title' => 'Task',
            'description' => 'D',
            'content' => 'C',
            'answer' => '1',
            'status' => TaskStatus::APPROVED,
            ...TaskTestFixtures::publishedTaskTestAttributes(),
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.tasks.destroy', $task))
            ->assertRedirect(route('admin.tasks.index'));

        $task->refresh();

        $this->assertSame(TaskStatus::ARCHIVED, $task->status());
        $this->assertDatabaseHas('tasks', ['id' => $task->id]);

        $this->get(route('tasks.show', $task))->assertNotFound();
    }
}