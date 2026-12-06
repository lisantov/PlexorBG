<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_page_includes_password_form()
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->get(route('settings.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('settings/Account'));
    }

    public function test_password_can_be_updated()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from(route('settings.index'))
            ->put(route('user-password.update'), [
                'current_password' => 'password',
                'password' => 'abc123',
                'password_confirmation' => 'abc123',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('settings.index'));

        $this->assertTrue(Hash::check('abc123', $user->refresh()->password_hash));
    }

    public function test_correct_password_must_be_provided_to_update_password()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from(route('settings.index'))
            ->put(route('user-password.update'), [
                'current_password' => 'wrong-password',
                'password' => 'abc123',
                'password_confirmation' => 'abc123',
            ]);

        $response
            ->assertSessionHasErrors('current_password')
            ->assertRedirect(route('settings.index'));
    }
}