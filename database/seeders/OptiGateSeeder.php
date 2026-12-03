<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class OptiGateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // 1. Seed System Users with Distinct Roles
        $users = [
            [
                'name' => 'Duncan Shumila',
                'username' => 'dshumilah',
                'email' => 'dshumilah@gmail.com',
                'role' => 'super_admin',
                'password' => Hash::make('Admin@12345'),
                'phone' => '+254700000000',
                'mfa_enabled' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Kiprono Cheruiyot (IT Admin)',
                'username' => 'itadmin',
                'email' => 'itadmin@optigate.mnp.ac.ke',
                'role' => 'it_admin',
                'password' => Hash::make('ItAdmin@12345'),
                'phone' => '+254722334455',
                'mfa_enabled' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Agnes Muthoni (Finance Bursar)',
                'username' => 'bursar',
                'email' => 'finance@optigate.mnp.ac.ke',
                'role' => 'finance_officer',
                'password' => Hash::make('Finance@12345'),
                'phone' => '+254733445566',
                'mfa_enabled' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Emmanuel Ochieng (Registrar)',
                'username' => 'registrar',
                'email' => 'registrar@optigate.mnp.ac.ke',
                'role' => 'registrar',
                'password' => Hash::make('Registrar@12345'),
                'phone' => '+254744556677',
                'mfa_enabled' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Main Gate Security Officer',
                'username' => 'security',
                'email' => 'gate@optigate.mnp.ac.ke',
                'role' => 'gate_officer',
                'password' => Hash::make('Gate@12345'),
                'phone' => '+254755667788',
                'mfa_enabled' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Internal Auditor Desk',
                'username' => 'auditor',
                'email' => 'auditor@optigate.mnp.ac.ke',
                'role' => 'auditor',
                'password' => Hash::make('Auditor@12345'),
                'phone' => '+254766778899',
                'mfa_enabled' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'ZKTeco Integration Service',
                'username' => 'sync_bot',
                'email' => 'sync@optigate.mnp.ac.ke',
                'role' => 'integration_service',
                'password' => Hash::make(bin2hex(random_bytes(16))),
                'phone' => null,
                'mfa_enabled' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        ];

        if (DB::table('users')->count() === 0) {
            DB::table('users')->insert($users);
        }

        // 2. Seed Default Settings
        if (DB::table('access_settings')->count() === 0) {
            DB::table('access_settings')->insert([
                'stack_type' => 'biotime',
                'base_url' => 'http://biotimedxb.com:8007',
                'auth_type' => 'jwt',
                'credentials_enc' => encrypt('admin:admin'),
                'allowed_level' => 'ACTIVE-GATE',
                'devices' => json_encode(['192.168.10.21:4370', '192.168.10.22:4370', '192.168.10.23:4370']),
                'sync_mode' => 'both',
                'nightly_time' => '02:00',
                'dry_run' => false,
                'max_blocks_per_run' => 50,
                'grace_days' => 7,
                'updated_by' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 3. Seed Gate Devices
        $devices = [
            [
                'id' => 1,
                'name' => 'Main Gate Turnstile A (In)',
                'ip' => '192.168.10.21',
                'port' => 4370,
                'serial_no' => 'MNP-ZK-GT01-IN',
                'stack_type' => 'zkbio',
                'site' => 'Main Entrance',
                'direction' => 'IN',
                'last_seen' => now()->subMinutes(1),
                'status' => 'ONLINE',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'name' => 'Main Gate Turnstile B (In)',
                'ip' => '192.168.10.22',
                'port' => 4370,
                'serial_no' => 'MNP-ZK-GT02-IN',
                'stack_type' => 'zkbio',
                'site' => 'Main Entrance',
                'direction' => 'IN',
                'last_seen' => now()->subMinutes(2),
                'status' => 'ONLINE',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 3,
                'name' => 'Main Gate Turnstile C (Out)',
                'ip' => '192.168.10.23',
                'port' => 4370,
                'serial_no' => 'MNP-ZK-GT03-OUT',
                'stack_type' => 'zkbio',
                'site' => 'Main Entrance',
                'direction' => 'OUT',
                'last_seen' => now()->subMinutes(1),
                'status' => 'ONLINE',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 4,
                'name' => 'East Gate Pedestrian Barrier',
                'ip' => '192.168.10.24',
                'port' => 4370,
                'serial_no' => 'MNP-ZK-GT04-EAST',
                'stack_type' => 'zkbio',
                'site' => 'East Gate',
                'direction' => 'BOTH',
                'last_seen' => now()->subMinutes(4),
                'status' => 'ONLINE',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];
        if (DB::table('access_device')->count() === 0) {
            DB::table('access_device')->insert($devices);
        }

        // 4. Seed ERP Persons (Students, Staff, Visitors)
        $persons = [
            [
                'id' => 1,
                'reg_no' => 'MNP/CS/2024/001',
                'first_name' => 'Brian',
                'last_name' => 'Mwiti',
                'email' => 'bmwiti@student.mnp.ac.ke',
                'phone' => '+254711100201',
                'national_id' => '38491024',
                'category' => 'student',
                'department' => 'Computer Studies',
                'course' => 'Diploma in Information Technology',
                'enrolment_status' => 'ACTIVE',
                'fee_balance' => 0.00,
                'allowed_balance' => 5000.00,
                'has_hold' => false,
                'hold_reason' => null,
                'due_date' => Carbon::now()->addMonths(1)->toDateString(),
                'card_no' => 'ZK-CRD-8801',
                'biometric_enrolled' => true,
                'biometric_enrolled_at' => now()->subMonths(2),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'reg_no' => 'MNP/EE/2024/045',
                'first_name' => 'Faith',
                'last_name' => 'Karimi',
                'email' => 'fkarimi@student.mnp.ac.ke',
                'phone' => '+254711100202',
                'national_id' => '39201948',
                'category' => 'student',
                'department' => 'Electrical Engineering',
                'course' => 'Diploma in Electrical Engineering',
                'enrolment_status' => 'ACTIVE',
                'fee_balance' => 3500.00,
                'allowed_balance' => 5000.00,
                'has_hold' => false,
                'hold_reason' => null,
                'due_date' => Carbon::now()->addDays(14)->toDateString(),
                'card_no' => 'ZK-CRD-8802',
                'biometric_enrolled' => true,
                'biometric_enrolled_at' => now()->subMonths(1),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 3,
                'reg_no' => 'MNP/ME/2023/112',
                'first_name' => 'Dennis',
                'last_name' => 'Mutwiri',
                'email' => 'dmutwiri@student.mnp.ac.ke',
                'phone' => '+254711100203',
                'national_id' => '37194820',
                'category' => 'student',
                'department' => 'Mechanical Engineering',
                'course' => 'Diploma in Automotive Engineering',
                'enrolment_status' => 'ACTIVE',
                'fee_balance' => 28500.00,
                'allowed_balance' => 2000.00,
                'has_hold' => false,
                'hold_reason' => null,
                'due_date' => Carbon::now()->subDays(20)->toDateString(), // past grace
                'card_no' => 'ZK-CRD-8803',
                'biometric_enrolled' => true,
                'biometric_enrolled_at' => now()->subMonths(6),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 4,
                'reg_no' => 'MNP/BA/2023/078',
                'first_name' => 'Mercy',
                'last_name' => 'Kathure',
                'email' => 'mkathure@student.mnp.ac.ke',
                'phone' => '+254711100204',
                'national_id' => '36918234',
                'category' => 'student',
                'department' => 'Business Studies',
                'course' => 'Diploma in Business Administration',
                'enrolment_status' => 'SUSPENDED',
                'fee_balance' => 0.00,
                'allowed_balance' => 0.00,
                'has_hold' => false,
                'hold_reason' => 'Disciplinary committee pending review',
                'due_date' => null,
                'card_no' => 'ZK-CRD-8804',
                'biometric_enrolled' => true,
                'biometric_enrolled_at' => now()->subYear(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 5,
                'reg_no' => 'MNP/IT/2024/089',
                'first_name' => 'Kevin',
                'last_name' => 'Kithinji',
                'email' => 'kkithinji@student.mnp.ac.ke',
                'phone' => '+254711100205',
                'national_id' => '38491099',
                'category' => 'student',
                'department' => 'Computer Studies',
                'course' => 'Diploma in Cyber Security',
                'enrolment_status' => 'ACTIVE',
                'fee_balance' => 1200.00,
                'allowed_balance' => 2000.00,
                'has_hold' => true,
                'hold_reason' => 'Library Equipment Replacement Due (Laptop Loan)',
                'due_date' => Carbon::now()->addDays(5)->toDateString(),
                'card_no' => 'ZK-CRD-8805',
                'biometric_enrolled' => true,
                'biometric_enrolled_at' => now()->subMonths(3),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 6,
                'reg_no' => 'MNP/AG/2023/034',
                'first_name' => 'Cynthia',
                'last_name' => 'Gakii',
                'email' => 'cgakii@student.mnp.ac.ke',
                'phone' => '+254711100206',
                'national_id' => '39812734',
                'category' => 'student',
                'department' => 'Agriculture & Environmental',
                'course' => 'Diploma in Sustainable Agriculture',
                'enrolment_status' => 'ACTIVE',
                'fee_balance' => 21000.00,
                'allowed_balance' => 0.00,
                'has_hold' => false,
                'hold_reason' => null,
                'due_date' => Carbon::now()->subDays(15)->toDateString(),
                'card_no' => 'ZK-CRD-8806',
                'biometric_enrolled' => true,
                'biometric_enrolled_at' => now()->subMonths(4),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 7,
                'reg_no' => 'MNP/STF/1042',
                'first_name' => 'Dr. James',
                'last_name' => 'Kirimi',
                'email' => 'jkirimi@staff.mnp.ac.ke',
                'phone' => '+254722889900',
                'national_id' => '22918234',
                'category' => 'staff',
                'department' => 'Engineering Faculty',
                'course' => 'Senior Lecturer & Head of Department',
                'enrolment_status' => 'ACTIVE',
                'fee_balance' => 0.00,
                'allowed_balance' => 0.00,
                'has_hold' => false,
                'hold_reason' => null,
                'due_date' => null,
                'card_no' => 'ZK-CRD-STF-01',
                'biometric_enrolled' => true,
                'biometric_enrolled_at' => now()->subYears(2),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        ];

        if (DB::table('erp_persons')->count() === 0) {
            DB::table('erp_persons')->insert($persons);
        }

        $studentGroup = DB::table('member_groups')->where('type', 'student')->first();
        if ($studentGroup) {
            DB::table('erp_persons')->where('category', 'student')->whereNull('group_id')->update(['group_id' => $studentGroup->id]);
        }
        $staffGroup = DB::table('member_groups')->where('type', 'staff')->first();
        if ($staffGroup) {
            DB::table('erp_persons')->where('category', 'staff')->whereNull('group_id')->update(['group_id' => $staffGroup->id]);
        }

        // 5. Seed Overrides (One approved override for Cynthia Gakii for exams)
        if (DB::table('access_override')->count() === 0) {
            DB::table('access_override')->insert([
                'erp_person_id' => 6, // Cynthia Gakii
                'requested_by' => 5,  // Security Officer
                'approved_by' => 3,   // Finance Bursar
                'reason' => 'Granted temporary exam clearance clearance voucher approved by Principal',
                'valid_from' => Carbon::now()->subDays(1)->startOfDay(),
                'valid_to' => Carbon::now()->addDays(5)->endOfDay(),
                'status' => 'APPROVED',
                'approval_notes' => 'Authorized per bursar memo MNP/FIN/2026/11',
                'created_at' => now()->subDays(1),
                'updated_at' => now()->subDays(1),
            ]);
        }

        // 6. Seed Access Person Map
        $maps = [
            ['erp_person_id' => 1, 'zk_person_id' => 'ZK_P_001', 'stack_type' => 'zkbio', 'last_state' => 'ALLOWED', 'last_synced_at' => now()->subMinutes(30), 'last_error' => null],
            ['erp_person_id' => 2, 'zk_person_id' => 'ZK_P_002', 'stack_type' => 'zkbio', 'last_state' => 'ALLOWED', 'last_synced_at' => now()->subMinutes(30), 'last_error' => null],
            ['erp_person_id' => 3, 'zk_person_id' => 'ZK_P_003', 'stack_type' => 'zkbio', 'last_state' => 'BLOCKED', 'last_synced_at' => now()->subMinutes(30), 'last_error' => 'Removed from ACTIVE-GATE level due to fee balance'],
            ['erp_person_id' => 4, 'zk_person_id' => 'ZK_P_004', 'stack_type' => 'zkbio', 'last_state' => 'BLOCKED', 'last_synced_at' => now()->subMinutes(30), 'last_error' => 'Enrolment inactive (SUSPENDED)'],
            ['erp_person_id' => 5, 'zk_person_id' => 'ZK_P_005', 'stack_type' => 'zkbio', 'last_state' => 'BLOCKED', 'last_synced_at' => now()->subMinutes(30), 'last_error' => 'Account hold active'],
            ['erp_person_id' => 6, 'zk_person_id' => 'ZK_P_006', 'stack_type' => 'zkbio', 'last_state' => 'ALLOWED', 'last_synced_at' => now()->subMinutes(30), 'last_error' => null],
            ['erp_person_id' => 7, 'zk_person_id' => 'ZK_P_007', 'stack_type' => 'zkbio', 'last_state' => 'ALLOWED', 'last_synced_at' => now()->subMinutes(30), 'last_error' => null],
        ];
        foreach ($maps as &$m) {
            $m['created_at'] = now();
            $m['updated_at'] = now();
        }
        if (DB::table('access_person_map')->count() === 0) {
            DB::table('access_person_map')->insert($maps);
        }

        // 7. Seed Initial Decisions
        $decisions = [
            ['erp_person_id' => 1, 'decision' => 'ALLOW', 'reason_code' => 'OK', 'source' => 'NIGHTLY_SYNC', 'details' => 'Full fee cleared, active enrolment', 'decided_at' => now()->subHours(10)],
            ['erp_person_id' => 2, 'decision' => 'ALLOW', 'reason_code' => 'OK', 'source' => 'NIGHTLY_SYNC', 'details' => 'Balance KES 3,500 within allowed limit KES 5,000', 'decided_at' => now()->subHours(10)],
            ['erp_person_id' => 3, 'decision' => 'BLOCK', 'reason_code' => 'FEE_BALANCE', 'source' => 'NIGHTLY_SYNC', 'details' => 'Fee balance KES 28,500 exceeds grace period (due 20 days ago)', 'decided_at' => now()->subHours(10)],
            ['erp_person_id' => 4, 'decision' => 'BLOCK', 'reason_code' => 'ENROLMENT_INACTIVE', 'source' => 'NIGHTLY_SYNC', 'details' => 'Student enrolment status is SUSPENDED', 'decided_at' => now()->subHours(10)],
            ['erp_person_id' => 5, 'decision' => 'BLOCK', 'reason_code' => 'HOLD', 'source' => 'NIGHTLY_SYNC', 'details' => 'Active hold: Library Equipment Replacement Due', 'decided_at' => now()->subHours(10)],
            ['erp_person_id' => 6, 'decision' => 'ALLOW', 'reason_code' => 'OVERRIDE', 'source' => 'EVENT_HOOK', 'details' => 'Active override approved by Bursar valid until ' . Carbon::now()->addDays(5)->toDateString(), 'decided_at' => now()->subDays(1)],
            ['erp_person_id' => 7, 'decision' => 'ALLOW', 'reason_code' => 'OK', 'source' => 'NIGHTLY_SYNC', 'details' => 'Staff access active', 'decided_at' => now()->subHours(10)],
        ];
        foreach ($decisions as &$d) {
            $d['created_at'] = now();
            $d['updated_at'] = now();
        }
        if (DB::table('access_decision')->count() === 0) {
            DB::table('access_decision')->insert($decisions);
        }

        // 8. Seed Recent Transactions
        $transactions = [
            [
                'erp_person_id' => 1,
                'device_id' => 1,
                'event_time' => now()->subMinutes(15),
                'direction' => 'IN',
                'result' => 'GRANTED',
                'verify_type' => 'FINGERPRINT',
                'reason' => 'Access authorized',
                'raw' => json_encode(['score' => 98, 'turnstile' => '01-A']),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'erp_person_id' => 7,
                'device_id' => 1,
                'event_time' => now()->subMinutes(25),
                'direction' => 'IN',
                'result' => 'GRANTED',
                'verify_type' => 'CARD',
                'reason' => 'Staff card verified',
                'raw' => json_encode(['card' => 'ZK-CRD-STF-01']),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'erp_person_id' => 3,
                'device_id' => 2,
                'event_time' => now()->subMinutes(40),
                'direction' => 'IN',
                'result' => 'DENIED',
                'verify_type' => 'FINGERPRINT',
                'reason' => 'Turnstile locked - Blocked by ERP policy (FEE_BALANCE)',
                'raw' => json_encode(['zk_code' => 403, 'reason' => 'FEE_BALANCE']),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'erp_person_id' => 6,
                'device_id' => 1,
                'event_time' => now()->subHours(1),
                'direction' => 'IN',
                'result' => 'GRANTED',
                'verify_type' => 'FINGERPRINT',
                'reason' => 'Granted via active Bursar override',
                'raw' => json_encode(['override_id' => 1]),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];
        if (DB::table('access_transaction')->count() === 0) {
            DB::table('access_transaction')->insert($transactions);
        }

        // 9. Seed Audit Log
        if (DB::table('access_audit_log')->count() === 0) {
            DB::table('access_audit_log')->insert([
                [
                    'actor_id' => 1,
                    'actor_name' => 'System Super Admin',
                    'action' => 'SETTING_UPDATE',
                    'target' => 'access_settings',
                    'before' => json_encode(['dry_run' => true]),
                    'after' => json_encode(['dry_run' => false]),
                    'ip' => '127.0.0.1',
                    'created_at' => now()->subDays(2),
                    'updated_at' => now()->subDays(2),
                ],
                [
                    'actor_id' => 3,
                    'actor_name' => 'Agnes Muthoni (Finance Bursar)',
                    'action' => 'OVERRIDE_APPROVED',
                    'target' => 'MNP/AG/2023/034 (Cynthia Gakii)',
                    'before' => json_encode(['status' => 'PENDING']),
                    'after' => json_encode(['status' => 'APPROVED', 'valid_to' => Carbon::now()->addDays(5)->toDateString()]),
                    'ip' => '127.0.0.1',
                    'created_at' => now()->subDays(1),
                    'updated_at' => now()->subDays(1),
                ]
            ]);
        }
    }
}
