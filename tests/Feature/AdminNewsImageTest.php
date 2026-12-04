<?php

namespace Tests\Feature;

use App\Models\News;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class AdminNewsImageTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_stores_image_and_news_row(): void
    {
        Storage::fake('public');
        $adminRole = Role::factory()->create(['name' => 'Admin']);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);

        $response = $this->actingAs($admin)->post(route('admin.news.store'), [
            'title' => 'Published',
            'content' => 'Published content',
            'image' => $this->image(),
        ]);

        $response->assertRedirect(route('admin.index', ['tab' => 'news']));
        $news = News::query()->sole();
        $this->assertSame($admin->id, $news->author_id);
        $this->assertSame('Published', $news->title);
        $this->assertNotNull($news->image_path);
        Storage::disk('public')->assertExists($news->image_path);
    }

    public function test_failed_create_removes_new_image(): void
    {
        Storage::fake('public');
        $adminRole = Role::factory()->create(['name' => 'Admin']);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);
        News::creating(fn () => false);

        $response = $this->actingAs($admin)->post(route('admin.news.store'), [
            'title' => 'Unpublished',
            'content' => 'Unpublished content',
            'image' => $this->image(),
        ]);

        $response->assertInternalServerError();
        $this->assertDatabaseCount('news', 0);
        $this->assertSame([], Storage::disk('public')->allFiles('news'));
    }

    public function test_successful_replacement_deletes_old_image_after_update(): void
    {
        Storage::fake('public');
        $disk = Storage::disk('public');
        $disk->put('news/old.jpg', 'old image');
        $adminRole = Role::factory()->create(['name' => 'Admin']);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);
        $news = News::query()->create([
            'author_id' => $admin->id,
            'title' => 'Original',
            'content' => 'Original content',
            'image_path' => 'news/old.jpg',
        ]);

        $response = $this->actingAs($admin)->put(route('admin.news.update', $news), [
            'title' => 'Updated',
            'content' => 'Updated content',
            'image' => $this->image(),
        ]);

        $response->assertRedirect(route('admin.index', ['tab' => 'news']));
        $news->refresh();
        $this->assertSame('Updated', $news->title);
        $this->assertNotSame('news/old.jpg', $news->image_path);
        $disk->assertMissing('news/old.jpg');
        $disk->assertExists($news->image_path);
    }

    public function test_remove_image_clears_path_and_deletes_old_file(): void
    {
        Storage::fake('public');
        $disk = Storage::disk('public');
        $disk->put('news/old.jpg', 'old image');
        $adminRole = Role::factory()->create(['name' => 'Admin']);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);
        $news = News::query()->create([
            'author_id' => $admin->id,
            'title' => 'Original',
            'content' => 'Original content',
            'image_path' => 'news/old.jpg',
        ]);

        $response = $this->actingAs($admin)->put(route('admin.news.update', $news), [
            'title' => 'Updated',
            'content' => 'Updated content',
            'remove_image' => true,
        ]);

        $response->assertRedirect(route('admin.index', ['tab' => 'news']));
        $this->assertNull($news->fresh()->image_path);
        $disk->assertMissing('news/old.jpg');
    }

    public function test_failed_replacement_preserves_old_image_and_news_row(): void
    {
        Storage::fake('public');
        $disk = Storage::disk('public');
        $disk->put('news/old.jpg', 'old image');

        $adminRole = Role::factory()->create(['name' => 'Admin']);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);
        $news = News::query()->create([
            'author_id' => $admin->id,
            'title' => 'Original',
            'content' => 'Original content',
            'image_path' => 'news/old.jpg',
        ]);

        $failingDisk = Mockery::mock($disk)->makePartial();
        $failingDisk->shouldReceive('putFileAs')->once()->andReturn(false);
        Storage::set('public', $failingDisk);

        $response = $this->actingAs($admin)->put(route('admin.news.update', $news), [
            'title' => 'Updated',
            'content' => 'Updated content',
            'image' => UploadedFile::fake()->createWithContent('new.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Y9l5xkAAAAASUVORK5CYII=')),
        ]);

        $response->assertInternalServerError();
        $this->assertTrue($disk->exists('news/old.jpg'));
        $this->assertDatabaseHas('news', [
            'id' => $news->id,
            'title' => 'Original',
            'image_path' => 'news/old.jpg',
        ]);
    }

    public function test_failed_database_update_removes_new_image_and_preserves_old_image(): void
    {
        Storage::fake('public');
        $disk = Storage::disk('public');
        $disk->put('news/old.jpg', 'old image');

        $adminRole = Role::factory()->create(['name' => 'Admin']);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);
        $news = News::query()->create([
            'author_id' => $admin->id,
            'title' => 'Original',
            'content' => 'Original content',
            'image_path' => 'news/old.jpg',
        ]);

        News::updating(fn () => false);

        $response = $this->actingAs($admin)->put(route('admin.news.update', $news), [
            'title' => 'Updated',
            'content' => 'Updated content',
            'image' => UploadedFile::fake()->createWithContent('new.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Y9l5xkAAAAASUVORK5CYII=')),
        ]);

        $response->assertInternalServerError();
        $this->assertSame(['news/old.jpg'], $disk->allFiles('news'));
        $this->assertDatabaseHas('news', [
            'id' => $news->id,
            'title' => 'Original',
            'image_path' => 'news/old.jpg',
        ]);
    }

    private function image(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('new.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Y9l5xkAAAAASUVORK5CYII='));
    }
}
