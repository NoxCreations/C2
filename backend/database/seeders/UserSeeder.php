<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create Admin User
        User::create([
            'username' => 'admin',
            'email' => 'admin@c2.local',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'status' => 1,
            'email_verified_at' => now(),
        ]);

        echo "✅ Admin user created: admin@c2.local / password\n";

        // Create additional demo users if needed
        User::create([
            'username' => 'operator',
            'email' => 'operator@c2.local',
            'password' => Hash::make('password'),
            'role' => 'user',
            'status' => 1,
            'email_verified_at' => now(),
        ]);

        echo "✅ Operator user created: operator@c2.local / password\n";
    }
}
