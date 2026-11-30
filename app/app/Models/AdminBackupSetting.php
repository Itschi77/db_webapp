<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminBackupSetting extends Model
{
    protected $fillable = [
        'smb_share','credentials_path','db_directory','webapp_directory',
        'db_enabled','webapp_enabled','db_time','webapp_time',
        'db_weekdays','webapp_weekdays','db_retention_days','webapp_retention_days',
        'compression','updated_by',
    ];

    protected $casts = [
        'db_enabled'=>'boolean','webapp_enabled'=>'boolean','compression'=>'boolean',
        'db_weekdays'=>'array','webapp_weekdays'=>'array',
    ];
}
