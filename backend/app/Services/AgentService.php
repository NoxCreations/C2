<?php

namespace App\Services;

use App\Helpers\ApiResponse;
use App\Helpers\ValidationHelper;
use App\Models\Agent;
use App\Models\Command;
use Illuminate\Http\Request;

class AgentService
{
    public function registerAgent(Request $request)
    {
        $validated = ValidationHelper::validateRequest($request, 'agents', 'register');

        if (! $validated['success']) {
            return ApiResponse::error('VALIDATION_ERROR', 'Invalid agent data.', $validated['errors'], ApiResponse::INVALID_PARAMETERS_STATUS);
        }

        try {
            $data = $validated['data'];

            $metadata = [
                'mac_address' => $data['mac_address'] ?? null,
                'kernel_version' => $data['kernel_version'] ?? null,
                'agent_version' => $data['agent_version'] ?? null,
                'country' => $data['country'] ?? null,
                'city' => $data['city'] ?? null,
                'notes' => $data['notes'] ?? null,
                'os' => $data['os'] ?? null,
            ];

            $agentData = [
                'uuid' => $data['uuid'],
                'hostname' => $data['hostname'],
                'ip_address' => $data['ip_address'],
                'platform' => $data['os'] ?? 'unknown',
                'architecture' => $data['architecture'],
                'metadata' => $metadata,
                'last_seen_at' => now(),
                'status' => 'active',
            ];

            $agent = Agent::create($agentData);

            return ApiResponse::success($agent, 'Agent registered successfully.', ApiResponse::CREATED_STATUS);
        } catch (\Throwable $e) {
            return ApiResponse::error('CREATE_FAILED', 'Error registering agent.', ['exception' => $e->getMessage()], ApiResponse::INTERNAL_SERVER_ERROR_STATUS);
        }
    }

    public function createAgent(Request $request)
    {
        $validated = ValidationHelper::validateRequest($request, 'agents', 'create');

        if (!$validated['success']) {
            return ApiResponse::error('VALIDATION_ERROR', 'Invalid agent data.', $validated['errors'], ApiResponse::INVALID_PARAMETERS_STATUS);
        }

        try {
            $data = $validated['data'];

            $agentData = [
                'uuid' => \Illuminate\Support\Str::uuid()->toString(),
                'hostname' => $data['name'] ?? 'New Agent',
                'ip_address' => null,
                'platform' => 'unknown',
                'architecture' => null,
                'metadata' => [
                    'notes' => $data['notes'] ?? null,
                ],
                'last_seen_at' => null,
                'status' => 'lost',
            ];

            $agent = Agent::create($agentData);

            return ApiResponse::success($agent, 'Agent created successfully. Use this UUID in your agent configuration.', ApiResponse::CREATED_STATUS);
        } catch (\Throwable $e) {
            return ApiResponse::error('CREATE_FAILED', 'Error creating agent.', ['exception' => $e->getMessage()], ApiResponse::INTERNAL_SERVER_ERROR_STATUS);
        }
    }

    public function checkin(Request $request)
    {
        $validated = ValidationHelper::validateRequest($request, 'agents', 'checkin');

        if (! $validated['success']) {
            return ApiResponse::error('VALIDATION_ERROR', 'Invalid check-in data.', $validated['errors'], ApiResponse::INVALID_PARAMETERS_STATUS);
        }

        try {
            $agent = Agent::where('uuid', $validated['data']['uuid'])->first();

            if (! $agent) {
                return ApiResponse::error('NOT_FOUND', 'Agent not found.', [], ApiResponse::NOT_FOUND_STATUS);
            }

            $agent->last_seen_at = now();
            $agent->status = 'active';
            $agent->save();

            $commands = Command::where('agent_id', $agent->id)
                ->where('status', 'pending')
                ->get();

            return ApiResponse::success(['commands' => $commands], 'Check-in successful.', ApiResponse::OK_STATUS);
        } catch (\Throwable $e) {
            return ApiResponse::error('CHECKIN_FAILED', 'Error during check-in.', ['exception' => $e->getMessage()], ApiResponse::INTERNAL_SERVER_ERROR_STATUS);
        }
    }

    public function getAllAgents(Request $request)
    {
        try {
            $query = Agent::query();
            $this->applyRelations($query, $request);
            $agents = $query->get();

            return ApiResponse::success($agents, 'Agents retrieved successfully.', ApiResponse::OK_STATUS);
        } catch (\Throwable $e) {
            return ApiResponse::error('FETCH_FAILED', 'Error retrieving agents.', ['exception' => $e->getMessage()], ApiResponse::INTERNAL_SERVER_ERROR_STATUS);
        }
    }

    public function getAgentByUuid($uuid, Request $request)
    {
        try {
            $query = Agent::where('uuid', $uuid);
            $this->applyRelations($query, $request);

            $agent = $query->first();

            if (! $agent) {
                return ApiResponse::error('NOT_FOUND', 'Agent not found.', [], ApiResponse::NOT_FOUND_STATUS);
            }

            return ApiResponse::success($agent, 'Agent retrieved successfully.', ApiResponse::OK_STATUS);
        } catch (\Throwable $e) {
            return ApiResponse::error('FETCH_FAILED', 'Error retrieving agent.', ['exception' => $e->getMessage()], ApiResponse::INTERNAL_SERVER_ERROR_STATUS);
        }
    }

    public function updateAgent(Request $request, $uuid)
    {
        $validated = ValidationHelper::validateRequest($request, 'agents', 'update', ['uuid' => $uuid]);

        if (! $validated['success']) {
            return ApiResponse::error('VALIDATION_ERROR', 'Invalid parameters.', $validated['errors'], ApiResponse::INVALID_PARAMETERS_STATUS);
        }

        try {
            $agent = Agent::where('uuid', $uuid)->first();

            if (! $agent) {
                return ApiResponse::error('NOT_FOUND', 'Agent not found.', [], ApiResponse::NOT_FOUND_STATUS);
            }

            $agent->update($validated['data']);

            return ApiResponse::success($agent, 'Agent updated successfully.', ApiResponse::OK_STATUS);
        } catch (\Throwable $e) {
            return ApiResponse::error('UPDATE_FAILED', 'Error updating agent.', ['exception' => $e->getMessage()], ApiResponse::INTERNAL_SERVER_ERROR_STATUS);
        }
    }

    public function deleteAgent($uuid)
    {
        try {
            $agent = Agent::where('uuid', $uuid)->first();

            if (! $agent) {
                return ApiResponse::error('NOT_FOUND', 'Agent not found.', [], ApiResponse::NOT_FOUND_STATUS);
            }

            $agent->delete();

            return ApiResponse::success([], 'Agent deleted successfully.', ApiResponse::NO_CONTENT_STATUS);
        } catch (\Throwable $e) {
            return ApiResponse::error('DELETE_FAILED', 'Error deleting agent.', ['exception' => $e->getMessage()], ApiResponse::INTERNAL_SERVER_ERROR_STATUS);
        }
    }

    public function getAgentMetadata($uuid)
    {
        try {
            $agent = Agent::where('uuid', $uuid)->first();

            if (! $agent) {
                return ApiResponse::error('NOT_FOUND', 'Agent not found.', [], ApiResponse::NOT_FOUND_STATUS);
            }

            return ApiResponse::success($agent->metadata ?? [], 'Metadata retrieved successfully.');
        } catch (\Throwable $e) {
            return ApiResponse::error('METADATA_ERROR', 'Error retrieving metadata.', ['exception' => $e->getMessage()]);
        }
    }

    public function setAgentMetadata(Request $request, $uuid)
    {
        $data = $request->all();

        if (! is_array($data) || empty($data)) {
            return ApiResponse::error('VALIDATION_ERROR', 'Invalid metadata payload.', [], ApiResponse::INVALID_PARAMETERS_STATUS);
        }

        try {
            $agent = Agent::where('uuid', $uuid)->first();

            if (! $agent) {
                return ApiResponse::error('NOT_FOUND', 'Agent not found.', [], ApiResponse::NOT_FOUND_STATUS);
            }

            $currentMetadata = $agent->metadata ?? [];
            $newMetadata = array_merge($currentMetadata, $data);

            $agent->metadata = $newMetadata;
            $agent->save();

            return ApiResponse::success($agent->metadata, 'Metadata updated successfully.');
        } catch (\Throwable $e) {
            return ApiResponse::error('METADATA_ERROR', 'Error setting metadata.', ['exception' => $e->getMessage()]);
        }
    }

    public function getLastSeen($uuid)
    {
        try {
            $agent = Agent::where('uuid', $uuid)->first();

            if (! $agent) {
                return ApiResponse::error('NOT_FOUND', 'Agent not found.', [], ApiResponse::NOT_FOUND_STATUS);
            }

            return ApiResponse::success(
                ['uuid' => $agent->uuid, 'last_seen_at' => $agent->last_seen_at],
                'Last heartbeat retrieved successfully.',
                ApiResponse::OK_STATUS
            );
        } catch (\Throwable $e) {
            return ApiResponse::error(
                'FETCH_FAILED',
                'Error retrieving heartbeat.',
                ['exception' => $e->getMessage()],
                ApiResponse::INTERNAL_SERVER_ERROR_STATUS
            );
        }
    }

    private function applyRelations($query, Request $request)
    {
        // Example: if ($request->get('with_logs')) $query->with('logs');
    }
}
