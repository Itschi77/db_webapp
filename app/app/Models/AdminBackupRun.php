<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminBackupRun extends Model
{
    protected $fillable = [
        'type','status','progress','phase','actor','message','bytes_written',
        'expected_bytes','started_at','finished_at',
    ];

    protected $casts = ['started_at'=>'datetime','finished_at'=>'datetime'];
}
