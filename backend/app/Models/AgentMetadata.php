<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AgentMetadata extends Model
{
    public $timestamps = false;

    protected $fillable = ['agent_id', 'key', 'value', 'created_at'];
}
