<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateAdmin extends Command
{
    // This is the command you will type in the terminal
    protected $signature = 'admin:create';
    protected $description = 'Create a new admin user from the CLI';

    public function handle()
    {
        $this->info('--- Admin Creation Wizard ---');
        
        $name = $this->ask('Enter Name');
        $id_number = $this->ask('Enter ID Number');
        $password = $this->secret('Enter Password');

        $user = User::create([
            'name' => $name,
            'id_number' => $id_number,
            'password' => Hash::make($password),
            'role' => 'admin',
        ]);

        $this->info('Admin "' . $user->name . '" created successfully!');
    }
}