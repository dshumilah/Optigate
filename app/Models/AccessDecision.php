<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AccessDecision extends Model
{
    use HasFactory;

    protected $table = 'access_decision';

    protected $fillable = [
        'erp_person_id',
        'decision',
        'reason_code',
        'source',
        'details',
        'decided_at',
    ];

    protected $casts = [
        'decided_at' => 'datetime',
    ];

    public function person()
    {
        return $this->belongsTo(ErpPerson::class, 'erp_person_id');
    }
}
