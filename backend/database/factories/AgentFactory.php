<?php

namespace Database\Factories;

use App\Models\Agent;
use Illuminate\Database\Eloquent\Factories\Factory;

class AgentFactory extends Factory
{
    protected $model = Agent::class;

    public function definition()
    {
        $os = fake()->randomElement(['Windows', 'Linux', 'macOS']);
        $arch = 'x86_64';

        return [
            'uuid' => fake()->uuid(),
            'hostname' => fake()->domainName(),
            'ip_address' => fake()->ipv4(),
            'platform' => $os,
            'architecture' => $arch,
            'last_seen_at' => now(),
            'status' => 'active',
            'metadata' => [
                'os' => $os,
                'mac_address' => fake()->macAddress(),
                'kernel_version' => '5.15.0',
                'agent_version' => '1.0.0',
                'country' => fake()->country(),
                'city' => fake()->city(),
                'notes' => fake()->sentence(),
            ],
        ];
    }
}
