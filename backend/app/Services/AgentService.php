<?php

namespace App\Services;

use App\Helpers\ApiResponse;
use App\Helpers\ValidationHelper;
use App\Models\Agent;
use App\Models\AgentMetadata;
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
            $agent = Agent::create($validated['data']);

            return ApiResponse::success($agent, 'Agent registered successfully.', ApiResponse::CREATED_STATUS);
        } catch (\Throwable $e) {
            return ApiResponse::error('CREATE_FAILED', 'Error registering agent.', ['exception' => $e->getMessage()], ApiResponse::INTERNAL_SERVER_ERROR_STATUS);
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

            $metadata = $agent->metadata->pluck('value', 'key');

            return ApiResponse::success($metadata, 'Metadata retrieved successfully.');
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

            foreach ($data as $key => $value) {
                AgentMetadata::updateOrCreate(
                    ['agent_id' => $agent->id, 'key' => $key],
                    ['value' => $value, 'created_at' => now()]
                );
            }

            $updatedMetadata = AgentMetadata::where('agent_id', $agent->id)->pluck('value', 'key');

            return ApiResponse::success($updatedMetadata, 'Metadata updated successfully.');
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
