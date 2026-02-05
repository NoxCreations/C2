<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AgentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $agents = [
            [
                'uuid' => '550e8400-e29b-41d4-a716-446655440000',
                'hostname' => 'DESKTOP-PROD-01',
                'ip_address' => '192.168.1.100',
                'platform' => 'Windows 11 Pro',
                'architecture' => 'x64',
                'metadata' => json_encode([
                    'cpu' => 'Intel Core i7-12700K',
                    'ram' => '32GB',
                    'user' => 'john.doe',
                    'domain' => 'CORPORATE'
                ]),
                'last_seen_at' => now()->subMinutes(2),
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'uuid' => '661f9500-f38c-11d0-a765-00a0c91e6bf6',
                'hostname' => 'LNX-SERVER-01',
                'ip_address' => '10.0.0.5',
                'platform' => 'Ubuntu 22.04 LTS',
                'architecture' => 'x64',
                'metadata' => json_encode([
                    'cpu' => 'AMD EPYC 7543',
                    'ram' => '64GB',
                    'user' => 'root',
                    'kernel' => '5.15.0-91-generic'
                ]),
                'last_seen_at' => now()->subHour(),
                'status' => 'offline',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'uuid' => '772fa611-a49d-22e1-b876-11b1d92f7cf7',
                'hostname' => 'LAPTOP-DEV-03',
                'ip_address' => '192.168.1.55',
                'platform' => 'Windows 10 Pro',
                'architecture' => 'x64',
                'metadata' => json_encode([
                    'cpu' => 'Intel Core i5-10400',
                    'ram' => '16GB',
                    'user' => 'developer',
                    'domain' => 'WORKGROUP'
                ]),
                'last_seen_at' => now()->subMinutes(5),
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'uuid' => '883fb722-b5ae-33f2-c987-22c2e93f8dg8',
                'hostname' => 'MAC-DESIGN-02',
                'ip_address' => '192.168.1.77',
                'platform' => 'macOS Sonoma 14.2',
                'architecture' => 'arm64',
                'metadata' => json_encode([
                    'cpu' => 'Apple M2 Pro',
                    'ram' => '32GB',
                    'user' => 'designer',
                    'model' => 'MacBook Pro 16"'
                ]),
                'last_seen_at' => now()->subMinutes(10),
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'uuid' => '994fc833-c6bf-44g3-d098-33d3fa4f9eh9',
                'hostname' => 'RPI-IOT-SENSOR',
                'ip_address' => '10.0.1.25',
                'platform' => 'Raspbian GNU/Linux 11',
                'architecture' => 'arm',
                'metadata' => json_encode([
                    'cpu' => 'ARM Cortex-A72',
                    'ram' => '4GB',
                    'user' => 'pi',
                    'model' => 'Raspberry Pi 4'
                ]),
                'last_seen_at' => now()->subDays(2),
                'status' => 'lost',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        // Add more realistic agents
        $platforms = ['Windows 11 Pro', 'Ubuntu 22.04 LTS', 'CentOS 8', 'Debian 11', 'Windows Server 2022'];
        $statuses = ['active', 'active', 'active', 'offline', 'lost'];

        for ($i = 6; $i <= 15; $i++) {
            $agents[] = [
                'uuid' => sprintf(
                    '%08x-%04x-%04x-%04x-%012x',
                    mt_rand(0, 0xffffffff),
                    mt_rand(0, 0xffff),
                    mt_rand(0, 0xffff),
                    mt_rand(0, 0xffff),
                    mt_rand(0, 0xffffffffffff)
                ),
                'hostname' => 'NODE-' . str_pad($i, 3, '0', STR_PAD_LEFT),
                'ip_address' => '10.0.' . mt_rand(0, 255) . '.' . mt_rand(1, 254),
                'platform' => $platforms[array_rand($platforms)],
                'architecture' => mt_rand(0, 1) ? 'x64' : 'arm64',
                'metadata' => json_encode([
                    'cpu' => 'Generic CPU',
                    'ram' => (mt_rand(4, 64)) . 'GB',
                    'user' => 'user' . $i,
                ]),
                'last_seen_at' => now()->subMinutes(mt_rand(1, 1440)),
                'status' => $statuses[array_rand($statuses)],
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        DB::table('agents')->insert($agents);
        echo "✅ Created " . count($agents) . " demo agents\n";
    }
}
