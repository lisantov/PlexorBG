<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RememberTokenMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_preserves_an_existing_token_when_applied_or_rolled_back(): void
    {
        $user = User::factory()->create(['remember_token' => 'existing-token']);
        $migration = require database_path('migrations/2026_11_24_115648_add_remember_token_to_users_table.php');

        $migration->up();
        $migration->down();

        $this->assertTrue(Schema::hasColumn('users', 'remember_token'));
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'remember_token' => 'existing-token',
        ]);
    }

    public function test_an_older_schema_keeps_token_data_after_up_and_down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropRememberToken();
        });

        $migration = require database_path('migrations/2026_11_24_115648_add_remember_token_to_users_table.php');
        $migration->up();

        $user = User::factory()->create(['remember_token' => 'created-after-up']);
        $migration->down();

        $this->assertTrue(Schema::hasColumn('users', 'remember_token'));
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'remember_token' => 'created-after-up',
        ]);
    }
}
