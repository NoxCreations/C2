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
        User::create([
            'username' => 'admin',
            'email' => config('services.default_users.admin.email'),
            'password' => Hash::make(config('services.default_users.admin.password')),
            'role' => 'admin',
            'status' => 1,
            'email_verified_at' => now(),
        ]);

        echo "✅ Admin user created: " . config('services.default_users.admin.email') . " / " . config('services.default_users.admin.password') . "\n";

        User::create([
            'username' => 'operator',
            'email' => config('services.default_users.operator.email'),
            'password' => Hash::make(config('services.default_users.operator.password')),
            'role' => 'user',
            'status' => 1,
            'email_verified_at' => now(),
        ]);

        echo "✅ Operator user created: " . config('services.default_users.operator.email') . " / " . config('services.default_users.operator.password') . "\n";
    }
}
