<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use App\Models\Command;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    /**
     * Display the main dashboard
     */
    public function index()
    {
        $stats = [
            'agents' => Agent::where('status', 'active')->count(),
            'pending' => Command::where('status', 'pending')->count(),
            'uptime' => '99.9%',
        ];

        return Inertia::render('Dashboard/Home', [
            'stats' => $stats,
        ]);
    }

    /**
     * Display the agents page
     */
    public function agents()
    {
        // Update agent statuses based on last_seen_at
        $this->updateAgentStatuses();

        $agents = Agent::orderBy('last_seen_at', 'desc')->get()->map(function ($agent) {
            return [
                'id' => $agent->id,
                'uuid' => $agent->uuid,
                'hostname' => $agent->hostname,
                'ip' => $agent->ip_address,
                'platform' => $agent->platform,
                'last_seen' => $agent->last_seen_at?->diffForHumans() ?? 'Never',
                'last_seen_at' => $agent->last_seen_at,
                'status' => $agent->status,
                'metadata' => $agent->metadata,
            ];
        });

        return Inertia::render('Dashboard/Agents', [
            'agents' => $agents,
        ]);
    }

    /**
     * Display the unified dashboard (commercial version)
     */
    public function unified()
    {
        // Update agent statuses
        $this->updateAgentStatuses();

        $agents = Agent::orderBy('last_seen_at', 'desc')->get()->map(function ($agent) {
            return [
                'id' => $agent->id,
                'uuid' => $agent->uuid,
                'hostname' => $agent->hostname,
                'ip' => $agent->ip_address,
                'platform' => $agent->platform,
                'last_seen' => $agent->last_seen_at?->diffForHumans() ?? 'Never',
                'last_seen_at' => $agent->last_seen_at,
                'status' => $agent->status,
                'metadata' => $agent->metadata,
            ];
        });

        return Inertia::render('Dashboard/Unified', [
            'agents' => $agents,
        ]);
    }

    /**
     * Update agent statuses based on last_seen_at
     */
    private function updateAgentStatuses()
    {
        $now = now();

        // Active: seen in last 30 seconds
        Agent::where('last_seen_at', '>=', $now->copy()->subSeconds(30))
            ->update(['status' => 'active']);

        // Offline: seen between 30 seconds and 5 minutes ago
        Agent::where('last_seen_at', '<', $now->copy()->subSeconds(30))
            ->where('last_seen_at', '>=', $now->copy()->subMinutes(5))
            ->update(['status' => 'offline']);

        // Lost: not seen in last 5 minutes
        Agent::where('last_seen_at', '<', $now->copy()->subMinutes(5))
            ->update(['status' => 'lost']);
    }
}
