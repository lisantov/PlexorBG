<?php

namespace Tests\Feature;

use App\Enums\NewsStatus;
use App\Models\News;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewsStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_view_hidden_news(): void
    {
        $author = User::factory()->create([
            'role_id' => Role::factory()->create(['name' => 'User'])->id,
        ]);

        $news = News::query()->create([
            'author_id' => $author->id,
            'title' => 'Hidden post',
            'content' => 'Secret',
            'image_path' => null,
            'status' => NewsStatus::HIDDEN,
        ]);

        $this->get(route('news.show', $news))->assertNotFound();
    }

    public function test_admin_can_filter_news_by_status_in_dashboard(): void
    {
        $adminRole = Role::factory()->create(['name' => 'Admin']);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);

        $authorId = $admin->id;

        News::query()->create([
            'author_id' => $authorId,
            'title' => 'Published',
            'content' => 'A',
            'status' => NewsStatus::PUBLISHED,
        ]);

        News::query()->create([
            'author_id' => $authorId,
            'title' => 'Draft item',
            'content' => 'B',
            'status' => NewsStatus::DRAFT,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.index', ['tab' => 'news', 'news_status' => 'DRAFT']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('news_status', 'DRAFT')
                ->has('news', 1)
                ->where('news.0.title', 'Draft item'));
    }
}