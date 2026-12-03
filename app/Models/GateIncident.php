<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GateIncident extends Model
{
    use HasFactory;

    protected $table = 'gate_incidents';

    protected $fillable = [
        'title',
        'incident_type',
        'severity',
        'gate_device_id',
        'gate_name',
        'reg_no',
        'reported_by',
        'description',
        'status',
        'resolved_at',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
    ];

    public function device()
    {
        return $this->belongsTo(AccessDevice::class, 'gate_device_id');
    }
}
