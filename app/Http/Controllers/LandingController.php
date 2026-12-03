<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ErpPerson;
use App\Models\AccessSettings;
use App\Models\AccessDevice;
use App\Models\AccessTransaction;
use App\Models\AccessOverride;
use App\Models\SupportTicket;
use App\Services\AccessPolicyEngine;
use Carbon\Carbon;

class LandingController extends Controller
{
    /**
     * Show the main OptiGate Login & Services Landing Page.
     */
    public function index()
    {
        $settings = AccessSettings::first() ?? new AccessSettings([
            'stack_type' => 'zkbio',
            'allowed_level' => 'ACTIVE-GATE',
            'grace_days' => 7,
            'dry_run' => false,
        ]);

        $onlineDevices = AccessDevice::where('status', 'ONLINE')->count();
        $totalPersons = ErpPerson::count();
        $activeOverrides = AccessOverride::where('status', 'APPROVED')
            ->where('valid_from', '<=', now())
            ->where('valid_to', '>=', now())
            ->count();

        // Sample demo accounts to make exploration effortless
        $demoUsers = [
            ['role' => 'Gate Officer', 'username' => 'security', 'password' => 'Gate@12345', 'desc' => 'Security Gate & Turnstile Scanner'],
            ['role' => 'Finance Bursar', 'username' => 'bursar', 'password' => 'Finance@12345', 'desc' => 'Fee Rules & Override Approval'],
            ['role' => 'IT Admin', 'username' => 'itadmin', 'password' => 'ItAdmin@12345', 'desc' => 'ZKTeco Adapters & Hardware Config'],
            ['role' => 'Super Admin', 'username' => 'superadmin', 'password' => 'Admin@12345', 'desc' => 'Full Administrative Access'],
            ['role' => 'Registrar', 'username' => 'registrar', 'password' => 'Registrar@12345', 'desc' => 'Admissions & Enrolment Desk'],
            ['role' => 'Auditor', 'username' => 'auditor', 'password' => 'Auditor@12345', 'desc' => 'Compliance & Audit Trails'],
        ];

        return view('landing', compact('settings', 'onlineDevices', 'totalPersons', 'activeOverrides', 'demoUsers'));
    }

    /**
     * Check real-time gate access status for student/staff by Reg No or National ID.
     */
    public function checkAccessStatus(Request $request)
    {
        $request->validate([
            'identifier' => 'required|string',
        ]);

        $identifier = trim($request->input('identifier'));

        $person = ErpPerson::where('reg_no', 'like', "%{$identifier}%")
            ->orWhere('national_id', $identifier)
            ->orWhere('email', $identifier)
            ->first();

        if (!$person) {
            return response()->json([
                'found' => false,
                'message' => "No student or staff record found matching '{$identifier}'. Please check your admission or employee number.",
            ], 404);
        }

        $policyEngine = new AccessPolicyEngine();
        $decision = $policyEngine->decide($person, Carbon::now(), 'PUBLIC_CHECK', false);

        $activeOverride = $person->activeOverride;

        return response()->json([
            'found' => true,
            'person' => [
                'id' => $person->id,
                'name' => $person->full_name,
                'reg_no' => $person->reg_no,
                'category' => ucfirst($person->category),
                'department' => $person->department,
                'course' => $person->course,
                'enrolment_status' => $person->enrolment_status,
                'fee_balance' => (float) $person->fee_balance,
                'allowed_balance' => (float) $person->allowed_balance,
                'has_hold' => (bool) $person->has_hold,
                'biometric_enrolled' => (bool) $person->biometric_enrolled,
                'card_no' => $person->card_no,
            ],
            'gate_status' => [
                'decision' => $decision->decision, // 'ALLOW' or 'BLOCK'
                'reason_code' => $decision->reasonCode,
                'reason_message' => $decision->message,
                'is_cleared' => $decision->isAllowed(),
                'active_override' => $activeOverride ? [
                    'id' => $activeOverride->id,
                    'reason' => $activeOverride->reason,
                    'valid_to' => $activeOverride->valid_to->toFormattedDateString(),
                ] : null,
            ],
        ]);
    }

    /**
     * Get fee clearance policy & student balance inquiry.
     */
    public function getFeeClearance(Request $request)
    {
        $settings = AccessSettings::first();
        $identifier = $request->input('identifier');

        $person = null;
        if ($identifier) {
            $person = ErpPerson::where('reg_no', 'like', "%{$identifier}%")->first();
        }

        return response()->json([
            'policy' => [
                'grace_days' => $settings?->grace_days ?? 7,
                'payment_channels' => [
                    'M-PESA Paybill' => '247247 (Acc: Your Reg No)',
                    'Co-op Bank' => 'Account: 01129038472900 (Meru Branch)',
                    'KCB Bank' => 'Account: 1109283746 (Meru Branch)',
                ],
                'note' => 'Gate access updates automatically within 3 minutes of fee posting in the college ERP.',
            ],
            'person' => $person ? [
                'name' => $person->full_name,
                'reg_no' => $person->reg_no,
                'fee_balance' => $person->fee_balance,
                'allowed_balance' => $person->allowed_balance,
                'due_date' => $person->due_date?->toDateString(),
            ] : null,
        ]);
    }

    /**
     * Get Biometric Fingerprint Enrolment information.
     */
    public function getBiometricEnrolment(Request $request)
    {
        $identifier = $request->input('identifier');
        $person = null;
        if ($identifier) {
            $person = ErpPerson::where('reg_no', 'like', "%{$identifier}%")->first();
        }

        return response()->json([
            'stations' => [
                ['name' => 'Main Gate Security Office (Desk 1)', 'hours' => '07:00 AM - 06:00 PM', 'status' => 'OPEN'],
                ['name' => 'Admissions & Registry Biometric Center', 'hours' => '08:00 AM - 05:00 PM', 'status' => 'OPEN'],
                ['name' => 'Library Entrance Help Desk', 'hours' => '08:30 AM - 04:30 PM', 'status' => 'OPEN'],
            ],
            'requirements' => [
                'Valid Student ID or National ID card',
                'Admission letter (for first year trainees)',
                'Clean, dry fingers for optimal optical scanner capture',
            ],
            'person' => $person ? [
                'name' => $person->full_name,
                'reg_no' => $person->reg_no,
                'biometric_enrolled' => (bool) $person->biometric_enrolled,
                'biometric_enrolled_at' => $person->biometric_enrolled_at?->toFormattedDateString(),
            ] : null,
        ]);
    }

    /**
     * Get recent Turnstile Entry/Exit history for a student or staff.
     */
    public function getEntryHistory(Request $request)
    {
        $request->validate([
            'identifier' => 'required|string',
        ]);

        $person = ErpPerson::where('reg_no', 'like', "%{$request->identifier}%")
            ->orWhere('national_id', $request->identifier)
            ->first();

        if (!$person) {
            return response()->json(['found' => false, 'message' => 'Person not found'], 404);
        }

        $transactions = AccessTransaction::with('device')
            ->where('erp_person_id', $person->id)
            ->orderBy('event_time', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($tx) {
                return [
                    'id' => $tx->id,
                    'device_name' => $tx->device?->name ?? 'Turnstile Gate',
                    'site' => $tx->device?->site ?? 'Main Gate',
                    'direction' => $tx->direction,
                    'result' => $tx->result,
                    'verify_type' => $tx->verify_type,
                    'reason' => $tx->reason,
                    'time' => $tx->event_time->format('d M Y, H:i:s'),
                ];
            });

        return response()->json([
            'found' => true,
            'person' => [
                'name' => $person->full_name,
                'reg_no' => $person->reg_no,
            ],
            'transactions' => $transactions,
        ]);
    }

    /**
     * Submit a support ticket from the landing page.
     */
    public function submitSupportTicket(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'reg_no' => 'nullable|string|max:50',
            'email' => 'required|email|max:100',
            'phone' => 'nullable|string|max:20',
            'category' => 'required|string',
            'subject' => 'required|string|max:150',
            'description' => 'required|string|max:2000',
        ]);

        $person = null;
        if (!empty($validated['reg_no'])) {
            $person = ErpPerson::where('reg_no', $validated['reg_no'])->first();
        }

        $ticketNo = 'OPT-' . date('Ymd') . '-' . rand(1000, 9999);

        $ticket = SupportTicket::create([
            'ticket_no' => $ticketNo,
            'erp_person_id' => $person?->id,
            'name' => $validated['name'],
            'reg_no' => $validated['reg_no'] ?? null,
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'category' => $validated['category'],
            'subject' => $validated['subject'],
            'description' => $validated['description'],
            'status' => 'OPEN',
        ]);

        return response()->json([
            'success' => true,
            'message' => "Your ticket #{$ticketNo} has been logged. The gate security and finance clearance desk will review it shortly.",
            'ticket_no' => $ticketNo,
        ]);
    }

    /**
     * Public portal configuration endpoint for dynamic branding & appearance.
     */
    public function getPublicConfig()
    {
        $portal = config('portal');

        return response()->json([
            'institutionName' => $portal['institution_name'] ?? 'Njoro Technical Training Institute',
            'motto' => $portal['motto'] ?? 'Technology and Innovations at Best',
            'logoUrl' => asset($portal['logo_url'] ?? 'assets/njoro-logo.png'),
            'established' => $portal['established'] ?? 'EST. 2022 · NJOTTI',
            'caption' => $portal['caption'] ?? 'STUDENT & STAFF PORTAL',
            'year' => (int) ($portal['year'] ?? 2026),
            'appearance' => [
                'primaryColor' => $portal['appearance']['primary_color'] ?? '#174a91',
                'secondaryColor' => $portal['appearance']['secondary_color'] ?? '#a70d27',
                'navyColor' => $portal['appearance']['navy_color'] ?? '#061733',
                'navy2Color' => $portal['appearance']['navy2_color'] ?? '#071f47',
                'edgeColor' => $portal['appearance']['edge_color'] ?? '#a9bfdf',
            ],
            'links' => [
                'admissions' => url($portal['links']['admissions'] ?? '/'),
                'admissionLetter' => url($portal['links']['admissionLetter'] ?? '/'),
                'courses' => url($portal['links']['courses'] ?? '/'),
                'studentPortal' => url($portal['links']['studentPortal'] ?? '/dashboard'),
                'support' => url($portal['links']['support'] ?? '/'),
                'signup' => null,
            ],
            'auth' => [
                'mode' => 'form-post',
                'loginUrl' => route('login'),
                'resetUrl' => route('password.forgot'),
                'successRedirect' => route('dashboard'),
                'antiforgeryFieldName' => '_token',
            ],
        ]);
    }
}
