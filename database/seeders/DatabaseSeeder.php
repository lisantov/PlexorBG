<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Создаёт роли, учётные записи и демонстрационное наполнение.
     */
    public function run(): void
    {
        $userRole = Role::query()->firstOrCreate(['name' => 'User']);
        $adminRole = Role::query()->firstOrCreate(['name' => 'Admin']);
        Role::query()->firstOrCreate(['name' => 'Moderator']);

        User::query()->updateOrCreate(
            ['login' => 'admin'],
            [
                'role_id' => $adminRole->id,
                'email' => 'admin@example.com',
                'password_hash' => 'admin',
            ],
        );

        User::query()->updateOrCreate(
            ['login' => 'user'],
            [
                'role_id' => $userRole->id,
                'email' => 'user@example.com',
                'password_hash' => 'user',
            ],
        );

        $this->call(DemoContentSeeder::class);
    }
}