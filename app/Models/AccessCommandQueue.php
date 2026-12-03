<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AccessCommandQueue extends Model
{
    use HasFactory;

    protected $table = 'access_command_queue';

    protected $fillable = [
        'device_id',
        'command',
        'payload',
        'status',
        'attempts',
        'last_attempt_at',
        'response_log',
    ];

    protected $casts = [
        'payload' => 'array',
        'attempts' => 'integer',
        'last_attempt_at' => 'datetime',
    ];

    public function device()
    {
        return $this->belongsTo(AccessDevice::class, 'device_id');
    }
}
