<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;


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
        'output'
    ];
}
