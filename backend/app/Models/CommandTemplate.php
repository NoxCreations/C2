<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommandTemplate extends Model
{
    protected $fillable = [
        'name',
        'command',
        'description',
        'user_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
