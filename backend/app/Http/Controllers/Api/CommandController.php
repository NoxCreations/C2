<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Command;
use Illuminate\Http\Request;

class CommandController extends Controller
{
    /**
     * Execute command on agent
     */
    public function execute(Request $request)
    {
        $validated = $request->validate([
            'agent_uuid' => 'required|string|uuid',
            'command' => 'required|string',
            'is_encrypted' => 'nullable|boolean',
        ]);

        $agent = Agent::where('uuid', $validated['agent_uuid'])->first();

        if (!$agent) {
            return response()->json([
                'success' => false,
                'message' => 'Agent not found',
            ], 404);
        }

        $command = Command::create([
            'agent_id' => $agent->id,
            'user_id' => auth()->id() ?? null, // Allow null for testing
            'command' => $validated['command'],
            'is_encrypted' => $validated['is_encrypted'] ?? false,
            'status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'command' => $command,
            'command_id' => $command->id,
            'message' => 'Command queued for execution',
        ], 201);
    }

    /**
     * Get command details (for polling)
     */
    public function show($id)
    {
        $command = Command::with(['agent:id,uuid,hostname', 'user:id,username,email'])->find($id);

        if (!$command) {
            return response()->json([
                'success' => false,
                'message' => 'Command not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'command' => $command,
        ]);
    }

    /**
     * Get command status
     */
    public function status($id)
    {
        $command = Command::find($id);

        if (!$command) {
            return response()->json([
                'success' => false,
                'message' => 'Command not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'command' => $command,
        ]);
    }

    /**
     * Get all commands for an agent
     */
    public function agentCommands($uuid)
    {
        $agent = Agent::where('uuid', $uuid)->first();

        if (!$agent) {
            return response()->json([
                'success' => false,
                'message' => 'Agent not found',
            ], 404);
        }

        $commands = $agent->commands()
            ->with('user:id,username,email')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'commands' => $commands,
        ]);
    }

    /**
     * Get recent commands
     */
    public function recent()
    {
        $commands = Command::with(['agent:id,uuid,hostname', 'user:id,username,email'])
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get();

        return response()->json([
            'success' => true,
            'commands' => $commands,
        ]);
    }
}
