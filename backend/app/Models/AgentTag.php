<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AgentTag extends Model
{
    protected $fillable = [
        'agent_id',
        'tag',
    ];

    public function agent()
    {
        return $this->belongsTo(Agent::class);
    }
}
