<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ErpSyncSchedule extends Model
{
    use HasFactory;

    protected $table = 'erp_sync_schedules';

    protected $fillable = [
        'cron_expression',
        'frequency_preset',
        'auto_sync_enabled',
        'sync_students',
        'sync_staff',
        'default_page_size',
        'last_sync_at',
        'last_sync_status',
        'last_sync_summary',
    ];

    protected $casts = [
        'auto_sync_enabled' => 'boolean',
        'sync_students' => 'boolean',
        'sync_staff' => 'boolean',
        'default_page_size' => 'integer',
        'last_sync_at' => 'datetime',
    ];
}
