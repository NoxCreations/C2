<?php

namespace Database\Factories;

use App\Models\Agent;
use Illuminate\Database\Eloquent\Factories\Factory;

class AgentFactory extends Factory
{
    protected $model = Agent::class;

    public function definition()
    {
        return [
            'uuid' => fake()->uuid(),
            'hostname' => fake()->domainName(),
            'os' => fake()->randomElement(['Windows', 'Linux', 'macOS']),
            'ip_address' => fake()->ipv4(),
            'mac_address' => fake()->macAddress(),
            'architecture' => 'x86_64',
            'kernel_version' => '5.15.0',
            'agent_version' => '1.0.0',
            'country' => fake()->country(),
            'city' => fake()->city(),
            'last_seen_at' => now(),
            'first_seen_at' => now(),
            'status' => 'active',
            'notes' => fake()->sentence(),
        ];
    }
}
