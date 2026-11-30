<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ScheduledBroadcast;
use App\Services\BroadcastService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ScheduledBroadcastController extends Controller
{
    public function index()
    {
        $schedules = ScheduledBroadcast::with('template:id,name')
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'scheduled_broadcasts' => $schedules,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:scheduled_broadcasts,name',
            'command' => 'nullable|string|required_without:template_id',
            'template_id' => 'nullable|integer|exists:command_templates,id',
            'filters' => 'nullable|array',
            'cron' => ['required', 'string', 'max:100', $this->cronRule()],
            'stagger_seconds' => 'nullable|integer|min:0|max:3600',
            'is_encrypted' => 'nullable|boolean',
            'enabled' => 'nullable|boolean',
        ]);

        $this->rejectEncryptedTemplate($validated);

        $schedule = ScheduledBroadcast::create([
            'name' => $validated['name'],
            'command' => $validated['command'] ?? null,
            'template_id' => $validated['template_id'] ?? null,
            'filters' => $this->filterPayload($validated['filters'] ?? []),
            'cron' => $validated['cron'],
            'stagger_seconds' => $validated['stagger_seconds'] ?? 0,
            'is_encrypted' => $validated['is_encrypted'] ?? false,
            'enabled' => $validated['enabled'] ?? true,
            'next_run_at' => ScheduledBroadcast::nextRunFor($validated['cron']),
            'user_id' => auth()->id(),
        ]);

        return response()->json([
            'success' => true,
            'scheduled_broadcast' => $schedule,
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $schedule = ScheduledBroadcast::find($id);

        if (!$schedule) {
            return response()->json([
                'success' => false,
                'message' => 'Scheduled broadcast not found',
            ], 404);
        }

        $validated = $request->validate([
            'cron' => ['nullable', 'string', 'max:100', $this->cronRule()],
            'stagger_seconds' => 'nullable|integer|min:0|max:3600',
            'enabled' => 'nullable|boolean',
        ]);

        if (!empty($validated['cron'])) {
            $schedule->cron = $validated['cron'];
            $schedule->next_run_at = ScheduledBroadcast::nextRunFor($validated['cron']);
        }

        if (array_key_exists('stagger_seconds', $validated)) {
            $schedule->stagger_seconds = $validated['stagger_seconds'] ?? 0;
        }

        if (array_key_exists('enabled', $validated)) {
            $schedule->enabled = (bool) $validated['enabled'];
        }

        $schedule->save();

        return response()->json([
            'success' => true,
            'scheduled_broadcast' => $schedule,
        ]);
    }

    public function destroy($id)
    {
        $schedule = ScheduledBroadcast::find($id);

        if (!$schedule) {
            return response()->json([
                'success' => false,
                'message' => 'Scheduled broadcast not found',
            ], 404);
        }

        $schedule->delete();

        return response()->json([
            'success' => true,
            'message' => 'Scheduled broadcast deleted',
        ]);
    }

    /**
     * Keep only known targeting filters in a stored payload.
     */
    private function filterPayload(array $filters): array
    {
        return array_intersect_key($filters, array_flip(BroadcastService::FILTER_KEYS));
    }

    private function rejectEncryptedTemplate(array $validated): void
    {
        if (!empty($validated['template_id']) && !empty($validated['is_encrypted'])) {
            throw ValidationException::withMessages([
                'is_encrypted' => 'Templates are rendered on the server, so they cannot be sent encrypted.',
            ]);
        }
    }

    private function cronRule(): Closure
    {
        return function ($attribute, $value, $fail) {
            if (ScheduledBroadcast::nextRunFor((string) $value) === null) {
                $fail('The cron expression is not valid.');
            }
        };
    }
}
