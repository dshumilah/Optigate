<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AccessDevice extends Model
{
    use HasFactory;

    protected $table = 'access_device';

    protected $fillable = [
        'name',
        'ip',
        'port',
        'serial_no',
        'stack_type',
        'site',
        'direction',
        'last_seen',
        'status',
    ];

    protected $casts = [
        'port' => 'integer',
        'last_seen' => 'datetime',
    ];

    public function transactions()
    {
        return $this->hasMany(AccessTransaction::class, 'device_id');
    }
}
