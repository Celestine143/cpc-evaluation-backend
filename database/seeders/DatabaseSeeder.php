<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create Admin
        User::updateOrCreate(
            ['email' => 'admin@cpc.edu.ph'],
            [
                'name' => 'System Admin',
                'password' => Hash::make('password123'),
                'role' => 'admin',
            ]
        );

        // 2. Create Teacher
        User::updateOrCreate(
            ['email' => 'teacher@cpc.edu.ph'],
            [
                'name' => 'Teacher Name',
                'password' => Hash::make('password123'),
                'role' => 'teacher',
            ]
        );
    }
}