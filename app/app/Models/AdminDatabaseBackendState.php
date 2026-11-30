<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminDatabaseBackendState extends Model
{
    protected $fillable = [
        'database', 'backend', 'updated_by', 'switched_at',
    ];

    protected function casts(): array
    {
        return [
            'switched_at' => 'datetime',
        ];
    }
}
