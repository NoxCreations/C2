<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Broadcast;
use App\Models\Command;
use App\Models\CommandTemplate;
use App\Services\BroadcastService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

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
     * Queue a command on every matching agent.
     *
     * Filters come from BroadcastService, so the dashboard, scripts and the
     * scheduler all target agents the same way. A template is rendered per
     * agent, and `stagger_seconds` releases commands over time.
     */
    public function broadcast(Request $request, BroadcastService $service)
    {
        $validated = $service->applyGroup($request->validate($service->rules()));

        $template = isset($validated['template_id'])
            ? CommandTemplate::find($validated['template_id'])
            : null;

        if ($template && !empty($validated['is_encrypted'])) {
            throw ValidationException::withMessages([
                'is_encrypted' => 'Templates are rendered on the server, so they cannot be sent encrypted.',
            ]);
        }

        // A dry run is always allowed: it is how an operator inspects a fan-out
        // that is larger than the configured limit before narrowing it.
        if (!empty($validated['dry_run'])) {
            return $this->targetResponse(
                $service,
                $validated,
                $service->resolve($validated),
                null,
                200,
                null,
                $template
            );
        }

        $idempotencyKey = $this->idempotencyKey($request, $validated);

        if ($idempotencyKey !== null) {
            $existing = Broadcast::where('idempotency_key', $idempotencyKey)->first();

            if ($existing) {
                return $this->replayResponse($existing);
            }
        }

        $resolution = $service->resolve($validated);
        $limit = $service->maxTargets();

        if ($resolution['count'] > $limit) {
            return response()->json([
                'success' => false,
                'message' => "Broadcast would target {$resolution['count']} agents, above the limit of {$limit}. Narrow the filters or raise C2_BROADCAST_MAX_TARGETS.",
                'count' => $resolution['count'],
                'limit' => $limit,
            ], 422);
        }

        try {
            $broadcast = $service->queue(
                $validated,
                $resolution,
                auth()->id(),
                $idempotencyKey,
                $template,
                (string) ($validated['command'] ?? '')
            );
        } catch (QueryException $exception) {
            // A concurrent retry with the same key lost the race: answer it with
            // the fan-out the other request created instead of failing.
            if ($idempotencyKey !== null) {
                $existing = Broadcast::where('idempotency_key', $idempotencyKey)->first();

                if ($existing) {
                    return $this->replayResponse($existing);
                }
            }

            throw $exception;
        }

        $commands = Command::where('broadcast_id', $broadcast->broadcast_id)->orderBy('id')->get();

        Log::info('Broadcast queued', [
            'broadcast_id' => $broadcast->broadcast_id,
            'user_id' => auth()->id(),
            'targets' => $resolution['count'],
            'skipped' => $resolution['skipped'],
            'filters' => $broadcast->filters,
            'stagger_seconds' => $broadcast->stagger_seconds,
            'template_id' => $broadcast->template_id,
        ]);

        return $this->targetResponse(
            $service,
            $validated,
            $resolution,
            $commands,
            201,
            $broadcast->broadcast_id,
            $template
        );
    }

    /**
     * Resolve the targets a broadcast would reach without creating anything.
     */
    public function preview(Request $request, BroadcastService $service)
    {
        $validated = $service->applyGroup($request->validate($service->previewRules()));

        $template = isset($validated['template_id'])
            ? CommandTemplate::find($validated['template_id'])
            : null;

        return $this->targetResponse(
            $service,
            $validated,
            $service->resolve($validated),
            null,
            200,
            null,
            $template
        );
    }

    /**
     * Aggregate the commands created by one broadcast: how many are pending,
     * sent, executed or failed, broken down by distro, plus the audit metadata
     * stored when it was sent.
     */
    public function broadcastSummary($broadcastId)
    {
        $commands = Command::with(['agent:id,uuid,hostname,distro,distro_family,package_manager,architecture,status'])
            ->where('broadcast_id', $broadcastId)
            ->orderBy('id')
            ->get();

        if ($commands->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Broadcast not found',
            ], 404);
        }

        $broadcast = Broadcast::with('user:id,username')->where('broadcast_id', $broadcastId)->first();

        $statuses = ['pending' => 0, 'sent' => 0, 'executed' => 0, 'failed' => 0];
        $distros = [];
        $expired = 0;
        $cancelled = 0;

        foreach ($commands as $command) {
            $statuses[$command->status] = ($statuses[$command->status] ?? 0) + 1;

            // Both outcomes are stored as `failed`; the output prefix is what
            // tells an operator whether the agent ran it or never got it.
            if ($command->status === 'failed' && str_starts_with((string) $command->output, 'Expired:')) {
                $expired++;
            }

            if ($command->status === 'failed' && str_starts_with((string) $command->output, 'Cancelled:')) {
                $cancelled++;
            }

            $distro = $command->agent?->distro ?: 'unknown';
            $distros[$distro] ??= [
                'distro' => $distro,
                'total' => 0,
                'pending' => 0,
                'sent' => 0,
                'executed' => 0,
                'failed' => 0,
            ];

            $distros[$distro]['total']++;
            $distros[$distro][$command->status] = ($distros[$distro][$command->status] ?? 0) + 1;
        }

        usort($distros, fn ($a, $b) => $b['total'] <=> $a['total']);

        return response()->json([
            'success' => true,
            'broadcast_id' => $broadcastId,
            'command' => $commands->first()->command,
            'created_at' => $commands->first()->created_at,
            'total' => $commands->count(),
            'pending' => $statuses['pending'],
            'sent' => $statuses['sent'],
            'executed' => $statuses['executed'],
            'failed' => $statuses['failed'],
            'expired' => $expired,
            'cancelled' => $cancelled,
            'statuses' => $statuses,
            'distros' => array_values($distros),
            'filters' => $broadcast?->filters,
            'queued_by' => $broadcast?->user?->username,
            'stagger_seconds' => $broadcast?->stagger_seconds,
            'template_id' => $broadcast?->template_id,
            'commands' => $commands->map(fn (Command $command) => [
                'id' => $command->id,
                'agent_uuid' => $command->agent?->uuid,
                'hostname' => $command->agent?->hostname,
                'distro' => $command->agent?->distro,
                'architecture' => $command->agent?->architecture,
                'status' => $command->status,
                'sent_at' => $command->sent_at,
                'available_at' => $command->available_at,
                'executed_at' => $command->executed_at,
            ])->values(),
        ]);
    }

    /**
     * Cancel the commands of one broadcast that no agent has picked up yet.
     * Anything already sent to an agent is left alone.
     */
    public function cancelBroadcast($broadcastId)
    {
        $commands = Command::where('broadcast_id', $broadcastId);

        if (!(clone $commands)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Broadcast not found',
            ], 404);
        }

        $cancelled = (clone $commands)->where('status', 'pending')->update([
            'status' => 'failed',
            'output' => 'Cancelled: broadcast cancelled by operator.',
        ]);

        Log::info('Broadcast cancelled', [
            'broadcast_id' => $broadcastId,
            'user_id' => auth()->id(),
            'cancelled' => $cancelled,
        ]);

        return response()->json([
            'success' => true,
            'broadcast_id' => $broadcastId,
            'cancelled' => $cancelled,
            'message' => $cancelled === 0
                ? 'No pending commands left to cancel'
                : 'Pending commands cancelled',
        ]);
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

    /**
     * Build the shared broadcast/preview response body.
     */
    private function targetResponse(
        BroadcastService $service,
        array $validated,
        array $resolution,
        $commands,
        int $status,
        ?string $broadcastId = null,
        ?CommandTemplate $template = null
    ) {
        $targets = $resolution['agents']->map(function (Agent $agent) use ($service, $template) {
            $target = [
                'uuid' => $agent->uuid,
                'hostname' => $agent->hostname,
                'platform' => $agent->platform,
                'distro' => $agent->distro,
                'distro_version' => $agent->distro_version,
                'distro_family' => $agent->distro_family,
                'package_manager' => $agent->package_manager,
                'architecture' => $agent->architecture,
                'kernel_version' => $agent->kernel_version,
                'init_system' => $agent->init_system,
                'container' => $agent->container,
                'status' => $agent->status,
            ];

            if ($template) {
                $target['command'] = $service->render($template->command, $agent);
            }

            return $target;
        })->values();

        $payload = [
            'success' => true,
            'broadcast_id' => $broadcastId,
            'count' => $resolution['count'],
            'skipped' => $resolution['skipped'],
            'freshness_minutes' => $resolution['freshness_minutes'],
            'targets' => $targets,
        ];

        if (!empty($validated['stagger_seconds'])) {
            $payload['stagger_seconds'] = (int) $validated['stagger_seconds'];
        }

        if ($resolution['count'] === 0) {
            // "Nothing matched" is rarely actionable on its own; show the values
            // that do exist and the closest one to what was typed.
            $payload['hints'] = $service->hints($validated);
        }

        if ($commands !== null) {
            $payload['commands'] = $commands->values();
            $payload['message'] = $commands->isEmpty()
                ? 'No agents matched the given filters'
                : 'Command queued for execution on matching agents';
        } else {
            $payload['dry_run'] = true;
            $payload['message'] = $resolution['count'] === 0
                ? 'No agents matched the given filters'
                : 'Dry run: no commands were queued';
        }

        return response()->json($payload, $status);
    }

    /**
     * Rebuild the original answer for a repeated idempotency key.
     */
    private function replayResponse(Broadcast $broadcast)
    {
        $commands = Command::with('agent')
            ->where('broadcast_id', $broadcast->broadcast_id)
            ->orderBy('id')
            ->get();

        return response()->json([
            'success' => true,
            'replayed' => true,
            'broadcast_id' => $broadcast->broadcast_id,
            'count' => $commands->count(),
            'skipped' => [
                'stale' => $broadcast->skipped_stale,
                'status' => $broadcast->skipped_status,
            ],
            'freshness_minutes' => $broadcast->freshness_minutes,
            'stagger_seconds' => $broadcast->stagger_seconds,
            'template_id' => $broadcast->template_id,
            'commands' => $commands,
            'targets' => $commands->map(fn (Command $command) => [
                'uuid' => $command->agent?->uuid,
                'hostname' => $command->agent?->hostname,
                'platform' => $command->agent?->platform,
                'distro' => $command->agent?->distro,
                'distro_family' => $command->agent?->distro_family,
                'package_manager' => $command->agent?->package_manager,
                'architecture' => $command->agent?->architecture,
                'status' => $command->agent?->status,
            ])->values(),
            'message' => 'Broadcast already queued (idempotent replay)',
        ], 200);
    }

    /**
     * The Idempotency-Key header wins over the body field.
     */
    private function idempotencyKey(Request $request, array $validated): ?string
    {
        $key = $request->header('Idempotency-Key') ?: ($validated['idempotency_key'] ?? null);
        $key = $key !== null ? trim((string) $key) : '';

        return $key === '' ? null : $key;
    }
}
