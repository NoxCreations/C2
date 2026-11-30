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
            'distro' => 'nullable|string|max:100',
            'distro_version' => 'nullable|string|max:50',
            'distro_family' => 'nullable|string|max:100',
            'package_manager' => 'nullable|string|max:50',
            'kernel_version' => 'nullable|string|max:100',
            'init_system' => 'nullable|string|max:30',
            'container' => 'nullable|string|max:30',
            'architecture' => 'required|string|max:50',
            'metadata' => 'nullable|array',
        ]);

        // Generate UUID if not provided
        if (!isset($validated['uuid'])) {
            $validated['uuid'] = (string) Str::uuid();
        }

        $attributes = [
            'hostname' => $validated['hostname'],
            'ip_address' => $validated['ip_address'] ?? $request->ip(),
            'platform' => $validated['platform'],
            'architecture' => Agent::canonicalArchitecture($validated['architecture']),
            'metadata' => $validated['metadata'] ?? [],
            'last_seen_at' => now(),
            'status' => 'active',
        ];

        // Older agents do not report these; keep whatever was stored before.
        if (!empty($validated['distro'])) {
            $attributes['distro'] = strtolower(trim($validated['distro']));
        }

        if (!empty($validated['distro_family'])) {
            // ID_LIKE is a space separated list; collapse the separators too.
            $attributes['distro_family'] = strtolower(
                preg_replace('/\s+/', ' ', trim($validated['distro_family']))
            );
        }

        if (!empty($validated['package_manager'])) {
            $attributes['package_manager'] = strtolower(trim($validated['package_manager']));
        }

        if (!empty($validated['distro_version'])) {
            $attributes['distro_version'] = strtolower(trim($validated['distro_version']));
        }

        if (!empty($validated['kernel_version'])) {
            $attributes['kernel_version'] = strtolower(trim($validated['kernel_version']));
        }

        if (!empty($validated['init_system'])) {
            $attributes['init_system'] = strtolower(trim($validated['init_system']));
        }

        if (!empty($validated['container'])) {
            $attributes['container'] = strtolower(trim($validated['container']));
        }

        // Find or create agent
        $agent = Agent::updateOrCreate(
            ['uuid' => $validated['uuid']],
            $attributes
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
            'distro' => null,
            'distro_version' => null,
            'distro_family' => null,
            'package_manager' => null,
            'kernel_version' => null,
            'init_system' => null,
            'container' => null,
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
        $expiryCutoff = now()->subMinutes(15);

        $agent->commands()
            ->whereIn('status', ['pending', 'sent'])
            ->where(function ($query) use ($expiryCutoff) {
                // The 15 minute window starts when a command becomes available,
                // so a staggered release is not expired before its turn.
                $query->where(function ($inner) use ($expiryCutoff) {
                    $inner->whereNull('available_at')->where('created_at', '<', $expiryCutoff);
                })->orWhere(function ($inner) use ($expiryCutoff) {
                    $inner->whereNotNull('available_at')->where('available_at', '<', $expiryCutoff);
                });
            })
            ->update([
                'status' => 'failed',
                'output' => 'Expired: command was pending for more than 15 minutes.',
            ]);

        $pendingCommands = $agent->commands()
            ->whereIn('status', ['pending', 'sent'])
            ->where(function ($query) {
                // Staggered broadcasts hold commands back until available_at.
                $query->whereNull('available_at')->orWhere('available_at', '<=', now());
            })
            ->orderBy('created_at', 'asc')
            ->get();

        // Handing a command out makes delivery observable: `pending` means no
        // agent has picked it up, `sent` means this agent has it and the
        // outcome arrives later as `executed` or `failed`.
        if ($pendingCommands->isNotEmpty()) {
            $sentAt = now();

            $agent->commands()
                ->whereIn('id', $pendingCommands->pluck('id'))
                ->update(['status' => 'sent', 'sent_at' => $sentAt]);

            $pendingCommands->each(function ($command) use ($sentAt) {
                $command->status = 'sent';
                $command->sent_at = $sentAt;
            });
        }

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

        $agents = Agent::with('tags')->orderBy('last_seen_at', 'desc')->get()->map(function (Agent $agent) {
            $data = $agent->toArray();
            $data['tags'] = $agent->tags->pluck('tag')->values()->all();

            return $data;
        });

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

        $agent->load('tags');

        return response()->json([
            'success' => true,
            'agent' => $agent,
        ]);
    }

    /**
     * Replace an agent's operator tags (used for tag-based targeting).
     */
    public function syncTags(Request $request, $uuid)
    {
        $agent = Agent::where('uuid', $uuid)->first();

        if (!$agent) {
            return response()->json([
                'success' => false,
                'message' => 'Agent not found',
            ], 404);
        }

        $validated = $request->validate([
            'tags' => 'present|array',
            'tags.*' => 'nullable|string|max:50',
        ]);

        $tags = collect($validated['tags'])
            ->map(fn ($tag) => strtolower(trim((string) $tag)))
            ->filter()
            ->unique()
            ->values();

        $agent->tags()->delete();
        $agent->tags()->createMany($tags->map(fn ($tag) => ['tag' => $tag])->all());

        return response()->json([
            'success' => true,
            'uuid' => $agent->uuid,
            'tags' => $agent->tags()->orderBy('tag')->pluck('tag')->all(),
            'message' => 'Tags updated',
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
