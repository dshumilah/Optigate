<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ErpPerson extends Model
{
    use HasFactory;

    protected $table = 'erp_persons';

    protected $fillable = [
        'reg_no',
        'usercode',
        'first_name',
        'last_name',
        'gender',
        'email',
        'phone',
        'national_id',
        'category',
        'group_id',
        'department',
        'job_title',
        'job_category',
        'employment_category',
        'course',
        'programme_name',
        'study_level',
        'academic_year',
        'semester',
        'campus',
        'enrolment_status',
        'is_reported',
        'student_type',
        'residence_type',
        'class_code',
        'fee_balance',
        'allowed_balance',
        'has_hold',
        'hold_reason',
        'due_date',
        'card_no',
        'biometric_enrolled',
        'biometric_enrolled_at',
        'photo_path',
    ];

    protected $casts = [
        'is_reported' => 'boolean',
        'fee_balance' => 'decimal:2',
        'allowed_balance' => 'decimal:2',
        'has_hold' => 'boolean',
        'biometric_enrolled' => 'boolean',
        'due_date' => 'date',
        'biometric_enrolled_at' => 'datetime',
    ];

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    /**
     * Assigned biometric software ID (GateID) from ZKTeco/Suprema access_person_map.
     */
    public function getGateIdAttribute(): string
    {
        return $this->personMap?->zk_person_id 
            ?? $this->card_no 
            ?? ('ZK_P_' . str_pad((string)$this->id, 3, '0', STR_PAD_LEFT));
    }

    public function group()
    {
        return $this->belongsTo(MemberGroup::class, 'group_id');
    }

    public function decisions()
    {
        return $this->hasMany(AccessDecision::class, 'erp_person_id')->orderBy('decided_at', 'desc');
    }

    public function latestDecision()
    {
        return $this->hasOne(AccessDecision::class, 'erp_person_id')->latestOfMany('decided_at');
    }

    public function overrides()
    {
        return $this->hasMany(AccessOverride::class, 'erp_person_id')->orderBy('created_at', 'desc');
    }

    public function activeOverride()
    {
        return $this->hasOne(AccessOverride::class, 'erp_person_id')
            ->where('status', 'APPROVED')
            ->where('valid_from', '<=', now())
            ->where('valid_to', '>=', now())
            ->latestOfMany();
    }

    public function personMap()
    {
        return $this->hasOne(AccessPersonMap::class, 'erp_person_id');
    }

    public function transactions()
    {
        return $this->hasMany(AccessTransaction::class, 'erp_person_id')->orderBy('event_time', 'desc');
    }
}
