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
        'os',
        'ip_address',
        'mac_address',
        'architecture',
        'kernel_version',
        'agent_version',
        'country',
        'city',
        'last_seen_at',
        'first_seen_at',
        'status',
        'notes',
    ];

    public function metadata()
    {
        return $this->hasMany(AgentMetadata::class);
    }
}
