<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TargetGroup;
use App\Services\BroadcastService;
use Illuminate\Http\Request;

class TargetGroupController extends Controller
{
    public function index()
    {
        $groups = TargetGroup::orderBy('name')->get(['id', 'name', 'filters']);

        return response()->json([
            'success' => true,
            'groups' => $groups,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:target_groups,name',
            'filters' => 'required|array',
            'filters.*' => 'nullable',
        ]);

        $filters = array_intersect_key(
            $validated['filters'],
            array_flip(BroadcastService::FILTER_KEYS)
        );

        $group = TargetGroup::create([
            'name' => $validated['name'],
            'filters' => $filters,
            'user_id' => auth()->id(),
        ]);

        return response()->json([
            'success' => true,
            'group' => $group,
        ], 201);
    }

    public function destroy($id)
    {
        $group = TargetGroup::find($id);

        if (!$group) {
            return response()->json([
                'success' => false,
                'message' => 'Target group not found',
            ], 404);
        }

        $group->delete();

        return response()->json([
            'success' => true,
            'message' => 'Target group deleted',
        ]);
    }
}
