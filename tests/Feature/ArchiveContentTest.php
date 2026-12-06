<?php

namespace Tests\Feature;

use App\Enums\NewsStatus;
use App\Enums\TaskStatus;
use App\Models\News;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            ->assertRedirect(route('admin.index', ['tab' => 'news']));

        $news->refresh();

        $this->assertSame(NewsStatus::ARCHIVED, $news->status());
        $this->assertDatabaseHas('news', ['id' => $news->id]);
    }

    public function test_admin_archives_trainer_instead_of_deleting_row(): void
    {
        $admin = User::factory()->create([
            'role_id' => Role::factory()->create(['name' => 'Admin'])->id,
        ]);

        $task = Task::query()->create([
            'user_id' => $admin->id,
            'title' => 'Trainer',
            'description' => 'D',
            'content' => 'C',
            'reference_code' => '',
            'answer' => '1',
            'status' => TaskStatus::APPROVED,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.trainers.destroy', $task))
            ->assertRedirect(route('admin.index', ['tab' => 'trainers']));

        $task->refresh();

        $this->assertSame(TaskStatus::ARCHIVED, $task->status());
        $this->assertDatabaseHas('tasks', ['id' => $task->id]);

        $this->get(route('trainers.show', $task))->assertNotFound();
    }
}