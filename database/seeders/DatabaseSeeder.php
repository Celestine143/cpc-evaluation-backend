<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder {
    public function run(): void {
        // Admin
        User::updateOrCreate(['id_number' => 'ADMIN-001'], [
            'name' => 'System Admin', 'password' => Hash::make('password123'), 'role' => 'admin'
        ]);
        // Default Teacher
        User::updateOrCreate(['id_number' => 'TCH-001'], [
            'name' => 'Teacher One', 'password' => Hash::make('password123'), 'role' => 'teacher'
        ]);
    }
}