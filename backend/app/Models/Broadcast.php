<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Broadcast extends Model
{
    protected $fillable = [
        'broadcast_id',
        'user_id',
        'command',
        'filters',
        'target_count',
        'skipped_stale',
        'skipped_status',
        'freshness_minutes',
        'stagger_seconds',
        'template_id',
        'idempotency_key',
    ];

    protected $casts = [
        'filters' => 'array',
    ];

    /**
     * The per-agent command rows queued by this broadcast.
     */
    public function commands()
    {
        return $this->hasMany(Command::class, 'broadcast_id', 'broadcast_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
