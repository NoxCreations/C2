<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AgentController extends Controller
{
    /**
     * Register a new agent or update existing one
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'uuid' => 'nullable|string|uuid',
            'hostname' => 'required|string|max:255',
            'ip_address' => 'nullable|ip',
            'platform' => 'required|string|max:255',
            'architecture' => 'required|string|max:50',
            'metadata' => 'nullable|array',
        ]);

        // Generate UUID if not provided
        if (!isset($validated['uuid'])) {
            $validated['uuid'] = (string) Str::uuid();
        }

        // Find or create agent
        $agent = Agent::updateOrCreate(
            ['uuid' => $validated['uuid']],
            [
                'hostname' => $validated['hostname'],
                'ip_address' => $validated['ip_address'] ?? $request->ip(),
                'platform' => $validated['platform'],
                'architecture' => $validated['architecture'],
                'metadata' => $validated['metadata'] ?? [],
                'last_seen_at' => now(),
                'status' => 'active',
            ]
        );

        // Cancel any commands that were pending from a previous session.
        // They are stale and the agent would not know their context anymore.
        $cancelled = $agent->commands()
            ->whereIn('status', ['pending', 'sent'])
            ->update([
                'status' => 'failed',
                'output' => 'Cancelled: agent re-registered (session ended).',
            ]);

        return response()->json([
            'success' => true,
            'agent' => $agent,
            'message' => 'Agent registered successfully',
            'cancelled_commands' => $cancelled,
        ], 200);
    }

    /**
     * Create a new agent manually (for dashboard)
     */
    public function create(Request $request)
    {
        $validated = $request->validate([
            'name' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ]);

        $agent = Agent::create([
            'uuid' => (string) Str::uuid(),
            'hostname' => $validated['name'] ?? 'New Agent',
            'ip_address' => null,
            'platform' => 'unknown',
            'architecture' => null,
            'metadata' => [
                'notes' => $validated['notes'] ?? null,
            ],
            'last_seen_at' => null,
            'status' => 'lost',
        ]);

        return response()->json([
            'success' => true,
            'data' => $agent,
            'message' => 'Agent created successfully. Use this UUID in your agent configuration.',
        ], 201);
    }

    /**
     * Agent heartbeat - update last_seen_at
     */
    public function heartbeat(Request $request, $uuid)
    {
        $agent = Agent::where('uuid', $uuid)->first();

        if (!$agent) {
            return response()->json([
                'success' => false,
                'message' => 'Agent not found',
            ], 404);
        }

        $agent->update([
            'last_seen_at' => now(),
            'status' => 'active',
        ]);

        // Return pending commands created in the last 15 minutes only.
        // Older ones are considered stale (e.g. leftover from a crashed session)
        // and are silently expired here so the agent never executes ghost commands.
        $agent->commands()
            ->whereIn('status', ['pending', 'sent'])
            ->where('created_at', '<', now()->subMinutes(15))
            ->update([
                'status' => 'failed',
                'output' => 'Expired: command was pending for more than 15 minutes.',
            ]);

        $pendingCommands = $agent->commands()
            ->whereIn('status', ['pending', 'sent'])
            ->orderBy('created_at', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'commands' => $pendingCommands,
        ]);
    }

    /**
     * Submit command result
     */
    public function submitResult(Request $request, $uuid, $commandId)
    {
        $agent = Agent::where('uuid', $uuid)->first();

        if (!$agent) {
            return response()->json([
                'success' => false,
                'message' => 'Agent not found',
            ], 404);
        }

        $command = $agent->commands()->find($commandId);

        if (!$command) {
            return response()->json([
                'success' => false,
                'message' => 'Command not found',
            ], 404);
        }

        $validated = $request->validate([
            'output' => 'required|string',
            'status' => 'required|in:executed,failed',
            'is_encrypted' => 'nullable|boolean',
        ]);

        $command->update([
            'output' => $validated['output'],
            'status' => $validated['status'],
            'is_encrypted' => $validated['is_encrypted'] ?? false,
            'executed_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Command result submitted',
        ]);
    }

    /**
     * Get all agents
     */
    public function index()
    {
        // Update agent statuses based on last_seen_at
        $this->updateAgentStatuses();

        $agents = Agent::orderBy('last_seen_at', 'desc')->get();

        return response()->json([
            'success' => true,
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

    /**
     * Get single agent
     */
    public function show($uuid)
    {
        $agent = Agent::where('uuid', $uuid)->first();

        if (!$agent) {
            return response()->json([
                'success' => false,
                'message' => 'Agent not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'agent' => $agent,
        ]);
    }

    /**
     * Delete agent
     */
    public function destroy($uuid)
    {
        $agent = Agent::where('uuid', $uuid)->first();

        if (!$agent) {
            return response()->json([
                'success' => false,
                'message' => 'Agent not found',
            ], 404);
        }

        $agent->delete();

        return response()->json([
            'success' => true,
            'message' => 'Agent deleted successfully',
        ]);
    }
}
