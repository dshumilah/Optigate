<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GatePolicy extends Model
{
    use HasFactory;

    protected $table = 'gate_policies';

    protected $fillable = [
        'name',
        'is_active',
        'class_types',
        'class_status',
        'student_type',
        'residence_type',
        'fee_policy_source',
        'policy_type',
        'balance_threshold',
        'require_student_reported',
        'grace_days',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'class_types' => 'array',
        'balance_threshold' => 'float',
        'require_student_reported' => 'boolean',
        'grace_days' => 'integer',
    ];

    public static function defaultClasses(): array
    {
        $dbClasses = ErpPerson::whereNotNull('class_code')
            ->where('class_code', '!=', '')
            ->selectRaw('class_code, count(*) as student_count')
            ->groupBy('class_code')
            ->orderByDesc('student_count')
            ->limit(36)
            ->pluck('class_code')
            ->all();

        if (!empty($dbClasses)) {
            return $dbClasses;
        }

        return [];
    }

    public static function getActivePolicy(): self
    {
        $policy = self::where('is_active', true)->first();
        if (!$policy) {
            $defaultClasses = array_slice(self::defaultClasses(), 0, 10);
            $policy = self::create([
                'name' => 'Default Institutional Policy',
                'is_active' => true,
                'class_types' => $defaultClasses,
                'class_status' => 'ACTIVE',
                'student_type' => 'ALL',
                'residence_type' => 'ALL',
                'fee_policy_source' => 'ERP',
                'policy_type' => 'STUDENT_REPORTING',
                'balance_threshold' => 0.00,
                'require_student_reported' => true,
                'grace_days' => 7,
            ]);
        }
        return $policy;
    }
}
