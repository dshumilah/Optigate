<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MemberGroup extends Model
{
    use HasFactory;

    protected $table = 'member_groups';

    protected $fillable = [
        'name',
        'code',
        'type', // 'student', 'staff', 'extra'
        'description',
        'default_policy', // 'FEE_ENROLMENT_CHECK', 'ALLOW_FREE', 'RESTRICTED_HOURS'
        'badge_color', // 'blue', 'emerald', 'purple', 'amber', 'rose', 'indigo', 'cyan', 'slate'
    ];

    /**
     * Members belonging to this group.
     */
    public function members()
    {
        return $this->hasMany(ErpPerson::class, 'group_id');
    }

    /**
     * Check if group can be deleted (only if no members are mapped).
     */
    public function canBeDeleted(): bool
    {
        return $this->members()->count() === 0;
    }

    /**
     * Count of mapped members.
     */
    public function getMembersCountAttribute(): int
    {
        return $this->members()->count();
    }
}
