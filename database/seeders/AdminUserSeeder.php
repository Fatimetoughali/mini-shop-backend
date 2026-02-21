<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Créer un Admin
        if (!User::where('email', 'admin@minishop.com')->exists()) {
            User::create([
                'name' => 'Admin User',
                'email' => 'admin@minishop.com',
                'phone_number' => '0600000000',
                'password' => Hash::make('admin123'), // Changé pour être plus simple
                'role' => 'admin',
            ]);
        }

        // Créer un Utilisateur normal pour tester
        if (!User::where('email', 'client@minishop.com')->exists()) {
            User::create([
                'name' => 'Client Test',
                'email' => 'client@minishop.com',
                'phone_number' => '0611111111',
                'password' => Hash::make('password123'),
                'role' => 'user',
            ]);
        }
    }
}
