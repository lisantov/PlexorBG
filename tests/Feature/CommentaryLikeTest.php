<?php

namespace Tests\Feature;

use App\Models\Commentary;
use App\Models\News;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentaryLikeTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_toggle_comment_like(): void
    {
        $role = Role::factory()->create(['name' => 'User']);
        $author = User::factory()->create(['role_id' => $role->id]);
        $user = User::factory()->create(['role_id' => $role->id]);

        $news = News::query()->create([
            'author_id' => $author->id,
            'title' => 'News',
            'content' => 'Body',
        ]);

        $comment = Commentary::query()->create([
            'commentable_type' => News::class,
            'commentable_id' => $news->id,
            'user_id' => $author->id,
            'content' => 'Hello',
            'parent_id' => null,
        ]);

        $this->actingAs($user)
            ->post(route('comments.like.toggle', $comment))
            ->assertRedirect();

        $this->assertDatabaseHas('likes', [
            'likeable_type' => Commentary::class,
            'likeable_id' => $comment->id,
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->from(route('news.show', $news))
            ->post(route('comments.like.toggle', $comment))
            ->assertRedirect();

        $this->assertDatabaseMissing('likes', [
            'likeable_type' => Commentary::class,
            'likeable_id' => $comment->id,
            'user_id' => $user->id,
        ]);
    }
}