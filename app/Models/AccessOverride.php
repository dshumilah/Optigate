<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AccessOverride extends Model
{
    use HasFactory;

    protected $table = 'access_override';

    protected $fillable = [
        'erp_person_id',
        'requested_by',
        'approved_by',
        'reason',
        'valid_from',
        'valid_to',
        'status',
        'approval_notes',
    ];

    protected $casts = [
        'valid_from' => 'datetime',
        'valid_to' => 'datetime',
    ];

    public function person()
    {
        return $this->belongsTo(ErpPerson::class, 'erp_person_id');
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isValidNow(): bool
    {
        return $this->status === 'APPROVED' &&
            $this->valid_from <= now() &&
            $this->valid_to >= now();
    }
}
