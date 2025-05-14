<?php

namespace App\Services;

use App\Helpers\ApiResponse;
use App\Helpers\ValidationHelper;
use App\Models\Agent;
use App\Models\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CommandService
{
    public function sendCommand(Request $request)
    {
        $validated = ValidationHelper::validateRequest($request, 'commands', 'send');

        if (! $validated['success']) {
            return ApiResponse::error(
                'VALIDATION_ERROR',
                'Invalid command data.',
                $validated['errors'],
                ApiResponse::INVALID_PARAMETERS_STATUS
            );
        }

        try {
            $data = $validated['data'];

            $agent = Agent::where('uuid', $data['uuid'])->first();
            if (! $agent) {
                return ApiResponse::error('NOT_FOUND', 'Agent not found.', [], ApiResponse::NOT_FOUND_STATUS);
            }

            $command = Command::create([
                'agent_id'     => $agent->id,
                'command_text' => $data['command_text'],
                'command_type' => $data['command_type'] ?? 'shell',
                'status'       => 'pending',
                'issued_by'    => Auth::id(),
                'issued_at'    => now(),
            ]);

            return ApiResponse::success($command, 'Command sent successfully.', ApiResponse::CREATED_STATUS);
        } catch (\Throwable $e) {
            return ApiResponse::error(
                'COMMAND_FAILED',
                'Failed to send command.',
                ['exception' => $e->getMessage()],
                ApiResponse::INTERNAL_SERVER_ERROR_STATUS
            );
        }
    }

    public function getAgentCommandHistory(string $uuid)
    {
        try {
            $agent = Agent::where('uuid', $uuid)->first();
            if (! $agent) {
                return ApiResponse::error('NOT_FOUND', 'Agent not found.', [], ApiResponse::NOT_FOUND_STATUS);
            }

            $commands = Command::where('agent_id', $agent->id)
                ->orderByDesc('created_at')
                ->get();

            return ApiResponse::success($commands, 'Command history retrieved.');
        } catch (\Throwable $e) {
            return ApiResponse::error(
                'FETCH_FAILED',
                'Failed to retrieve command history.',
                ['exception' => $e->getMessage()]
            );
        }
    }

    public function getCommandStatus(int $id)
    {
        try {
            $command = Command::find($id);
            if (! $command) {
                return ApiResponse::error('NOT_FOUND', 'Command not found.', [], ApiResponse::NOT_FOUND_STATUS);
            }

            return ApiResponse::success($command, 'Command status retrieved.');
        } catch (\Throwable $e) {
            return ApiResponse::error(
                'FETCH_FAILED',
                'Failed to retrieve command.',
                ['exception' => $e->getMessage()]
            );
        }
    }

    public function submitCommandResult(Request $request)
    {
        $validated = ValidationHelper::validateRequest($request, 'commands', 'result');

        if (! $validated['success']) {
            return ApiResponse::error(
                'VALIDATION_ERROR',
                'Invalid result data.',
                $validated['errors'],
                ApiResponse::INVALID_PARAMETERS_STATUS
            );
        }

        try {
            $data = $validated['data'];

            $command = Command::find($data['id']);
            if (! $command) {
                return ApiResponse::error('NOT_FOUND', 'Command not found.', [], ApiResponse::NOT_FOUND_STATUS);
            }

            $command->update([
                'output'        => $data['output'] ?? null,
                'status'        => $data['status'] ?? 'executed',
                'error_message' => $data['error_message'] ?? null,
                'executed_at'   => now(),
            ]);

            return ApiResponse::success($command, 'Result submitted successfully.');
        } catch (\Throwable $e) {
            return ApiResponse::error(
                'SUBMIT_FAILED',
                'Failed to submit result.',
                ['exception' => $e->getMessage()],
                ApiResponse::INTERNAL_SERVER_ERROR_STATUS
            );
        }
    }
}
