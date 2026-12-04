<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTrainerCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_publication_uses_shared_trainer_fields_and_approved_status(): void
    {
        $admin = User::factory()->create([
            'role_id' => Role::factory()->create(['name' => 'Admin'])->id,
        ]);

        $this->actingAs($admin)->post(route('admin.trainers.store'), [
            'title' => 'Sum two numbers',
            'description' => 'Warm-up kata',
            'content' => 'Read a and b, print a+b',
            'reference_code' => 'print(42)',
            'answer' => '42',
        ])->assertRedirect(route('admin.index', ['tab' => 'trainers']));

        $this->assertDatabaseHas('tasks', [
            'user_id' => $admin->id,
            'title' => 'Sum two numbers',
            'description' => 'Warm-up kata',
            'content' => 'Read a and b, print a+b',
            'reference_code' => 'print(42)',
            'answer' => '42',
            'status' => TaskStatus::APPROVED->value,
        ]);
    }

    public function test_admin_publication_defaults_optional_reference_code_to_empty_string(): void
    {
        $admin = User::factory()->create([
            'role_id' => Role::factory()->create(['name' => 'Admin'])->id,
        ]);

        $this->actingAs($admin)->post(route('admin.trainers.store'), [
            'title' => 'Task without sample code',
            'description' => 'Description',
            'content' => 'Instructions',
            'answer' => '42',
        ])->assertRedirect(route('admin.index', ['tab' => 'trainers']));

        $this->assertDatabaseHas('tasks', [
            'user_id' => $admin->id,
            'title' => 'Task without sample code',
            'reference_code' => '',
            'status' => TaskStatus::APPROVED->value,
        ]);
    }
}
