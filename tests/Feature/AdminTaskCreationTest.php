<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Enums\TaskTestGenerationIntent;
use App\Enums\TaskTestGenerationStatus;
use App\Jobs\GenerateTaskTestsJob;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Support\TaskTestFixtures;
use Tests\TestCase;

class AdminTaskCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_publication_queues_generation_instead_of_immediate_approval(): void
    {
        Queue::fake();

        $admin = User::factory()->create([
            'role_id' => Role::factory()->create(['name' => 'Admin'])->id,
        ]);

        $this->actingAs($admin)->post(route('admin.tasks.store'), [
            'title' => 'Sum two numbers',
            'description' => 'Warm-up kata',
            'content' => 'Read a and b, print a+b',
            'function_parameters' => 'a, b',
            'sample_input' => '2, 3',
            'reference_code' => TaskTestFixtures::REFERENCE_BODY,
            'answer' => '42',
        ])->assertRedirect(route('admin.tasks.index'));

        $this->assertDatabaseHas('tasks', [
            'user_id' => $admin->id,
            'title' => 'Sum two numbers',
            'reference_code' => TaskTestFixtures::REFERENCE_BODY,
            'function_parameters' => 'a, b',
            'status' => TaskStatus::CREATED->value,
            'test_generation_status' => TaskTestGenerationStatus::Pending->value,
        ]);

        Queue::assertPushed(GenerateTaskTestsJob::class, fn (GenerateTaskTestsJob $job) => $job->intent === TaskTestGenerationIntent::AdminPublish);
    }

    public function test_admin_publication_requires_reference_code(): void
    {
        $admin = User::factory()->create([
            'role_id' => Role::factory()->create(['name' => 'Admin'])->id,
        ]);

        $this->actingAs($admin)->post(route('admin.tasks.store'), [
            'title' => 'Task without sample code',
            'description' => 'Description',
            'content' => 'Instructions',
            'answer' => '42',
        ])->assertSessionHasErrors('reference_code');
    }
}