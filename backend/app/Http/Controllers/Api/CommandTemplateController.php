<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CommandTemplate;
use Illuminate\Http\Request;

class CommandTemplateController extends Controller
{
    public function index()
    {
        $templates = CommandTemplate::orderBy('name')->get(['id', 'name', 'command', 'description']);

        return response()->json([
            'success' => true,
            'templates' => $templates,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:command_templates,name',
            'command' => 'required|string|max:20000',
            'description' => 'nullable|string|max:255',
        ]);

        $template = CommandTemplate::create([
            'name' => $validated['name'],
            'command' => $validated['command'],
            'description' => $validated['description'] ?? null,
            'user_id' => auth()->id(),
        ]);

        return response()->json([
            'success' => true,
            'template' => $template,
        ], 201);
    }

    public function destroy($id)
    {
        $template = CommandTemplate::find($id);

        if (!$template) {
            return response()->json([
                'success' => false,
                'message' => 'Command template not found',
            ], 404);
        }

        $template->delete();

        return response()->json([
            'success' => true,
            'message' => 'Command template deleted',
        ]);
    }
}
