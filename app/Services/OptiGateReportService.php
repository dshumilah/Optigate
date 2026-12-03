<?php

namespace App\Services;

use App\Models\AccessTransaction;
use App\Models\AccessDevice;
use App\Models\AccessOverride;
use App\Models\AccessDecision;
use App\Models\AccessAuditLog;
use App\Models\ErpPerson;
use App\Models\GatePolicy;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OptiGateReportService
{
    /**
     * Generate structured report dataset with executive summary KPIs and dynamic columns.
     */
    public function generate(array $params): array
    {
        $reportType = $params['report_type'] ?? 'access_transactions';
        $dateRange = $this->resolveDateRange($params);
        $page = max(1, (int) ($params['page'] ?? 1));
        $perPage = min(50000, max(10, (int) ($params['per_page'] ?? 25)));

        $result = match ($reportType) {
            'access_denials' => $this->generateAccessDenialsReport($params, $dateRange, $page, $perPage),
            'gate_overrides' => $this->generateGateOverridesReport($params, $dateRange, $page, $perPage),
            'financial_compliance' => $this->generateFinancialComplianceReport($params, $dateRange, $page, $perPage),
            'campus_presence' => $this->generateCampusPresenceReport($params, $dateRange, $page, $perPage),
            'audit_trail' => $this->generateAuditTrailReport($params, $dateRange, $page, $perPage),
            default => $this->generateAccessTransactionsReport($params, $dateRange, $page, $perPage),
        };

        // Standardize meta
        $result['meta'] = [
            'report_type' => $result['report_type'] ?? $reportType,
            'title' => $result['title'] ?? 'Access Report',
            'subtitle' => $result['description'] ?? '',
            'period_label' => $result['period_label'] ?? $dateRange['label'],
            'generated_at' => now()->format('d M Y H:i:s'),
            'generated_by' => auth()->user()->name ?? 'System Super Admin',
            'filters' => $params
        ];

        // Format KPI cards list for direct frontend rendering
        $result['kpis_cards'] = $this->formatKpiCards($result['report_type'], $result['kpis'] ?? []);

        // Also normalize pagination structure
        if (isset($result['pagination'])) {
            $total = $result['pagination']['total'] ?? 0;
            $result['pagination']['page'] = $page;
            $result['pagination']['from'] = $total > 0 ? (($page - 1) * $perPage) + 1 : 0;
            $result['pagination']['to'] = min($total, $page * $perPage);
        }

        return $result;
    }

    /**
     * Format executive KPI metrics into displayable card objects.
     */
    protected function formatKpiCards(string $type, array $kpis): array
    {
        return match ($type) {
            'access_transactions' => [
                ['label' => 'Total Checkpoint Events', 'value' => number_format($kpis['total_records'] ?? 0), 'color' => 'blue'],
                ['label' => 'Clearance Rate', 'value' => (string) ($kpis['clearance_rate'] ?? '0%'), 'color' => 'green'],
                ['label' => 'Denied Exceptions', 'value' => number_format($kpis['blocked_count'] ?? 0), 'color' => 'red'],
                ['label' => 'Busiest Checkpoint', 'value' => (string) ($kpis['busiest_device'] ?? 'Main Turnstile'), 'color' => 'amber'],
            ],
            'access_denials' => [
                ['label' => 'Total Denied Punches', 'value' => number_format($kpis['total_records'] ?? 0), 'color' => 'red'],
                ['label' => 'Primary Rejection Cause', 'value' => (string) ($kpis['top_reason'] ?? 'Fee Arrears'), 'color' => 'amber'],
                ['label' => 'Most Affected Dept', 'value' => (string) ($kpis['affected_department'] ?? 'General Student'), 'color' => 'purple'],
                ['label' => 'Unresolved Denials', 'value' => number_format($kpis['unresolved_denials'] ?? 0), 'color' => 'slate'],
            ],
            'gate_overrides' => [
                ['label' => 'Total Overrides Recorded', 'value' => number_format($kpis['total_records'] ?? 0), 'color' => 'amber'],
                ['label' => 'Active Clearance Passes', 'value' => number_format($kpis['active_passes'] ?? 0), 'color' => 'green'],
                ['label' => 'Expired Passes', 'value' => number_format($kpis['expired_passes'] ?? 0), 'color' => 'slate'],
                ['label' => 'Authorizing Officers', 'value' => number_format($kpis['approving_officers'] ?? 1), 'color' => 'blue'],
            ],
            'financial_compliance' => [
                ['label' => 'Total Student Population', 'value' => number_format($kpis['total_students'] ?? 0), 'color' => 'blue'],
                ['label' => 'Financially Cleared', 'value' => number_format($kpis['cleared_students'] ?? 0), 'color' => 'green'],
                ['label' => 'Compliance Clearance Rate', 'value' => (string) ($kpis['clearance_rate'] ?? '0%'), 'color' => 'teal'],
                ['label' => 'Fee Blocked at Gates', 'value' => number_format($kpis['fee_blocked_students'] ?? 0), 'color' => 'red'],
            ],
            'campus_presence' => [
                ['label' => 'Total Foot Traffic', 'value' => number_format($kpis['total_traffic'] ?? 0), 'color' => 'blue'],
                ['label' => 'Campus Ingress (IN)', 'value' => number_format($kpis['total_ingress'] ?? 0), 'color' => 'teal'],
                ['label' => 'Campus Egress (OUT)', 'value' => number_format($kpis['total_egress'] ?? 0), 'color' => 'slate'],
                ['label' => 'Net Population On Campus', 'value' => number_format($kpis['net_on_campus'] ?? 0), 'color' => 'green'],
            ],
            'audit_trail' => [
                ['label' => 'Total Audit Records', 'value' => number_format($kpis['total_events'] ?? 0), 'color' => 'purple'],
                ['label' => 'Administrative Actions', 'value' => number_format($kpis['admin_operations'] ?? 0), 'color' => 'blue'],
                ['label' => 'Sync Telemetry Operations', 'value' => number_format($kpis['sync_telemetry'] ?? 0), 'color' => 'teal'],
                ['label' => 'Tracked System Operators', 'value' => number_format($kpis['tracked_operators'] ?? 1), 'color' => 'slate'],
            ],
            default => [
                ['label' => 'Total Records', 'value' => number_format($kpis['total_records'] ?? 0), 'color' => 'blue']
            ]
        };
    }

    /**
     * Resolve date filters from presets or explicit range.
     */
    protected function resolveDateRange(array $params): array
    {
        $preset = $params['date_preset'] ?? 'last_7_days';
        $now = Carbon::now();

        if ($preset === 'today') {
            $start = $now->copy()->startOfDay();
            $end = $now->copy()->endOfDay();
            $label = 'Today (' . $now->format('M d, Y') . ')';
        } elseif ($preset === 'yesterday') {
            $start = $now->copy()->subDay()->startOfDay();
            $end = $now->copy()->subDay()->endOfDay();
            $label = 'Yesterday (' . $now->copy()->subDay()->format('M d, Y') . ')';
        } elseif ($preset === 'last_7_days') {
            $start = $now->copy()->subDays(6)->startOfDay();
            $end = $now->copy()->endOfDay();
            $label = 'Last 7 Days (' . $start->format('M d') . ' - ' . $end->format('M d, Y') . ')';
        } elseif ($preset === 'this_month') {
            $start = $now->copy()->startOfMonth();
            $end = $now->copy()->endOfDay();
            $label = 'This Month (' . $now->format('F Y') . ')';
        } elseif ($preset === 'last_30_days') {
            $start = $now->copy()->subDays(29)->startOfDay();
            $end = $now->copy()->endOfDay();
            $label = 'Last 30 Days (' . $start->format('M d') . ' - ' . $end->format('M d, Y') . ')';
        } elseif ($preset === 'custom' && !empty($params['start_date']) && !empty($params['end_date'])) {
            $start = Carbon::parse($params['start_date'])->startOfDay();
            $end = Carbon::parse($params['end_date'])->endOfDay();
            $label = 'Custom Period (' . $start->format('M d, Y') . ' - ' . $end->format('M d, Y') . ')';
        } else {
            // Default: All time / Last 30 days
            $start = $now->copy()->subDays(30)->startOfDay();
            $end = $now->copy()->endOfDay();
            $label = 'Recent Activity (' . $start->format('M d') . ' - ' . $end->format('M d, Y') . ')';
        }

        return ['start' => $start, 'end' => $end, 'label' => $label, 'preset' => $preset];
    }

    /**
     * Report 1: Comprehensive Access Transactions (Turnstile Punches)
     */
    protected function generateAccessTransactionsReport(array $params, array $dateRange, int $page, int $perPage): array
    {
        $query = AccessTransaction::with(['person', 'device'])
            ->whereBetween('event_time', [$dateRange['start'], $dateRange['end']]);

        if (!empty($params['category']) && $params['category'] !== 'all') {
            $cat = strtolower($params['category']);
            $query->whereHas('person', fn($q) => $q->where('category', $cat));
        }

        if (!empty($params['decision']) && $params['decision'] !== 'all') {
            $query->where('result', strtoupper($params['decision']));
        }

        if (!empty($params['device_id']) && $params['device_id'] !== 'all') {
            $query->where('device_id', (int) $params['device_id']);
        }

        if (!empty($params['search'])) {
            $term = trim($params['search']);
            $query->where(function ($q) use ($term) {
                $q->whereHas('person', function ($pq) use ($term) {
                    $pq->where('first_name', 'like', "%{$term}%")
                        ->orWhere('last_name', 'like', "%{$term}%")
                        ->orWhere('reg_no', 'like', "%{$term}%")
                        ->orWhere('department', 'like', "%{$term}%");
                })->orWhere('reason', 'like', "%{$term}%");
            });
        }

        // Metrics calculations
        $total = (clone $query)->count();
        $granted = (clone $query)->where('result', 'GRANTED')->count();
        $denied = (clone $query)->where('result', 'DENIED')->count();
        $inCount = (clone $query)->where('direction', 'IN')->count();
        $outCount = (clone $query)->where('direction', 'OUT')->count();

        $busiestDev = (clone $query)->select('device_id', DB::raw('count(*) as count'))
            ->groupBy('device_id')
            ->orderByDesc('count')
            ->first();
        $busiestDeviceName = $busiestDev ? (AccessDevice::find($busiestDev->device_id)?->name ?? 'Main Gate') : 'All Gates Active';

        $rate = $total > 0 ? round(($granted / $total) * 100, 1) : 100.0;
        $denialRate = $total > 0 ? round(($denied / $total) * 100, 1) : 0.0;

        $records = $query->orderBy('event_time', 'desc')
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        $rows = [];
        foreach ($records as $tx) {
            $rows[] = [
                'id' => $tx->id,
                'timestamp' => $tx->event_time->format('Y-m-d H:i:s'),
                'reg_no' => $tx->person?->reg_no ?? 'GUEST-' . str_pad($tx->id, 4, '0', STR_PAD_LEFT),
                'member_name' => $tx->person?->full_name ?? 'Visitor / Guest',
                'category' => ucfirst($tx->person?->category ?? 'visitor'),
                'department' => $tx->person?->department ?? 'General Campus',
                'device' => $tx->device?->name ?? 'Turnstile Gate',
                'direction' => $tx->direction ?? 'IN',
                'verify_type' => $tx->verify_type ?? 'BIOMETRIC',
                'result' => $tx->result,
                'reason' => $tx->reason ?? 'Access processed',
            ];
        }

        return [
            'success' => true,
            'report_type' => 'access_transactions',
            'title' => 'Access Transactions & Checkpoint Logs',
            'description' => 'Comprehensive real-time hardware turnstile punches, direction flow, and clearance decisions.',
            'period_label' => $dateRange['label'],
            'kpis' => [
                'total_records' => $total,
                'granted_count' => $granted,
                'clearance_rate' => $rate . '%',
                'blocked_count' => $denied,
                'denial_rate' => $denialRate . '%',
                'in_count' => $inCount,
                'out_count' => $outCount,
                'busiest_device' => $busiestDeviceName,
            ],
            'columns' => [
                ['key' => 'timestamp', 'label' => 'Timestamp'],
                ['key' => 'reg_no', 'label' => 'Reg / Payroll No'],
                ['key' => 'member_name', 'label' => 'Member Name'],
                ['key' => 'category', 'label' => 'Category'],
                ['key' => 'device', 'label' => 'Turnstile Device'],
                ['key' => 'direction', 'label' => 'Direction'],
                ['key' => 'verify_type', 'label' => 'Verify Type'],
                ['key' => 'result', 'label' => 'Decision'],
                ['key' => 'reason', 'label' => 'Reason / Policy Details'],
            ],
            'data' => $rows,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => $total > 0 ? (int) ceil($total / $perPage) : 1,
            ],
        ];
    }

    /**
     * Report 2: Access Denials & Security Exceptions
     */
    protected function generateAccessDenialsReport(array $params, array $dateRange, int $page, int $perPage): array
    {
        $query = AccessTransaction::with(['person', 'device'])
            ->where('result', 'DENIED')
            ->whereBetween('event_time', [$dateRange['start'], $dateRange['end']]);

        if (!empty($params['category']) && $params['category'] !== 'all') {
            $cat = strtolower($params['category']);
            $query->whereHas('person', fn($q) => $q->where('category', $cat));
        }

        if (!empty($params['device_id']) && $params['device_id'] !== 'all') {
            $query->where('device_id', (int) $params['device_id']);
        }

        if (!empty($params['search'])) {
            $term = trim($params['search']);
            $query->where(function ($q) use ($term) {
                $q->whereHas('person', function ($pq) use ($term) {
                    $pq->where('first_name', 'like', "%{$term}%")
                        ->orWhere('last_name', 'like', "%{$term}%")
                        ->orWhere('reg_no', 'like', "%{$term}%");
                })->orWhere('reason', 'like', "%{$term}%");
            });
        }

        $total = (clone $query)->count();

        // Top denial reason
        $topReasonRow = (clone $query)->select('reason', DB::raw('count(*) as count'))
            ->groupBy('reason')
            ->orderByDesc('count')
            ->first();
        $topReason = $topReasonRow ? $topReasonRow->reason : 'FEE_BALANCE policy';

        // Most affected department
        $topDeptPersonIds = (clone $query)->pluck('erp_person_id')->filter()->all();
        $topDept = 'Academics';
        if (!empty($topDeptPersonIds)) {
            $deptRow = ErpPerson::whereIn('id', $topDeptPersonIds)
                ->select('department', DB::raw('count(*) as count'))
                ->groupBy('department')
                ->orderByDesc('count')
                ->first();
            if ($deptRow && $deptRow->department) {
                $topDept = $deptRow->department;
            }
        }

        $records = $query->orderBy('event_time', 'desc')
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        $rows = [];
        foreach ($records as $tx) {
            $person = $tx->person;
            $res = 'Direct to Security / Finance';
            $rLower = strtolower($tx->reason ?? '');
            if (str_contains($rLower, 'fee')) {
                $res = 'Direct to Finance Bursar (Fee Clearance)';
            } elseif (str_contains($rLower, 'report')) {
                $res = 'Direct to Registrar (Term Reporting)';
            } elseif (str_contains($rLower, 'inactive') || str_contains($rLower, 'suspend')) {
                $res = 'Direct to Dean of Students';
            } elseif (str_contains($rLower, 'biometric')) {
                $res = 'Re-enroll Face / RFID Card';
            }

            $rows[] = [
                'id' => $tx->id,
                'timestamp' => $tx->event_time->format('Y-m-d H:i:s'),
                'reg_no' => $person?->reg_no ?? 'UNKNOWN',
                'member_name' => $person?->full_name ?? 'Unidentified Person',
                'category' => ucfirst($person?->category ?? 'student'),
                'department' => $person?->department ?? 'General',
                'device' => $tx->device?->name ?? 'Turnstile',
                'failure_reason' => $tx->reason ?? 'Access Denied by Policy',
                'fee_balance' => $person ? 'KES ' . number_format($person->fee_balance, 2) : 'N/A',
                'enrolment_status' => $person?->enrolment_status ?? 'UNKNOWN',
                'action_required' => $res,
            ];
        }

        return [
            'success' => true,
            'report_type' => 'access_denials',
            'title' => 'Access Denials & Security Exceptions',
            'description' => 'Detailed audit of turnstile rejections, unfulfilled policy conditions, and recommended resolutions.',
            'period_label' => $dateRange['label'],
            'kpis' => [
                'total_records' => $total,
                'top_reason' => $topReason,
                'affected_department' => $topDept,
                'unresolved_denials' => $total,
            ],
            'columns' => [
                ['key' => 'timestamp', 'label' => 'Timestamp'],
                ['key' => 'reg_no', 'label' => 'Reg / ID No'],
                ['key' => 'member_name', 'label' => 'Member Name'],
                ['key' => 'category', 'label' => 'Category'],
                ['key' => 'device', 'label' => 'Turnstile Device'],
                ['key' => 'failure_reason', 'label' => 'Security / Policy Denial Reason'],
                ['key' => 'fee_balance', 'label' => 'Fee Balance'],
                ['key' => 'enrolment_status', 'label' => 'Enrolment Status'],
                ['key' => 'action_required', 'label' => 'Action Required'],
            ],
            'data' => $rows,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => $total > 0 ? (int) ceil($total / $perPage) : 1,
            ],
        ];
    }

    /**
     * Report 3: Gate Operations & Manual Overrides
     */
    protected function generateGateOverridesReport(array $params, array $dateRange, int $page, int $perPage): array
    {
        $query = AccessOverride::with(['person', 'requester', 'approver'])
            ->whereBetween('created_at', [$dateRange['start'], $dateRange['end']]);

        if (!empty($params['status']) && $params['status'] !== 'all') {
            $query->where('status', strtoupper($params['status']));
        }

        if (!empty($params['search'])) {
            $term = trim($params['search']);
            $query->where(function ($q) use ($term) {
                $q->whereHas('person', function ($pq) use ($term) {
                    $pq->where('first_name', 'like', "%{$term}%")
                        ->orWhere('last_name', 'like', "%{$term}%")
                        ->orWhere('reg_no', 'like', "%{$term}%");
                })->orWhere('reason', 'like', "%{$term}%");
            });
        }

        $total = (clone $query)->count();
        $activeCount = (clone $query)->where('status', 'APPROVED')->where('valid_to', '>=', now())->count();
        $expiredCount = (clone $query)->where(function ($q) {
            $q->where('status', 'EXPIRED')->orWhere('valid_to', '<', now());
        })->count();

        $records = $query->orderBy('created_at', 'desc')
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        $rows = [];
        foreach ($records as $ov) {
            $isLive = $ov->status === 'APPROVED' && $ov->valid_to >= now();
            $statusLabel = $isLive ? 'ACTIVE' : ($ov->status === 'REVOKED' ? 'REVOKED' : 'EXPIRED');

            $rows[] = [
                'id' => $ov->id,
                'created_at' => $ov->created_at->format('Y-m-d H:i'),
                'reg_no' => $ov->person?->reg_no ?? 'GUEST/VISITOR',
                'member_name' => $ov->person?->full_name ?? 'Visitor Clearance Pass',
                'category' => ucfirst($ov->person?->category ?? 'visitor'),
                'reason' => $ov->reason,
                'authorized_by' => $ov->approver ? "{$ov->approver->name} ({$ov->approver->role})" : 'Super Admin',
                'valid_from' => $ov->valid_from ? $ov->valid_from->format('Y-m-d H:i') : 'Immediate',
                'valid_to' => $ov->valid_to ? $ov->valid_to->format('Y-m-d H:i') : 'Indefinite',
                'status' => $statusLabel,
                'approval_notes' => $ov->approval_notes ?? 'Standard supervisor authorization',
            ];
        }

        return [
            'success' => true,
            'report_type' => 'gate_overrides',
            'title' => 'Gate Operations & Manual Security Overrides',
            'description' => 'Log of all temporary security clearances, bursar waivers, visitor passes, and officer authorizations.',
            'period_label' => $dateRange['label'],
            'kpis' => [
                'total_records' => $total,
                'active_passes' => $activeCount,
                'expired_passes' => $expiredCount,
                'approving_officers' => User::count(),
            ],
            'columns' => [
                ['key' => 'created_at', 'label' => 'Authorized Date'],
                ['key' => 'reg_no', 'label' => 'Reg / Pass ID'],
                ['key' => 'member_name', 'label' => 'Beneficiary Name'],
                ['key' => 'category', 'label' => 'Category'],
                ['key' => 'reason', 'label' => 'Operational / Waiver Reason'],
                ['key' => 'authorized_by', 'label' => 'Authorizing Officer'],
                ['key' => 'valid_from', 'label' => 'Valid From'],
                ['key' => 'valid_to', 'label' => 'Valid Until'],
                ['key' => 'status', 'label' => 'Status'],
                ['key' => 'approval_notes', 'label' => 'Notes / Reference'],
            ],
            'data' => $rows,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => $total > 0 ? (int) ceil($total / $perPage) : 1,
            ],
        ];
    }

    /**
     * Report 4: Financial Clearance & Fee Compliance Audit
     */
    protected function generateFinancialComplianceReport(array $params, array $dateRange, int $page, int $perPage): array
    {
        $policy = GatePolicy::getActivePolicy();
        $isOptiGateFee = ($policy?->fee_policy_source === 'OPTIGATE');
        $defaultThreshold = (float) ($policy?->balance_threshold ?? 0.00);

        $query = ErpPerson::where('category', 'student');

        if (!empty($params['department']) && $params['department'] !== 'all') {
            $query->where('department', $params['department']);
        }

        if (!empty($params['compliance_status'])) {
            if ($params['compliance_status'] === 'cleared') {
                if ($isOptiGateFee) {
                    $query->where('fee_balance', '<=', $defaultThreshold);
                } else {
                    $query->whereRaw("fee_balance <= COALESCE(allowed_balance, {$defaultThreshold})");
                }
            } elseif ($params['compliance_status'] === 'blocked') {
                if ($isOptiGateFee) {
                    $query->where('fee_balance', '>', $defaultThreshold);
                } else {
                    $query->whereRaw("fee_balance > COALESCE(allowed_balance, {$defaultThreshold})");
                }
            }
        }

        if (!empty($params['search'])) {
            $term = trim($params['search']);
            $query->where(function ($q) use ($term) {
                $q->where('first_name', 'like', "%{$term}%")
                    ->orWhere('last_name', 'like', "%{$term}%")
                    ->orWhere('reg_no', 'like', "%{$term}%")
                    ->orWhere('department', 'like', "%{$term}%");
            });
        }

        $totalStudents = (clone $query)->count();
        $totalArrears = (clone $query)->sum('fee_balance');
        $clearedCount = $isOptiGateFee
            ? (clone $query)->where('fee_balance', '<=', $defaultThreshold)->count()
            : (clone $query)->whereRaw("fee_balance <= COALESCE(allowed_balance, {$defaultThreshold})")->count();
        $blockedCount = $isOptiGateFee
            ? (clone $query)->where('fee_balance', '>', $defaultThreshold)->count()
            : (clone $query)->whereRaw("fee_balance > COALESCE(allowed_balance, {$defaultThreshold})")->count();

        $rate = $totalStudents > 0 ? round(($clearedCount / $totalStudents) * 100, 1) : 100.0;
        $avgArrears = $blockedCount > 0
            ? round(($isOptiGateFee
                ? (clone $query)->where('fee_balance', '>', $defaultThreshold)->sum('fee_balance')
                : (clone $query)->whereRaw("fee_balance > COALESCE(allowed_balance, {$defaultThreshold})")->sum('fee_balance')) / $blockedCount, 2)
            : 0.00;

        $students = $query->orderBy('fee_balance', 'desc')
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        $rows = [];
        foreach ($students as $std) {
            $bal = (float) $std->fee_balance;
            $allowed = $isOptiGateFee
                ? $defaultThreshold
                : (float) ($std->allowed_balance ?? $defaultThreshold);
            $isAllowed = ($bal <= $allowed);

            $rows[] = [
                'id' => $std->id,
                'reg_no' => $std->reg_no,
                'student_name' => $std->full_name,
                'department' => $std->department ?: 'General Academics',
                'course' => $std->course ?: ($std->programme_name ?: 'Diploma'),
                'fee_balance' => 'KES ' . number_format($bal, 2),
                'allowed_balance' => 'KES ' . number_format($allowed, 2),
                'arrears_status' => $isAllowed ? 'Compliant (Cleared)' : 'Exceeds Threshold by KES ' . number_format($bal - $allowed, 2),
                'gate_permission' => $isAllowed ? 'ALLOWED' : 'BLOCKED',
                'enrolment_status' => $std->enrolment_status,
                'due_date' => $std->due_date ? Carbon::parse($std->due_date)->format('Y-m-d') : 'Immediate',
            ];
        }

        return [
            'success' => true,
            'report_type' => 'financial_compliance',
            'title' => 'Financial Clearance & Fee Compliance Audit',
            'description' => 'Cross-referencing student fee payment status, institutional grace threshold, and gate turnstile authorization.',
            'period_label' => 'Current Term Enrolment Snapshot',
            'kpis' => [
                'total_students' => $totalStudents,
                'cleared_students' => $clearedCount,
                'clearance_rate' => $rate . '%',
                'fee_blocked_students' => $blockedCount,
                'total_arrears' => 'KES ' . number_format($totalArrears, 2),
                'avg_arrears' => 'KES ' . number_format($avgArrears, 2),
            ],
            'columns' => [
                ['key' => 'reg_no', 'label' => 'Admission No'],
                ['key' => 'student_name', 'label' => 'Student Name'],
                ['key' => 'department', 'label' => 'Faculty / Department'],
                ['key' => 'course', 'label' => 'Programme / Course'],
                ['key' => 'fee_balance', 'label' => 'Total Balance (KES)'],
                ['key' => 'allowed_balance', 'label' => 'Allowed Threshold'],
                ['key' => 'arrears_status', 'label' => 'Compliance Assessment'],
                ['key' => 'gate_permission', 'label' => 'Gate Clearance'],
                ['key' => 'enrolment_status', 'label' => 'Enrolment Status'],
            ],
            'data' => $rows,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $totalStudents,
                'total_pages' => $totalStudents > 0 ? (int) ceil($totalStudents / $perPage) : 1,
            ],
        ];
    }

    /**
     * Report 5: Campus Presence & Turnstile Traffic Summary
     */
    protected function generateCampusPresenceReport(array $params, array $dateRange, int $page, int $perPage): array
    {
        $devices = AccessDevice::all();
        $totalTraffic = AccessTransaction::whereBetween('event_time', [$dateRange['start'], $dateRange['end']])->count();
        $totalIn = AccessTransaction::where('direction', 'IN')->whereBetween('event_time', [$dateRange['start'], $dateRange['end']])->count();
        $totalOut = AccessTransaction::where('direction', 'OUT')->whereBetween('event_time', [$dateRange['start'], $dateRange['end']])->count();
        $netOnCampus = max(0, $totalIn - $totalOut);

        $rows = [];
        foreach ($devices as $dev) {
            $devQuery = AccessTransaction::where('device_id', $dev->id)
                ->whereBetween('event_time', [$dateRange['start'], $dateRange['end']]);

            $dTotal = (clone $devQuery)->count();
            $dIn = (clone $devQuery)->where('direction', 'IN')->count();
            $dOut = (clone $devQuery)->where('direction', 'OUT')->count();
            $dGranted = (clone $devQuery)->where('result', 'GRANTED')->count();
            $dDenied = (clone $devQuery)->where('result', 'DENIED')->count();
            $dRate = $dTotal > 0 ? round(($dGranted / $dTotal) * 100, 1) : 100.0;

            $rows[] = [
                'id' => $dev->id,
                'device_name' => $dev->name,
                'site' => $dev->site ?? 'Main Campus',
                'direction' => $dev->direction,
                'total_in' => number_format($dIn),
                'total_out' => number_format($dOut),
                'total_volume' => number_format($dTotal),
                'granted_rate' => $dRate . '%',
                'denied_count' => number_format($dDenied),
                'status' => $dev->status ?? 'ONLINE',
            ];
        }

        return [
            'success' => true,
            'report_type' => 'campus_presence',
            'title' => 'Turnstile Traffic & Campus Presence Analytics',
            'description' => 'Real-time turnstile utilization, gate throughput, and foot-traffic movement across institutional barriers.',
            'period_label' => $dateRange['label'],
            'kpis' => [
                'total_traffic' => $totalTraffic,
                'total_ingress' => $totalIn,
                'total_egress' => $totalOut,
                'net_on_campus' => $netOnCampus,
                'active_devices' => $devices->count(),
            ],
            'columns' => [
                ['key' => 'device_name', 'label' => 'Checkpoint / Device'],
                ['key' => 'site', 'label' => 'Campus Location'],
                ['key' => 'direction', 'label' => 'Configured Flow'],
                ['key' => 'total_in', 'label' => 'Ingress (IN)'],
                ['key' => 'total_out', 'label' => 'Egress (OUT)'],
                ['key' => 'total_volume', 'label' => 'Total Punches'],
                ['key' => 'granted_rate', 'label' => 'Clearance Rate'],
                ['key' => 'denied_count', 'label' => 'Exceptions / Denials'],
                ['key' => 'status', 'label' => 'Hardware Status'],
            ],
            'data' => $rows,
            'pagination' => [
                'current_page' => 1,
                'per_page' => count($rows),
                'total' => count($rows),
                'total_pages' => 1,
            ],
        ];
    }

    /**
     * Report 6: System Audit Trail & Administration Activity
     */
    protected function generateAuditTrailReport(array $params, array $dateRange, int $page, int $perPage): array
    {
        $query = AccessAuditLog::whereBetween('created_at', [$dateRange['start'], $dateRange['end']]);

        if (!empty($params['search'])) {
            $term = trim($params['search']);
            $query->where(function ($q) use ($term) {
                $q->where('actor_name', 'like', "%{$term}%")
                    ->orWhere('action', 'like', "%{$term}%")
                    ->orWhere('target', 'like', "%{$term}%")
                    ->orWhere('ip', 'like', "%{$term}%");
            });
        }

        $total = (clone $query)->count();
        $adminActions = (clone $query)->where('action', 'not like', '%SYNC%')->count();
        $syncActions = (clone $query)->where('action', 'like', '%SYNC%')->count();

        $records = $query->orderBy('created_at', 'desc')
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        $rows = [];
        foreach ($records as $log) {
            $details = '';
            if (!empty($log->after) && is_array($log->after)) {
                $details = json_encode($log->after, JSON_UNESCAPED_SLASHES);
                if (strlen($details) > 80) {
                    $details = substr($details, 0, 77) . '...';
                }
            } elseif (!empty($log->target)) {
                $details = $log->target;
            }

            $rows[] = [
                'id' => $log->id,
                'timestamp' => $log->created_at->format('Y-m-d H:i:s'),
                'actor' => $log->actor_name ?? 'SYSTEM',
                'action' => $log->action,
                'target' => $log->target ?? 'System Setting',
                'ip' => $log->ip ?? '127.0.0.1',
                'details' => $details,
            ];
        }

        return [
            'success' => true,
            'report_type' => 'audit_trail',
            'title' => 'System Audit Trail & Security Oversight',
            'description' => 'Immutable audit log of operator actions, policy updates, member synchronization, and credential operations.',
            'period_label' => $dateRange['label'],
            'kpis' => [
                'total_events' => $total,
                'admin_operations' => $adminActions,
                'sync_telemetry' => $syncActions,
                'tracked_operators' => User::count(),
            ],
            'columns' => [
                ['key' => 'timestamp', 'label' => 'Timestamp'],
                ['key' => 'actor', 'label' => 'Operator / Actor'],
                ['key' => 'action', 'label' => 'Action Taken'],
                ['key' => 'target', 'label' => 'Target Entity'],
                ['key' => 'ip', 'label' => 'Client IP Address'],
                ['key' => 'details', 'label' => 'Operation Summary'],
            ],
            'data' => $rows,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => $total > 0 ? (int) ceil($total / $perPage) : 1,
            ],
        ];
    }

    /**
     * Stream CSV export of any report with UTF-8 BOM for Microsoft Excel compatibility.
     */
    public function exportCsv(array $params): StreamedResponse
    {
        $params['page'] = 1;
        $params['per_page'] = 50000; // Full export
        $report = $this->generate($params);

        $reportType = $report['report_type'] ?? 'report';
        $filename = "optigate_{$reportType}_" . now()->format('Ymd_His') . ".csv";

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $columns = $report['columns'] ?? [];
        $data = $report['data'] ?? [];

        return response()->stream(function () use ($columns, $data, $report) {
            $output = fopen('php://output', 'w');
            // Write UTF-8 BOM for Excel
            fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

            // Metadata Header
            fputcsv($output, ['OPTIGATE ACCESS CONTROL SYSTEM - FORMAL REPORT']);
            fputcsv($output, ['Report Title:', $report['title'] ?? 'Access Report']);
            fputcsv($output, ['Reporting Period:', $report['period_label'] ?? 'All Time']);
            fputcsv($output, ['Generated Date:', now()->format('Y-m-d H:i:s')]);
            fputcsv($output, ['Total Records:', count($data)]);
            fputcsv($output, []); // Empty line separator

            // Table Header
            $headerRow = array_map(fn($col) => $col['label'], $columns);
            fputcsv($output, $headerRow);

            // Data Rows
            foreach ($data as $row) {
                $line = [];
                foreach ($columns as $col) {
                    $key = $col['key'];
                    $val = $row[$key] ?? '';
                    $line[] = is_array($val) ? json_encode($val) : $val;
                }
                fputcsv($output, $line);
            }

            fclose($output);
        }, 200, $headers);
    }
}
