<?php

namespace App\Console\Commands;

use App\Models\CommandTemplate;
use App\Models\ScheduledBroadcast;
use App\Services\BroadcastService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class RunScheduledBroadcasts extends Command
{
    protected $signature = 'broadcasts:run';

    protected $description = 'Queue scheduled broadcasts that are due';

    public function handle(BroadcastService $service): int
    {
        $due = ScheduledBroadcast::where('enabled', true)
            ->whereNotNull('next_run_at')
            ->where('next_run_at', '<=', now())
            ->orderBy('next_run_at')
            ->get();

        $queued = 0;

        foreach ($due as $schedule) {
            $template = $schedule->template_id
                ? CommandTemplate::find($schedule->template_id)
                : null;

            if (!$schedule->command && !$template) {
                $this->warn("Disabling {$schedule->name}: it has no command or template.");
                $schedule->forceFill(['enabled' => false, 'next_run_at' => null])->save();

                continue;
            }

            $filters = $schedule->filters ?? [];
            $filters['stagger_seconds'] = $schedule->stagger_seconds;
            $filters['is_encrypted'] = $schedule->is_encrypted;

            $resolution = $service->resolve($filters);

            if ($resolution['count'] > $service->maxTargets()) {
                $this->warn(
                    "Skipping {$schedule->name}: {$resolution['count']} targets exceed the broadcast limit."
                );
            } else {
                $broadcast = $service->queue(
                    $filters,
                    $resolution,
                    $schedule->user_id,
                    null,
                    $template,
                    (string) $schedule->command
                );

                $schedule->last_broadcast_id = $broadcast->broadcast_id;
                $queued++;

                Log::info('Scheduled broadcast queued', [
                    'scheduled_broadcast' => $schedule->name,
                    'broadcast_id' => $broadcast->broadcast_id,
                    'targets' => $resolution['count'],
                    'skipped' => $resolution['skipped'],
                ]);
            }

            $schedule->forceFill([
                'last_run_at' => now(),
                // Fall back to a daily retry if the expression became invalid.
                'next_run_at' => ScheduledBroadcast::nextRunFor($schedule->cron) ?? now()->addDay(),
            ])->save();
        }

        $this->info("Queued {$queued} scheduled broadcast(s).");

        return self::SUCCESS;
    }
}
