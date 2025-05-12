<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Log extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'agent_id', 'user_id', 'event_type', 'message', 'created_at'
    ];
}
