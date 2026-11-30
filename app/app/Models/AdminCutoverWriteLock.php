<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminCutoverWriteLock extends Model
{
    protected $fillable = [
        'enabled', 'updated_by', 'enabled_at', 'disabled_at', 'reason',
    ];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'enabled_at' => 'datetime',
            'disabled_at' => 'datetime',
        ];
    }
}
