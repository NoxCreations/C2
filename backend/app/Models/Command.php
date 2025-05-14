<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Command extends Model
{
    use HasFactory;

    protected $fillable = [
        'agent_id',
        'command_text',
        'command_type',
        'status',
        'issued_by',
        'issued_at',
        'executed_at',
        'error_message',
        'output',
    ];

    protected $casts = [
        'issued_at' => 'datetime',
        'executed_at' => 'datetime',
    ];

    public function agent()
    {
        return $this->belongsTo(Agent::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeExecuted($query)
    {
        return $query->where('status', 'executed');
    }

    public function scopeError($query)
    {
        return $query->where('status', 'error');
    }

    public function scopeTimeout($query)
    {
        return $query->where('status', 'timeout');
    }
}
