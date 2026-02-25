<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Command;
use App\Models\File;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileController extends Controller
{
    /**
     * Upload a file to the server (to be downloaded by an agent)
     */
    public function upload(Request $request)
    {
        $request->validate([
            'agent_uuid' => 'required|uuid|exists:agents,uuid',
            'file' => 'required|file|max:10240', // 10MB limit
        ]);

        $agent = Agent::where('uuid', $request->agent_uuid)->first();
        $uploadedFile = $request->file('file');

        $uuid = Str::uuid();
        $fileName = $uuid . '_' . $uploadedFile->getClientOriginalName();
        $path = $uploadedFile->storeAs('c2/files', $fileName);

        $file = File::create([
            'uuid' => $uuid,
            'agent_id' => $agent->id,
            'name' => $fileName,
            'original_name' => $uploadedFile->getClientOriginalName(),
            'path' => $path,
            'size' => $uploadedFile->getSize(),
            'type' => 'upload',
            'status' => 'pending',
        ]);

        // Create a command for the agent to download this file
        Command::create([
            'agent_id' => $agent->id,
            'user_id' => auth()->id(),
            'command' => "DOWNLOAD_FILE " . $file->uuid . " " . $file->original_name,
            'status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'file' => $file,
            'message' => 'File uploaded and download command queued for agent',
        ]);
    }

    /**
     * Download a file from the server
     */
    public function download($uuid)
    {
        $file = File::where('uuid', $uuid)->firstOrFail();

        if (!Storage::exists($file->path)) {
            return response()->json([
                'success' => false,
                'message' => 'File not found on disk',
            ], 404);
        }

        return Storage::download($file->path, $file->original_name);
    }

    /**
     * Agent submmits a file (Upload from Agent to Server)
     */
    public function agentUpload(Request $request, $uuid)
    {
        $agent = Agent::where('uuid', $uuid)->firstOrFail();

        $request->validate([
            'file' => 'required|file',
            'command_id' => 'required|exists:commands,id',
        ]);

        $uploadedFile = $request->file('file');
        $fileUuid = Str::uuid();
        $fileName = $fileUuid . '_' . $uploadedFile->getClientOriginalName();
        $path = $uploadedFile->storeAs('c2/files', $fileName);

        $file = File::create([
            'uuid' => $fileUuid,
            'agent_id' => $agent->id,
            'name' => $fileName,
            'original_name' => $uploadedFile->getClientOriginalName(),
            'path' => $path,
            'size' => $uploadedFile->getSize(),
            'type' => 'download', // From server perspective, it was a download from agent
            'status' => 'completed',
        ]);

        // Update the command that initiated this
        $command = Command::find($request->command_id);
        if ($command) {
            $command->update([
                'output' => "File uploaded successfully: " . $file->original_name . " (" . $file->uuid . ")",
                'status' => 'executed',
                'is_encrypted' => false, // Server output is plain text
                'executed_at' => now(),
            ]);
        }

        return response()->json([
            'success' => true,
            'file_uuid' => $file->uuid,
        ]);
    }
}
