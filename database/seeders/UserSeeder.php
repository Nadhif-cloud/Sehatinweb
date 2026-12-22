<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Seed akun demo standar untuk pengujian JWT Authentication (Task 01 - Task 03).
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'user@example.com'],
            [
                'name' => 'User Sehatin',
                'role' => 'user',
                'password' => 'password',
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'admin@sehatin.id'],
            [
                'name' => 'Admin Sehatin',
                'role' => 'admin',
                'password' => 'password',
            ],
        );
    }
}
