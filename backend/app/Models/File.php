<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class File extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'agent_id',
        'filename',
        'file_path',
        'direction',
        'status',
        'size',
        'created_at'
    ];
}
