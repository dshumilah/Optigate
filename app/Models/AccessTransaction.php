<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AccessTransaction extends Model
{
    use HasFactory;

    protected $table = 'access_transaction';

    protected $fillable = [
        'erp_person_id',
        'device_id',
        'event_time',
        'direction',
        'result',
        'verify_type',
        'reason',
        'raw',
    ];

    protected $casts = [
        'event_time' => 'datetime',
        'raw' => 'array',
    ];

    public function person()
    {
        return $this->belongsTo(ErpPerson::class, 'erp_person_id');
    }

    public function device()
    {
        return $this->belongsTo(AccessDevice::class, 'device_id');
    }
}
