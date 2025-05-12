<?php

namespace Database\Factories;

use App\Models\Agent;
use App\Models\Log;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class LogFactory extends Factory
{
    protected $model = Log::class;

    public function definition()
    {
        return [
            'agent_id' => Agent::factory(),
            'user_id' => User::factory(),
            'event_type' => 'checkin',
            'message' => fake()->sentence(),
            'created_at' => now(),
        ];
    }
}
