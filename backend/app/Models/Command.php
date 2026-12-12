<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Command extends Model
{
    use HasFactory;

    protected $fillable = [
        'agent_id',
        'user_id',
        'broadcast_id',
        'command',
        'output',
        'status',
        'is_encrypted',
        'sent_at',
        'available_at',
        'executed_at',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
        'available_at' => 'datetime',
        'executed_at' => 'datetime',
    ];

    public function agent()
    {
        return $this->belongsTo(Agent::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }
}
