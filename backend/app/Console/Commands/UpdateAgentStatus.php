<?php

namespace App\Console\Commands;

use App\Models\Agent;
use Illuminate\Console\Command;
use Carbon\Carbon;

class UpdateAgentStatus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'agents:update-status';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update agent status based on last_seen_at timestamp';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $now = Carbon::now();

        // Active: seen in last 30 seconds
        $activeCount = Agent::where('last_seen_at', '>=', $now->copy()->subSeconds(30))
            ->where('status', '!=', 'active')
            ->update(['status' => 'active']);

        // Offline: seen between 30 seconds and 5 minutes ago
        $offlineCount = Agent::where('last_seen_at', '<', $now->copy()->subSeconds(30))
            ->where('last_seen_at', '>=', $now->copy()->subMinutes(5))
            ->where('status', '!=', 'offline')
            ->update(['status' => 'offline']);

        // Lost: not seen in last 5 minutes
        $lostCount = Agent::where('last_seen_at', '<', $now->copy()->subMinutes(5))
            ->where('status', '!=', 'lost')
            ->update(['status' => 'lost']);

        $this->info("Agent status updated:");
        $this->info("  Active: {$activeCount}");
        $this->info("  Offline: {$offlineCount}");
        $this->info("  Lost: {$lostCount}");

        return 0;
    }
}
