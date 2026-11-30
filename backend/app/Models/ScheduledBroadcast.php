<?php

namespace App\Models;

use Carbon\Carbon;
use Cron\CronExpression;
use Illuminate\Database\Eloquent\Model;

class ScheduledBroadcast extends Model
{
    protected $fillable = [
        'name',
        'command',
        'template_id',
        'filters',
        'cron',
        'stagger_seconds',
        'is_encrypted',
        'enabled',
        'next_run_at',
        'last_run_at',
        'last_broadcast_id',
        'user_id',
    ];

    protected $casts = [
        'filters' => 'array',
        'enabled' => 'boolean',
        'is_encrypted' => 'boolean',
        'next_run_at' => 'datetime',
        'last_run_at' => 'datetime',
    ];

    /**
     * Next run date for a cron expression, or null when it is not valid.
     */
    public static function nextRunFor(string $cron, ?Carbon $from = null): ?Carbon
    {
        try {
            $expression = new CronExpression($cron);
            $next = $expression->getNextRunDate($from?->toDateTimeString() ?? 'now');
        } catch (\Throwable $e) {
            return null;
        }

        return Carbon::instance($next);
    }

    public function template()
    {
        return $this->belongsTo(CommandTemplate::class, 'template_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
