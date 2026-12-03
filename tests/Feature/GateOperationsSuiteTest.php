<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\ErpPerson;
use App\Models\AccessDevice;
use App\Models\AccessTransaction;
use App\Models\AccessAuditLog;
use App\Models\GateVisitor;
use App\Models\GateIncident;
use Illuminate\Support\Facades\Cache;

class GateOperationsSuiteTest extends TestCase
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
                'role' => 'super_admin',
                'status' => 'ACTIVE',
            ]
        );
    }

    /**
     * Phase 1: Test Command Centre Dashboard Rendering
     */
    public function test_command_centre_renders_elements_matching_mockup()
    {
        $response = $this->actingAs($this->superadmin)->get('/dashboard');
        $response->assertStatus(200);

        // Sidebar Navigation
        $response->assertSee('Gate Operations');
        $response->assertSee('Command Centre');
        $response->assertSee('Live Access Monitoring');
        $response->assertSee('Turnstile & Door Control', false);
        $response->assertSee('Access Verification');
        $response->assertSee('Visitor Access');
        $response->assertSee('Alerts & Incidents', false);
        $response->assertSee('Scanner Simulator');

        // Hero Banner
        $response->assertSee('Gate Command Centre');
        $response->assertSee('LIVE');
        $response->assertSee('Monitor access activity, devstile status and gate operations in real time.');

        // 4 KPI Cards
        $response->assertSee('Entries Today');
        $response->assertSee('Exits Today');
        $response->assertSee('Access Denied');
        $response->assertSee('Online Devices');

        // Main Feed Tabs
        $response->assertSee('Live Access Feed');
        $response->assertSee('Connected Turnstiles');

        // 6 Quick Action Cards
        $response->assertSee('Verify Access');
        $response->assertSee('Register Visitor');
        $response->assertSee('Control Gates');
        $response->assertSee('Manage Access');
        $response->assertSee('Incident Report');
        $response->assertSee('Access Reports');
    }

    /**
     * Phase 1: Test Live Access Feed JSON API
     */
    public function test_live_gate_feed_endpoint_returns_telemetry()
    {
        $response = $this->actingAs($this->superadmin)->getJson('/dashboard/gates/live-feed');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'transactions',
            'entries_today',
            'exits_today',
            'denied_today',
            'online_devices',
            'total_devices',
            'occupancy',
            'max_occupancy',
        ]);
    }

    /**
     * Phase 1: Test Credential Verification API
     */
    public function test_verify_credential_returns_status_and_policy_decision()
    {
        $person = ErpPerson::first();
        if (!$person) {
            $person = ErpPerson::create([
                'reg_no' => 'TEST/GATE/001',
                'first_name' => 'Test',
                'last_name' => 'Student',
                'email' => 'test@optigate.mnp.ac.ke',
                'category' => 'student',
                'enrolment_status' => 'ACTIVE',
                'fee_balance' => 0.00,
            ]);
        }

        $response = $this->actingAs($this->superadmin)->getJson('/dashboard/gates/verify-credential?query=' . urlencode($person->reg_no));
        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'found' => true,
        ]);
        $response->assertJsonPath('person.reg_no', $person->reg_no);
    }

    /**
     * Phase 1: Test Scanner Simulator
     */
    public function test_turnstile_scanner_simulator_evaluates_scan()
    {
        $person = ErpPerson::first();
        if (!$person) {
            $person = ErpPerson::create([
                'reg_no' => 'TEST/SIM/001',
                'first_name' => 'Simulator',
                'last_name' => 'Member',
                'email' => 'sim@optigate.mnp.ac.ke',
                'category' => 'student',
                'enrolment_status' => 'ACTIVE',
                'fee_balance' => 0.00,
            ]);
        }

        $response = $this->actingAs($this->superadmin)->postJson('/dashboard/scan-turnstile', [
            'identifier' => $person->reg_no,
            'direction' => 'IN',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'result',
            'reason_code',
            'reason',
            'person_name',
            'reg_no',
            'device',
            'time',
        ]);
    }

    /**
     * Phase 2: Remote Gate Control (Emergency Evacuation & Lockdown)
     */
    public function test_remote_gate_control_executes_actions_and_logs_audit()
    {
        // Evacuation Open All
        $response = $this->actingAs($this->superadmin)->postJson('/dashboard/gates/remote-control', [
            'action' => 'evacuation_open_all',
        ]);
        $response->assertStatus(200);
        $response->assertJson(['success' => true, 'mode' => 'EVACUATION']);

        // Global Lockdown
        $response = $this->actingAs($this->superadmin)->postJson('/dashboard/gates/remote-control', [
            'action' => 'global_lockdown',
        ]);
        $response->assertStatus(200);
        $response->assertJson(['success' => true, 'mode' => 'LOCKDOWN']);

        // Pulse Unlock
        $response = $this->actingAs($this->superadmin)->postJson('/dashboard/gates/remote-control', [
            'action' => 'pulse_unlock',
            'device_id' => 1,
        ]);
        $response->assertStatus(200);
        $response->assertJson(['success' => true, 'action' => 'pulse_unlock']);

        // Restore Normal
        $response = $this->actingAs($this->superadmin)->postJson('/dashboard/gates/remote-control', [
            'action' => 'restore_normal',
        ]);
        $response->assertStatus(200);
        $response->assertJson(['success' => true, 'mode' => 'NORMAL']);

        $this->assertDatabaseHas('access_audit_log', ['action' => 'GATE_GLOBAL_LOCKDOWN']);
    }

    /**
     * Phase 2: Visitor Registration & Checkout
     */
    public function test_visitor_registration_and_checkout_workflow()
    {
        $response = $this->actingAs($this->superadmin)->postJson('/dashboard/visitors/register', [
            'name' => 'Governor Kawira Mwangaza',
            'id_number' => '12345678',
            'phone' => '+254700112233',
            'organization' => 'County Government',
            'host_name' => 'Principal',
            'purpose' => 'TVET Bursary Commissioning',
            'valid_hours' => 6,
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        $visitorId = $response->json('visitor.id');

        $this->assertDatabaseHas('gate_visitors', [
            'id' => $visitorId,
            'name' => 'Governor Kawira Mwangaza',
            'status' => 'CHECKED_IN',
        ]);

        // Checkout
        $checkoutResponse = $this->actingAs($this->superadmin)->postJson("/dashboard/visitors/{$visitorId}/checkout");
        $checkoutResponse->assertStatus(200);
        $checkoutResponse->assertJson(['success' => true]);

        $this->assertDatabaseHas('gate_visitors', [
            'id' => $visitorId,
            'status' => 'CHECKED_OUT',
        ]);
    }

    /**
     * Phase 2: Security Incident Reporting & Resolution
     */
    public function test_security_incident_reporting_and_resolution()
    {
        $response = $this->actingAs($this->superadmin)->postJson('/dashboard/incidents/report', [
            'title' => 'Tailgating attempt at East Barrier',
            'incident_type' => 'TAILGATING',
            'severity' => 'HIGH',
            'gate_name' => 'East Gate Pedestrian Barrier',
            'description' => 'Unidentified individual attempted to bypass turnstile without card tap.',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        $incidentId = $response->json('incident.id');

        $this->assertDatabaseHas('gate_incidents', [
            'id' => $incidentId,
            'title' => 'Tailgating attempt at East Barrier',
            'status' => 'OPEN',
        ]);

        // Resolve Incident
        $resolveResponse = $this->actingAs($this->superadmin)->postJson("/dashboard/incidents/{$incidentId}/resolve");
        $resolveResponse->assertStatus(200);
        $resolveResponse->assertJson(['success' => true]);

        $this->assertDatabaseHas('gate_incidents', [
            'id' => $incidentId,
            'status' => 'RESOLVED',
        ]);
    }

    /**
     * Phase 2: Anti-Passback Rule Enforcement & Toggle
     */
    public function test_anti_passback_toggle_and_enforcement()
    {
        // Toggle Anti-passback
        $response = $this->actingAs($this->superadmin)->postJson('/dashboard/gates/anti-passback/toggle');
        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        // Ensure enabled
        Cache::put('anti_passback_enabled', true);

        $person = ErpPerson::first();
        if (!$person) {
            $person = ErpPerson::create([
                'reg_no' => 'TEST/APB/001',
                'first_name' => 'Passback',
                'last_name' => 'Tester',
                'email' => 'apb@optigate.mnp.ac.ke',
                'category' => 'student',
                'enrolment_status' => 'ACTIVE',
                'fee_balance' => 0.00,
            ]);
        }

        // First scan IN - Allowed
        AccessTransaction::create([
            'erp_person_id' => $person->id,
            'event_time' => now(),
            'direction' => 'IN',
            'result' => 'GRANTED',
        ]);

        // Immediate second scan IN with Anti-Passback enabled -> Denied
        $scanResponse = $this->actingAs($this->superadmin)->postJson('/dashboard/scan-turnstile', [
            'identifier' => $person->reg_no,
            'direction' => 'IN',
        ]);

        $scanResponse->assertStatus(200);
        $scanResponse->assertJson([
            'result' => 'DENIED',
            'reason_code' => 'ANTI_PASSBACK',
        ]);
    }

    /**
     * Phase 3: Advanced Intelligence Elements Render
     */
    public function test_advanced_intelligence_and_occupancy_widgets_render()
    {
        $response = $this->actingAs($this->superadmin)->get('/dashboard');
        $response->assertStatus(200);

        // Occupancy & Peak Flow
        $response->assertSee('Live Campus Occupancy');
        $response->assertSee('Traffic & Peak-Hour Flow', false);
        $response->assertSee('Device Diagnostics & Uptime', false);
        $response->assertSee('Operating Hours & Curfew Rules', false);
    }

    /**
     * Test Pull Connected Devices Endpoint
     */
    public function test_pull_connected_devices_endpoint_returns_json_and_gadgets()
    {
        $response = $this->actingAs($this->superadmin)->postJson('/dashboard/gates/devices/pull');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'pulled_count',
            'total_devices',
            'target_url',
            'stack',
            'message',
            'devices',
        ]);
    }
}
