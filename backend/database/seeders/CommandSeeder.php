<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\User;

class CommandSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::where('email', 'admin@c2.local')->first();
        $agentIds = DB::table('agents')->pluck('id')->toArray();

        if (empty($agentIds)) {
            echo "⚠️  No agents found. Run AgentSeeder first.\n";
            return;
        }

        $commands = [];

        $commandTemplates = [
            ['cmd' => 'whoami', 'output' => 'CORPORATE\john.doe', 'status' => 'executed'],
            ['cmd' => 'ipconfig /all', 'output' => 'Windows IP Configuration...', 'status' => 'executed'],
            ['cmd' => 'systeminfo', 'output' => 'Host Name: DESKTOP-PROD-01...', 'status' => 'executed'],
            ['cmd' => 'netstat -an', 'output' => 'Active Connections...', 'status' => 'executed'],
            ['cmd' => 'tasklist', 'output' => 'Image Name PID Session Name...', 'status' => 'executed'],
            ['cmd' => 'dir C:\\', 'output' => 'Volume in drive C has no label...', 'status' => 'executed'],
            ['cmd' => 'ping google.com', 'output' => 'Pinging google.com [142.250.185.46]...', 'status' => 'executed'],
            ['cmd' => 'ls -la', 'output' => 'total 48\ndrwxr-xr-x...', 'status' => 'executed'],
            ['cmd' => 'ps aux', 'output' => 'USER PID %CPU %MEM...', 'status' => 'executed'],
            ['cmd' => 'uname -a', 'output' => 'Linux LNX-SERVER-01 5.15.0-91-generic...', 'status' => 'executed'],
            ['cmd' => 'cat /etc/passwd', 'output' => 'root:x:0:0:root:/root:/bin/bash...', 'status' => 'executed'],
            ['cmd' => 'hostname', 'output' => 'DESKTOP-PROD-01', 'status' => 'executed'],
            ['cmd' => 'pwd', 'output' => '/home/user', 'status' => 'executed'],
            ['cmd' => 'env', 'output' => 'PATH=/usr/local/bin...', 'status' => 'executed'],
            ['cmd' => 'get-process', 'output' => 'Handles NPM(K) PM(K) WS(K)...', 'status' => 'executed'],
        ];

        for ($i = 0; $i < 30; $i++) {
            $template = $commandTemplates[array_rand($commandTemplates)];
            $agentId = $agentIds[array_rand($agentIds)];
            $createdAt = now()->subDays(mt_rand(0, 7))->subHours(mt_rand(0, 23));

            $commands[] = [
                'agent_id' => $agentId,
                'user_id' => $admin->id,
                'command' => $template['cmd'],
                'output' => $template['output'],
                'status' => $template['status'],
                'sent_at' => $createdAt->copy()->addSeconds(1),
                'executed_at' => $createdAt->copy()->addSeconds(mt_rand(2, 10)),
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ];
        }

        DB::table('commands')->insert($commands);
        echo "✅ Created " . count($commands) . " demo commands\n";
    }
}
