<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class File extends Model
{
    protected $fillable = [
        'uuid',
        'agent_id',
        'name',
        'original_name',
        'path',
        'size',
        'type',
        'status',
        'error',
    ];

    public function agent()
    {
        return $this->belongsTo(Agent::class);
    }
}
