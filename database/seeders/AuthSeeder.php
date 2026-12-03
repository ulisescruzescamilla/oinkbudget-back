<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AuthSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::create([
            'name' => 'User Example',
            'email' => 'admin@example.com',
            'password' => 'password',
            'email_verified_at' => now(),
        ]);
    }
}
