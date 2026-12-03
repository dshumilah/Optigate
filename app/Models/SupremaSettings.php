<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SupremaSettings extends Model
{
    use HasFactory;

    protected $table = 'suprema_settings';

    protected $fillable = [
        'server_url',
        'cloud_enabled',
        'login_id',
        'login_password',
        'device_group',
        'sync_users',
        'sync_fingerprints',
        'sync_face_templates',
        'sync_rfid_cards',
        'status',
    ];

    protected $casts = [
        'cloud_enabled' => 'boolean',
        'sync_users' => 'boolean',
        'sync_fingerprints' => 'boolean',
        'sync_face_templates' => 'boolean',
        'sync_rfid_cards' => 'boolean',
    ];
}
