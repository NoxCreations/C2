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
            'distro' => strtolower($os),
            'distro_version' => '22.04',
            'distro_family' => strtolower($os),
            'package_manager' => $os === 'Linux' ? 'apt' : null,
            'kernel_version' => '6.8.0-45-generic',
            'init_system' => $os === 'Linux' ? 'systemd' : null,
            'container' => null,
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
