<?php

namespace App\Services;

use App\Models\ErpPerson;
use App\Models\AccessSettings;
use App\Models\AccessDecision;
use App\Models\AccessOverride;
use App\Models\GatePolicy;
use Carbon\Carbon;

class AccessPolicyEngine
{
    protected ?AccessSettings $settings;
    protected ?GatePolicy $gatePolicy;

    public function __construct(?AccessSettings $settings = null, ?GatePolicy $gatePolicy = null)
    {
        $this->settings = $settings ?? AccessSettings::first();
        $this->gatePolicy = $gatePolicy ?? GatePolicy::getActivePolicy();
    }

    public function getPolicy(): ?GatePolicy
    {
        return $this->gatePolicy;
    }

    public function setPolicy(GatePolicy $policy): self
    {
        $this->gatePolicy = $policy;
        return $this;
    }

    /**
     * Evaluate policy for a person on a specific date.
     * Single source of truth for gate access decisions.
     */
    public function decide(ErpPerson $person, ?Carbon $today = null, string $source = 'POLICY_ENGINE', bool $saveDecision = true): DecisionResult
    {
        $today = $today ?? Carbon::now();
        $policy = $this->gatePolicy ?? GatePolicy::getActivePolicy();

        // 1. Staff and Visitors exemption (unless disciplinary hold)
        if ($person->category === 'staff') {
            if ($person->has_hold) {
                $result = new DecisionResult('BLOCK', 'HOLD', $person->hold_reason ?? 'Staff administrative hold active');
                if ($saveDecision) $this->recordDecision($person, $result, $source);
                return $result;
            }
            $result = new DecisionResult('ALLOW', 'OK', 'Staff gate access verified');
            if ($saveDecision) $this->recordDecision($person, $result, $source);
            return $result;
        }

        // 2. Check for an Active Approved Override
        if ($this->hasActiveOverride($person, $today)) {
            $override = $person->relationLoaded('activeOverride') && $person->activeOverride
                ? $person->activeOverride
                : $person->activeOverride()->first();
            $overrideId = $override?->id ?? 0;
            $overrideReason = $override?->reason ?? 'Approved override';
            $validUntil = $override?->valid_to ? $override->valid_to->toDateTimeString() : $today->toDateTimeString();

            $result = new DecisionResult('ALLOW', 'OVERRIDE', "Temporary gate access approved per override #{$overrideId}: {$overrideReason}", [
                'override_id' => $overrideId,
                'valid_until' => $validUntil,
            ]);
            if ($saveDecision) $this->recordDecision($person, $result, $source);
            return $result;
        }

        // 3. Check Administrative Holds
        if ($person->has_hold) {
            $reason = !empty($person->hold_reason) ? $person->hold_reason : 'Account under administrative hold';
            $result = new DecisionResult('BLOCK', 'HOLD', "Gate access suspended: {$reason}");
            if ($saveDecision) $this->recordDecision($person, $result, $source);
            return $result;
        }

        // 4. Check Class Type / Valid Statuses Filter
        $personStatus = strtoupper(trim((string) ($person->enrolment_status ?? 'ACTIVE')));
        $knownStatuses = ['ACTIVE', 'ATTACHMENT', 'COMPLETED', 'DEFER', 'DEFERRED', 'DROPPED', 'SUSPENSION', 'SUSPENDED', 'DECEASED', 'SUNCTIONED', 'SANCTIONED', 'GRADUATED', 'INACTIVE'];
        $configuredStatuses = [];
        $configuredCohorts = [];

        if (!empty($policy->class_types) && is_array($policy->class_types) && count($policy->class_types) > 0) {
            foreach ($policy->class_types as $ct) {
                $ctUpper = strtoupper(trim((string) $ct));
                if (in_array($ctUpper, $knownStatuses)) {
                    $configuredStatuses[] = $ctUpper;
                } elseif ($ctUpper !== '' && $ctUpper !== 'ALL') {
                    $configuredCohorts[] = $ct;
                }
            }

            // A. If valid statuses are configured in class_types, validate person's enrolment status
            if (!empty($configuredStatuses)) {
                $statusMatches = false;
                foreach ($configuredStatuses as $stUpper) {
                    if ($stUpper === 'ALL' || $personStatus === $stUpper) {
                        $statusMatches = true;
                        break;
                    }
                    if ($stUpper === 'ACTIVE' && in_array($personStatus, ['ACTIVE', 'CURRENT', 'ENROLLED'])) {
                        $statusMatches = true;
                        break;
                    }
                    if ($stUpper === 'SUSPENSION' && in_array($personStatus, ['SUSPENSION', 'SUSPENDED'])) {
                        $statusMatches = true;
                        break;
                    }
                    if ($stUpper === 'DEFER' && in_array($personStatus, ['DEFER', 'DEFERRED'])) {
                        $statusMatches = true;
                        break;
                    }
                    if ($stUpper === 'SUNCTIONED' && in_array($personStatus, ['SUNCTIONED', 'SANCTIONED'])) {
                        $statusMatches = true;
                        break;
                    }
                }

                if (!$statusMatches) {
                    $allowedList = implode(', ', $configuredStatuses);
                    $reasonCode = in_array($personStatus, ['SUSPENDED', 'SUSPENSION', 'DROPPED', 'DECEASED', 'INACTIVE'])
                        ? 'ENROLMENT_INACTIVE'
                        : 'STATUS_DISQUALIFIED';

                    $result = new DecisionResult(
                        'BLOCK',
                        $reasonCode,
                        "Student enrolment status '{$person->enrolment_status}' is not permitted by policy (Allowed: {$allowedList})",
                        [
                            'student_status' => $person->enrolment_status,
                            'allowed_statuses' => $configuredStatuses,
                        ]
                    );
                    if ($saveDecision) $this->recordDecision($person, $result, $source);
                    return $result;
                }
            }

            // B. If cohort names are configured and student has a class_code, validate cohort
            if (!empty($configuredCohorts) && !empty($person->class_code)) {
                if (!$this->matchesClassType($person, $configuredCohorts)) {
                    $result = new DecisionResult(
                        'BLOCK',
                        'COHORT_MISMATCH',
                        "Student cohort '{$person->class_code}' does not match configured policy cohort scope.",
                        [
                            'class_code' => $person->class_code,
                            'allowed_cohorts' => $configuredCohorts,
                        ]
                    );
                    if ($saveDecision) $this->recordDecision($person, $result, $source);
                    return $result;
                }
            }
        }

        // 5. Check Class Cohort Scope (Enrolment Status / Cohort Filter)
        $requiredScope = strtoupper(trim((string) ($policy->class_status ?? 'ACTIVE')));
        if ($requiredScope !== 'ALL' && $requiredScope !== '') {
            if ($requiredScope === 'ACTIVE') {
                $isMatch = in_array($personStatus, ['ACTIVE', 'CURRENT', 'ENROLLED', 'ATTACHMENT', 'COMPLETED', 'GRADUATED']);
                if (!$isMatch && empty($configuredStatuses)) {
                    $result = new DecisionResult('BLOCK', 'ENROLMENT_INACTIVE', "Student enrolment status is '{$person->enrolment_status}' (Requires active registration)");
                    if ($saveDecision) $this->recordDecision($person, $result, $source);
                    return $result;
                }
            } else {
                // Specific Cohort filter
                $personClass = strtoupper(trim((string) ($person->class_code ?? '')));
                if ($personClass !== '' && $personClass !== $requiredScope && !str_contains($personClass, $requiredScope)) {
                    $result = new DecisionResult(
                        'BLOCK',
                        'COHORT_MISMATCH',
                        "Student belongs to cohort '{$person->class_code}' (Policy applies only to cohort '{$policy->class_status}')",
                        [
                            'class_code' => $person->class_code,
                            'required_cohort' => $policy->class_status,
                        ]
                    );
                    if ($saveDecision) $this->recordDecision($person, $result, $source);
                    return $result;
                }
            }
        }

        // 6. Student Type Scope
        if (!empty($policy->student_type) && strtoupper($policy->student_type) !== 'ALL') {
            $reqType = strtoupper(trim($policy->student_type));
            $personType = strtoupper(trim((string) ($person->student_type ?? '')));
            if ($personType !== '' && $personType !== $reqType) {
                $result = new DecisionResult(
                    'BLOCK',
                    'STUDENT_TYPE_MISMATCH',
                    "Student type '{$person->student_type}' does not meet required policy type '{$policy->student_type}'",
                    [
                        'student_type' => $person->student_type,
                        'required_type' => $policy->student_type,
                    ]
                );
                if ($saveDecision) $this->recordDecision($person, $result, $source);
                return $result;
            }
        }

        // 7. Boarder vs Commuter Scope
        if (!empty($policy->residence_type) && strtoupper($policy->residence_type) !== 'ALL') {
            $reqRes = strtoupper(trim($policy->residence_type));
            $personRes = strtoupper(trim((string) ($person->residence_type ?? '')));
            if ($personRes !== '' && $personRes !== $reqRes) {
                $result = new DecisionResult(
                    'BLOCK',
                    'RESIDENCE_MISMATCH',
                    "Residence category '{$person->residence_type}' does not meet required policy residence '{$policy->residence_type}'",
                    [
                        'residence_type' => $person->residence_type,
                        'required_residence' => $policy->residence_type,
                    ]
                );
                if ($saveDecision) $this->recordDecision($person, $result, $source);
                return $result;
            }
        }

        // 8. Check Student Reporting Requirement ("Student Must Report")
        if ($policy->require_student_reported) {
            // Check if person has explicitly reported
            if (isset($person->is_reported) && !$person->is_reported) {
                $result = new DecisionResult(
                    'BLOCK',
                    'NOT_REPORTED',
                    "Student has not reported for the current academic term. Term reporting is required before gate clearance.",
                    [
                        'reporting_required' => true,
                        'is_reported' => false,
                    ]
                );
                if ($saveDecision) $this->recordDecision($person, $result, $source);
                return $result;
            }
        }

        // 9. Fee Policy Check (ERP vs OptiGate Overall Policy)
        $feeBalance = (float) $person->fee_balance;
        $feeSource = strtoupper($policy->fee_policy_source ?? 'ERP');

        if ($feeSource === 'OPTIGATE') {
            // Use OptiGate overall policy threshold
            $optiThreshold = (float) ($policy->balance_threshold ?? 0.00);
            if ($feeBalance > $optiThreshold && $this->isPastGrace($person, $today)) {
                $excess = $feeBalance - $optiThreshold;
                $result = new DecisionResult(
                    'BLOCK',
                    'FEE_BALANCE',
                    "Outstanding fee balance of KES " . number_format($feeBalance, 2) . " exceeds OptiGate policy threshold of KES " . number_format($optiThreshold, 2) . " past grace period deadline",
                    [
                        'fee_source' => 'OPTIGATE',
                        'fee_balance' => $feeBalance,
                        'threshold' => $optiThreshold,
                        'excess' => $excess,
                        'due_date' => $person->due_date?->toDateString(),
                    ]
                );
                if ($saveDecision) $this->recordDecision($person, $result, $source);
                return $result;
            }
        } else {
            // Use ERP Fee Policy (Allowed balance from ERP)
            $allowedBalance = (float) $person->allowed_balance;
            if ($feeBalance > $allowedBalance && $this->isPastGrace($person, $today)) {
                $excess = $feeBalance - $allowedBalance;
                $result = new DecisionResult(
                    'BLOCK',
                    'FEE_BALANCE',
                    "Outstanding fee balance of KES " . number_format($feeBalance, 2) . " exceeds allowed limit of KES " . number_format($allowedBalance, 2) . " past grace period deadline",
                    [
                        'fee_source' => 'ERP',
                        'fee_balance' => $feeBalance,
                        'allowed_balance' => $allowedBalance,
                        'excess' => $excess,
                        'due_date' => $person->due_date?->toDateString(),
                    ]
                );
                if ($saveDecision) $this->recordDecision($person, $result, $source);
                return $result;
            }
        }

        // 10. All criteria passed -> ALLOW
        $result = new DecisionResult('ALLOW', 'OK', 'Academic, reporting, and fee clearance requirements met. Gate access granted.');
        if ($saveDecision) $this->recordDecision($person, $result, $source);
        return $result;
    }

    /**
     * Check if person has an active approved override
     */
    public function hasActiveOverride(ErpPerson $person, Carbon $today): bool
    {
        if ($person->relationLoaded('activeOverride')) {
            $override = $person->activeOverride;
            if ($override) {
                return $override->status === 'APPROVED'
                    && $override->valid_from <= $today
                    && $override->valid_to >= $today;
            }
            return false;
        }

        return $person->overrides()
            ->where('status', 'APPROVED')
            ->where('valid_from', '<=', $today)
            ->where('valid_to', '>=', $today)
            ->exists();
    }

    /**
     * Check if due date is passed plus grace days
     */
    public function isPastGrace(ErpPerson $person, Carbon $today): bool
    {
        if (!$person->due_date) {
            return true;
        }

        $graceDays = $this->gatePolicy?->grace_days ?? $this->settings?->grace_days ?? 7;
        $effectiveDeadline = Carbon::parse($person->due_date)->addDays($graceDays)->endOfDay();

        return $today->isAfter($effectiveDeadline);
    }

    /**
     * Calculate live impact preview metrics
     */
    public function impactPreview(?GatePolicy $policy = null): array
    {
        $policy = $policy ?? $this->gatePolicy ?? GatePolicy::getActivePolicy();
        $this->gatePolicy = $policy;

        $totalStudents = ErpPerson::where('category', 'student')->count();
        if ($totalStudents === 0) {
            return [
                'total_students' => 0,
                'would_be_blocked' => 0,
                'would_be_unblocked' => 0,
                'balance_blocked_count' => 0,
                'not_reported_count' => 0,
                'status_blocked_count' => 0,
                'balance_threshold' => (float) ($policy->balance_threshold ?? 0.0),
                'fee_source' => $policy->fee_policy_source,
                'require_reported' => $policy->require_student_reported,
            ];
        }

        $wouldBeBlocked = 0;
        $wouldBeUnblocked = 0;
        $balanceBlockedCount = 0;
        $notReportedCount = 0;
        $statusBlockedCount = 0;

        $today = Carbon::now();

        // 1. Fetch active approved override person IDs in ONE query to avoid 21,000 N+1 queries
        $activeOverridePersonIds = AccessOverride::where('status', 'APPROVED')
            ->where('valid_from', '<=', $today)
            ->where('valid_to', '>=', $today)
            ->pluck('erp_person_id')
            ->flip()
            ->all();

        // 2. Stream chunk by chunk with only needed columns to keep memory usage at ~2MB
        ErpPerson::where('category', 'student')
            ->select([
                'id', 'category', 'enrolment_status', 'class_code',
                'student_type', 'residence_type', 'is_reported',
                'fee_balance', 'allowed_balance', 'due_date', 'has_hold', 'hold_reason'
            ])
            ->chunk(1000, function ($studentsChunk) use (
                $today, $activeOverridePersonIds,
                &$wouldBeBlocked, &$wouldBeUnblocked,
                &$balanceBlockedCount, &$notReportedCount, &$statusBlockedCount
            ) {
                foreach ($studentsChunk as $student) {
                    if (isset($activeOverridePersonIds[$student->id])) {
                        $wouldBeUnblocked++;
                        continue;
                    }

                    // Pre-bind null activeOverride relation so decide() doesn't query database
                    $student->setRelation('activeOverride', null);

                    $dec = $this->decide($student, $today, 'PREVIEW', false);
                    if ($dec->decision === 'BLOCK') {
                        $wouldBeBlocked++;
                        if ($dec->reasonCode === 'FEE_BALANCE') {
                            $balanceBlockedCount++;
                        } elseif ($dec->reasonCode === 'NOT_REPORTED') {
                            $notReportedCount++;
                        } else {
                            $statusBlockedCount++;
                        }
                    } else {
                        $wouldBeUnblocked++;
                    }
                }
            });

        return [
            'total_students' => $totalStudents,
            'would_be_blocked' => $wouldBeBlocked,
            'would_be_unblocked' => $wouldBeUnblocked,
            'balance_blocked_count' => $balanceBlockedCount,
            'not_reported_count' => $notReportedCount,
            'status_blocked_count' => $statusBlockedCount,
            'balance_threshold' => (float) ($policy->balance_threshold ?? 0.0),
            'fee_source' => $policy->fee_policy_source,
            'require_reported' => $policy->require_student_reported,
        ];
    }

    /**
     * Check if a person matches the configured class types or cohorts.
     */
    public function matchesClassType(ErpPerson $person, array $classTypes): bool
    {
        if (empty($classTypes)) {
            return true;
        }

        $classCode = strtoupper(trim((string) ($person->class_code ?? '')));
        $intake = strtoupper(trim((string) ($person->semester ?? $person->academic_year ?? '')));
        $regNo = strtoupper(trim((string) $person->reg_no));
        $course = strtoupper(trim((string) ($person->course ?? $person->programme_name ?? '')));

        foreach ($classTypes as $ct) {
            $ctUpper = strtoupper(trim($ct));
            if ($ctUpper === 'ALL' || $ctUpper === '') {
                return true;
            }

            // Direct match on raw class code
            if ($classCode !== '' && ($ctUpper === $classCode || str_contains($ctUpper, $classCode) || str_contains($classCode, $ctUpper))) {
                return true;
            }

            // Extract Year & Month Code from class code (e.g. AELF/26M/L5 -> yr: 2026, month: MAY)
            if ($classCode !== '' && preg_match('/(\d{2})([MJS])/i', $classCode, $matches)) {
                $yr = '20' . $matches[1];
                $monthName = match(strtoupper($matches[2])) {
                    'M' => 'MAY',
                    'J' => 'JAN',
                    'S' => 'SEP',
                    default => ''
                };
                if ($monthName !== '' && str_contains($ctUpper, $monthName) && (str_contains($ctUpper, $yr) || str_contains($ctUpper, $matches[1]))) {
                    return true;
                }
            }

            // Extract Year & Month Code from student reg_no (e.g. AELF/12304/26M -> yr: 2026, month: MAY)
            if (preg_match('/(\d{2})([MJS])/i', $regNo, $matches)) {
                $yr = '20' . $matches[1];
                $monthName = match(strtoupper($matches[2])) {
                    'M' => 'MAY',
                    'J' => 'JAN',
                    'S' => 'SEP',
                    default => ''
                };
                if ($monthName !== '' && str_contains($ctUpper, $monthName) && (str_contains($ctUpper, $yr) || str_contains($ctUpper, $matches[1]))) {
                    return true;
                }
            }

            // Match against student intake string (e.g. "MAY 2026")
            if ($intake !== '' && str_contains($ctUpper, $intake)) {
                return true;
            }

            // Match against course/programme
            if ($course !== '' && str_contains($ctUpper, $course)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Record decision in the audit/decision log
     */
    protected function recordDecision(ErpPerson $person, DecisionResult $result, string $source): AccessDecision
    {
        return AccessDecision::create([
            'erp_person_id' => $person->id,
            'decision' => $result->decision,
            'reason_code' => $result->reasonCode,
            'source' => $source,
            'details' => $result->message,
            'decided_at' => now(),
        ]);
    }
}
