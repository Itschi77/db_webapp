<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminDatabaseRefreshRun extends Model
{
    protected $fillable = [
        'scope', 'status', 'actor', 'started_at', 'finished_at', 'message', 'output',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }
}
