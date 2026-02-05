<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Agent extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'hostname',
        'ip_address',
        'platform',
        'architecture',
        'metadata',
        'last_seen_at',
        'status',
    ];

    protected $casts = [
        'metadata' => 'array',
        'last_seen_at' => 'datetime',
    ];

    public function commands()
    {
        return $this->hasMany(Command::class);
    }
}
