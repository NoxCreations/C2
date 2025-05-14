<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class Log extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'agent_id', 'user_id', 'event_type', 'message', 'created_at'
    ];
}
