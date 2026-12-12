<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TargetGroup extends Model
{
    protected $fillable = [
        'name',
        'filters',
        'user_id',
    ];

    protected $casts = [
        'filters' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
