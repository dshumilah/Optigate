<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\ErpPerson;
use App\Models\GatePolicy;
use App\Models\AccessSettings;
use App\Services\AccessPolicyEngine;
use Carbon\Carbon;

class GatePolicyModuleTest extends TestCase
{
    protected User $superadmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superadmin = User::firstOrCreate(
            ['email' => 'superadmin@optigate.mnp.ac.ke'],
            [
                'name' => 'System SuperAdmin',
                'password' => bcrypt('Admin@2026!'),
                'role' => 'SUPER_ADMIN',
                'status' => 'ACTIVE',
            ]
        );

        GatePolicy::getActivePolicy();
    }

    public function test_policy_management_tab_renders_controls_matching_mockup()
    {
        $response = $this->actingAs($this->superadmin)->get('/dashboard#policies');
        $response->assertStatus(200);

        // Header and Title
        $response->assertSee('Settings');
        $response->assertSee('Configure system policies, access rules and integrations');
        $response->assertSee('Access Control');

        // Card 1: Who This Applies To
        $response->assertSee('Who This Applies To');
        $response->assertSee('Only people in these classes are checked at the gate.');
        $response->assertSee('Class Status / Valid Statuses');
        $response->assertSee('Select all');
        $response->assertSee('Clear');
        $response->assertSee('Active');
        $response->assertSee('Attachment');
        $response->assertSee('Class Cohort Scope');
        $response->assertSee('Student Type');
        $response->assertSee('Residence (Boarder / Commuter)');

        // Card 2: Fee Policy
        $response->assertSee('Fee Policy');
        $response->assertSee('Where the fee rules come from.');
        $response->assertSee('Use ERP Fee Policy');
        $response->assertSee('Use OptiGate Overall Policy');
        $response->assertSee('Policy Type');

        // Card 3: Rules
        $response->assertSee('Rules');
        $response->assertSee('Student Balance (KES)');
        $response->assertSee('Student Must Report');

        // Card 4: Impact Preview
        $response->assertSee('Impact Preview');
        $response->assertSee('Would be blocked');
        $response->assertSee('Would be unblocked');

        // Card 5: Test a Person
        $response->assertSee('Test a Person');
        $response->assertSee('Check how the policy applies to a specific student.');
        $response->assertSee('Check Status');

        // Bottom action buttons
        $response->assertSee('Reset');
        $response->assertSee('Save Changes');
    }

    public function test_can_save_gate_policy_configuration()
    {
        $payload = [
            'class_types' => ['Regular Students Sep 2026', 'Regular Students May 2026'],
            'class_status' => 'ACTIVE',
            'student_type' => 'REGULAR',
            'residence_type' => 'ALL',
            'fee_policy_source' => 'OPTIGATE',
            'policy_type' => 'STUDENT_REPORTING',
            'balance_threshold' => 1500.50,
            'require_student_reported' => 1,
            'grace_days' => 10,
        ];

        $response = $this->actingAs($this->superadmin)->postJson('/dashboard/policies/save', $payload);
        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('policy.fee_policy_source', 'OPTIGATE');
        $response->assertJsonPath('policy.balance_threshold', 1500.50);
        $response->assertJsonPath('policy.student_type', 'REGULAR');
        $response->assertJsonPath('policy.require_student_reported', true);

        $policy = GatePolicy::getActivePolicy();
        $this->assertEquals('OPTIGATE', $policy->fee_policy_source);
        $this->assertEquals(1500.50, (float) $policy->balance_threshold);
    }

    public function test_can_reset_gate_policy_to_defaults()
    {
        $response = $this->actingAs($this->superadmin)->postJson('/dashboard/policies/reset');
        $response->assertStatus(200);
        $response->assertJsonPath('success', true);

        $policy = GatePolicy::getActivePolicy();
        $this->assertEquals('ERP', $policy->fee_policy_source);
        $this->assertEquals(0.00, (float) $policy->balance_threshold);
        $this->assertEquals('ACTIVE', $policy->class_status);
        $this->assertTrue($policy->require_student_reported);
    }

    public function test_impact_preview_endpoint_returns_metrics()
    {
        $response = $this->actingAs($this->superadmin)->getJson('/dashboard/policies/impact-preview?balance_threshold=5000');
        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonStructure([
            'success',
            'impact' => [
                'total_students',
                'would_be_blocked',
                'would_be_unblocked',
                'balance_blocked_count',
                'not_reported_count',
            ]
        ]);
    }

    public function test_test_person_simulation_evaluates_cleared_student()
    {
        $student = ErpPerson::firstOrCreate(['reg_no' => 'MNP/CS/2024/001'], [
            'first_name' => 'Brian',
            'last_name' => 'Mwiti',
            'category' => 'student',
            'enrolment_status' => 'ACTIVE',
            'fee_balance' => 0.00,
            'allowed_balance' => 5000.00,
            'is_reported' => true,
            'student_type' => 'REGULAR',
            'residence_type' => 'COMMUTER',
        ]);

        $response = $this->actingAs($this->superadmin)->postJson('/dashboard/policies/test-person', [
            'identifier' => 'MNP/CS/2024/001',
            'fee_policy_source' => 'ERP',
            'require_student_reported' => 1,
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('decision.decision', 'ALLOW');
        $response->assertJsonPath('breakdown.reporting.passed', true);
        $response->assertJsonPath('breakdown.fee_policy.passed', true);
    }

    public function test_test_person_simulation_blocks_unreported_student_when_reporting_check_required()
    {
        $unreportedStudent = ErpPerson::updateOrCreate(['reg_no' => 'MNP/TEST/UNREPORTED/001'], [
            'first_name' => 'John',
            'last_name' => 'Unreported',
            'category' => 'student',
            'enrolment_status' => 'ACTIVE',
            'fee_balance' => 0.00,
            'allowed_balance' => 5000.00,
            'is_reported' => false,
            'student_type' => 'REGULAR',
            'residence_type' => 'COMMUTER',
        ]);

        $response = $this->actingAs($this->superadmin)->postJson('/dashboard/policies/test-person', [
            'identifier' => 'MNP/TEST/UNREPORTED/001',
            'require_student_reported' => 1,
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('decision.decision', 'BLOCK');
        $response->assertJsonPath('decision.reason_code', 'NOT_REPORTED');
        $response->assertJsonPath('breakdown.reporting.passed', false);
    }

    public function test_test_person_simulation_evaluates_optigate_fee_policy_threshold()
    {
        $feeStudent = ErpPerson::updateOrCreate(['reg_no' => 'MNP/TEST/FEE/002'], [
            'first_name' => 'Sarah',
            'last_name' => 'Owing',
            'category' => 'student',
            'enrolment_status' => 'ACTIVE',
            'fee_balance' => 12000.00,
            'allowed_balance' => 20000.00, // Allowed in ERP, but will exceed OptiGate threshold of 5,000!
            'is_reported' => true,
            'due_date' => Carbon::now()->subDays(20)->toDateString(),
        ]);

        // When tested under OptiGate policy with threshold of 5,000, 12,000 should be blocked
        $response = $this->actingAs($this->superadmin)->postJson('/dashboard/policies/test-person', [
            'identifier' => 'MNP/TEST/FEE/002',
            'fee_policy_source' => 'OPTIGATE',
            'balance_threshold' => 5000.00,
            'require_student_reported' => 0,
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('decision.decision', 'BLOCK');
        $response->assertJsonPath('decision.reason_code', 'FEE_BALANCE');
        $response->assertJsonPath('breakdown.fee_policy.passed', false);
    }

    public function test_can_prepopulate_policy_configuration_from_erp()
    {
        $response = $this->actingAs($this->superadmin)->postJson('/dashboard/policies/prepopulate-erp');
        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('erp_fee_policy.fee_policy_source', 'ERP');
        $response->assertJsonStructure([
            'success',
            'base_url',
            'active_session',
            'classes',
            'selected_classes',
            'class_statuses',
            'student_types',
            'residence_types',
            'erp_fee_policy',
            'impact',
        ]);
    }

    public function test_can_prepopulate_class_status_using_erp_endpoint()
    {
        $response = $this->actingAs($this->superadmin)->postJson('/dashboard/policies/prepopulate-class-status', [
            'status' => 'ACTIVE',
            'update_policy' => 1,
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('selected_status', 'ACTIVE');
        $response->assertJsonStructure([
            'success',
            'endpoint',
            'class_statuses',
            'selected_status',
            'classes',
        ]);
        $this->assertContains('ACTIVE', $response->json('class_statuses'));
        $this->assertStringContainsString('/api/student/byclassstatus', $response->json('endpoint'));
    }

    public function test_member_check_status_returns_reason_when_granted_and_feedback_when_blocked()
    {
        // 1. Cleared Member -> ALLOW with grant_reason
        $cleared = ErpPerson::firstOrCreate(['reg_no' => 'MNP/CS/2024/001'], [
            'first_name' => 'Brian',
            'last_name' => 'Mwiti',
            'category' => 'student',
            'enrolment_status' => 'ACTIVE',
            'fee_balance' => 0.00,
            'allowed_balance' => 5000.00,
            'is_reported' => true,
        ]);

        $res1 = $this->actingAs($this->superadmin)->getJson("/dashboard/members/{$cleared->id}/check-status");
        $res1->assertStatus(200);
        $res1->assertJsonPath('success', true);
        $res1->assertJsonPath('is_granted', true);
        $res1->assertJsonPath('status', 'ALLOW');
        $this->assertNotEmpty($res1->json('grant_reason'));
        $this->assertNull($res1->json('denial_reason'));

        // 2. Blocked Member due to fee arrears -> BLOCK with denial_reason / feedback
        $blocked = ErpPerson::updateOrCreate(['reg_no' => 'MNP/ME/2023/112'], [
            'first_name' => 'Dennis',
            'last_name' => 'Mutwiri',
            'category' => 'student',
            'enrolment_status' => 'ACTIVE',
            'fee_balance' => 28500.00,
            'allowed_balance' => 2000.00,
            'is_reported' => true,
            'due_date' => Carbon::now()->subDays(20)->toDateString(),
        ]);

        $res2 = $this->actingAs($this->superadmin)->getJson("/dashboard/members/{$blocked->id}/check-status");
        $res2->assertStatus(200);
        $res2->assertJsonPath('success', true);
        $res2->assertJsonPath('is_granted', false);
        $res2->assertJsonPath('status', 'BLOCK');
        $this->assertNotEmpty($res2->json('denial_reason'));
        $this->assertStringContainsString('FEE_BALANCE', $res2->json('reason_code'));
        $this->assertStringContainsString('exceeds allowed limit', $res2->json('feedback'));
    }

    public function test_student_aelf_12304_26m_fails_gate_policy_when_not_reported()
    {
        $policy = GatePolicy::getActivePolicy();
        $policy->update([
            'class_types' => [
                "Regular Students Sep 2026",
                "Regular Students May 2026",
                "Regular May 2026",
                "Regular Students Jan 2026",
                "Regular Students Sep 2025",
                "Regular Students May 2025",
            ],
            'class_status' => 'ACTIVE',
            'require_student_reported' => true,
            'fee_policy_source' => 'ERP',
            'balance_threshold' => 0.00,
        ]);

        $student = ErpPerson::updateOrCreate(['reg_no' => 'AELF/12304/26M'], [
            'first_name' => 'Omondi Collins',
            'last_name' => 'Odhiambo',
            'category' => 'student',
            'enrolment_status' => 'ACTIVE',
            'class_code' => 'AELF/26M/L5',
            'is_reported' => false,
            'fee_balance' => 0.00,
            'allowed_balance' => 5000.00,
            'student_type' => 'REGULAR',
            'residence_type' => 'COMMUTER',
        ]);

        // 1. Test via test-person policy simulation
        $res1 = $this->actingAs($this->superadmin)->postJson('/dashboard/policies/test-person', [
            'identifier' => 'AELF/12304/26M',
            'require_student_reported' => 1,
            'fee_policy_source' => 'ERP',
        ]);

        $res1->assertStatus(200);
        $res1->assertJsonPath('success', true);
        $res1->assertJsonPath('decision.decision', 'BLOCK');
        $res1->assertJsonPath('decision.reason_code', 'NOT_REPORTED');
        $this->assertStringContainsString('not reported', strtolower($res1->json('decision.message')));
        $this->assertFalse($res1->json('breakdown.reporting.passed'));

        // 2. Test via member check-status
        $res2 = $this->actingAs($this->superadmin)->getJson("/dashboard/members/{$student->id}/check-status");
        $res2->assertStatus(200);
        $res2->assertJsonPath('success', true);
        $res2->assertJsonPath('is_granted', false);
        $res2->assertJsonPath('status', 'BLOCK');
        $res2->assertJsonPath('reason_code', 'NOT_REPORTED');
        $this->assertNotEmpty($res2->json('denial_reason'));
        $this->assertStringContainsString('not reported', strtolower($res2->json('feedback')));
    }

    public function test_policy_management_renders_database_connected_classes_and_statuses()
    {
        // Seed real database-like classes and statuses
        ErpPerson::updateOrCreate(['reg_no' => 'TEST/L5PLUM/001'], [
            'first_name' => 'John',
            'last_name' => 'Plumber',
            'category' => 'student',
            'enrolment_status' => 'ACTIVE',
            'class_code' => 'L5PLUM2025M',
            'is_reported' => true,
        ]);
        ErpPerson::updateOrCreate(['reg_no' => 'TEST/L5PLUM/002'], [
            'first_name' => 'Jane',
            'last_name' => 'Plumber',
            'category' => 'student',
            'enrolment_status' => 'ACTIVE',
            'class_code' => 'L5PLUM2025M',
            'is_reported' => true,
        ]);
        ErpPerson::updateOrCreate(['reg_no' => 'TEST/INACT/001'], [
            'first_name' => 'Inactive',
            'last_name' => 'Student',
            'category' => 'student',
            'enrolment_status' => 'INACTIVE',
            'class_code' => 'L5EO2025M',
            'is_reported' => false,
        ]);

        $response = $this->actingAs($this->superadmin)->get('/dashboard#policies');
        $response->assertStatus(200);

        // Verify validStatuses elements and search input
        $response->assertSee('Class Status / Valid Statuses');
        $response->assertSee('id="class-filter-input"', false);
        $response->assertSee('L5PLUM2025M');
        $response->assertSee('Active');
        $response->assertSee('Attachment');
        $response->assertSee('Suspension');
        $response->assertSee('Class Cohort Scope');
    }

    public function test_prepopulate_class_status_endpoint_returns_valid_statuses_structure()
    {
        ErpPerson::updateOrCreate(['reg_no' => 'TEST/STAT/001'], [
            'first_name' => 'Active',
            'last_name' => 'Student',
            'category' => 'student',
            'enrolment_status' => 'ACTIVE',
            'is_reported' => true,
        ]);
        ErpPerson::updateOrCreate(['reg_no' => 'TEST/STAT/002'], [
            'first_name' => 'Attachment',
            'last_name' => 'Student',
            'category' => 'student',
            'enrolment_status' => 'ATTACHMENT',
            'is_reported' => true,
        ]);
        ErpPerson::updateOrCreate(['reg_no' => 'TEST/STAT/003'], [
            'first_name' => 'Suspension',
            'last_name' => 'Student',
            'category' => 'student',
            'enrolment_status' => 'SUSPENSION',
            'is_reported' => false,
        ]);

        $response = $this->actingAs($this->superadmin)->postJson('/dashboard/policies/prepopulate-class-status', [
            'status' => 'ACTIVE',
            'update_policy' => 1,
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonStructure([
            'success',
            'endpoint',
            'class_statuses',
            'valid_statuses' => [
                '*' => ['id', 'name', 'status', 'count']
            ],
            'selected_status',
            'classes',
        ]);

        $validStatuses = collect($response->json('valid_statuses'));
        $this->assertNotNull($validStatuses->firstWhere('id', 24));
        $this->assertEquals('Active', $validStatuses->firstWhere('id', 24)['name']);
        $this->assertNotNull($validStatuses->firstWhere('id', 25));
        $this->assertEquals('Attachment', $validStatuses->firstWhere('id', 25)['name']);
        $this->assertNotNull($validStatuses->firstWhere('id', 1027));
        $this->assertEquals('Suspension', $validStatuses->firstWhere('id', 1027)['name']);
    }

    public function test_test_person_simulation_validates_and_highlights_unmet_policy_status()
    {
        $student = ErpPerson::updateOrCreate(['reg_no' => '33487'], [
            'first_name' => 'Abdirizak Hassan',
            'last_name' => 'Manur',
            'category' => 'student',
            'enrolment_status' => 'ACTIVE',
            'course' => 'DIPLOMA IN PHARMACEUTICAL TECHNOLOGY',
            'student_type' => 'REGULAR',
            'residence_type' => 'COMMUTER',
            'fee_balance' => 0.00,
            'allowed_balance' => 5000.00,
            'is_reported' => true,
        ]);

        // When policy has only 'COMPLETED' selected as allowed validStatus
        $response = $this->actingAs($this->superadmin)->postJson('/dashboard/policies/test-person', [
            'identifier' => '33487',
            'class_types' => ['COMPLETED'],
            'class_status' => 'ACTIVE',
            'fee_policy_source' => 'ERP',
            'require_student_reported' => 1,
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('decision.decision', 'BLOCK');
        $response->assertJsonPath('decision.reason_code', 'STATUS_DISQUALIFIED');
        $this->assertStringContainsString('COMPLETED', $response->json('decision.message'));

        // Highlights that class status failed while reporting and fees passed
        $response->assertJsonPath('breakdown.reporting.passed', true);
        $response->assertJsonPath('breakdown.fee_policy.passed', true);
        $response->assertJsonPath('breakdown.class_status.passed', false);
        $this->assertStringContainsString('COMPLETED', $response->json('breakdown.class_status.message'));
    }
}
