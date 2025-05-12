<?php

namespace Database\Seeders;

use App\Models\Error;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run()
    {
        User::factory(10)->create()->each(function (User $user) {

            Error::factory(rand(1, 3))->create([
                'user_id' => $user->id,
                'error_code' => 'ERR'.rand(100, 999),
                'error_message' => 'This is a sample error message.',
                'occurred_at' => now(),
            ]);
        });
    }
}
