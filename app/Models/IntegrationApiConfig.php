<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IntegrationApiConfig extends Model
{
    use HasFactory;

    protected $table = 'integration_api_configs';

    protected $fillable = [
        'name',
        'code',
        'environment',
        'status',
        'sync_trigger',
        'base_url',
        'version',
        'auth_type',
        'api_key_masked',
        'api_secret',
        'assigned_modules',
        'timeout_sec',
        'retries',
        'freshness_threshold_min',
    ];
}
