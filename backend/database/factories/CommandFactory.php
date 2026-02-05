<?php

namespace Database\Factories;

use App\Models\Agent;
use App\Models\Command;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CommandFactory extends Factory
{
    protected $model = Command::class;

    public function definition()
    {
        return [
            'agent_id' => Agent::factory(),
            'command' => 'ls -la',
            'status' => 'pending',
            'user_id' => User::factory(),
        ];
    }
}
