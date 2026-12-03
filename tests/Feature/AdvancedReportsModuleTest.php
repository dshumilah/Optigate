<?php

namespace Tests\Feature;

use App\Models\AccessAuditLog;
use App\Models\AccessDecision;
use App\Models\AccessDevice;
use App\Models\AccessOverride;
use App\Models\AccessTransaction;
use App\Models\ErpPerson;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdvancedReportsModuleTest extends TestCase
{
    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::firstOrCreate(
            ['email' => 'superadmin.reports@merunationalpoly.ac.ke'],
            [
                'name' => 'Report Super Admin',
                'password' => bcrypt('secret123'),
                'role' => 'super_admin'
            ]
        );
    }

    /** @test */
    public function reports_endpoints_require_authentication(): void
    {
        $response = $this->postJson(route('dashboard.reports.generate'), [
            'report_type' => 'access_transactions'
        ]);
        $response->assertStatus(401);

        $exportResponse = $this->get(route('dashboard.reports.export', [
            'report_type' => 'access_transactions'
        ]));
        $exportResponse->assertRedirect(route('login'));
    }

    /** @test */
    public function it_generates_access_transactions_report(): void
    {
        $this->actingAs($this->user);

        // Seed an access transaction
        $device = AccessDevice::firstOrCreate(
            ['device_identifier' => 'DEV_REP_01'],
            ['name' => 'Main Gate Turnstile A', 'ip_address' => '192.168.1.101', 'is_online' => true]
        );

        AccessTransaction::create([
            'access_device_id' => $device->id,
            'direction' => 'IN',
            'result' => 'GRANTED',
            'reason' => 'Access authorized by policy',
            'event_time' => now()
        ]);

        $response = $this->postJson(route('dashboard.reports.generate'), [
            'report_type' => 'access_transactions',
            'date_preset' => 'today'
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'meta' => ['report_type', 'title', 'period_label', 'generated_at'],
            'kpis',
            'columns',
            'data',
            'pagination' => ['total', 'page', 'per_page', 'total_pages']
        ]);

        $this->assertEquals('access_transactions', $response->json('meta.report_type'));
    }

    /** @test */
    public function it_generates_access_denials_report(): void
    {
        $this->actingAs($this->user);

        $person = ErpPerson::firstOrCreate(
            ['reg_no' => 'TEST/DENIED/001'],
            ['first_name' => 'Denied', 'last_name' => 'Student', 'fee_balance' => 45000, 'category' => 'STUDENT', 'status' => 'ACTIVE']
        );

        AccessDecision::create([
            'erp_person_id' => $person->id,
            'decision' => 'DENIED',
            'reason_code' => 'FEE_ARREARS',
            'source' => 'GATE_CONTROLLER',
            'details' => 'High fee arrears balance exceeding limit',
            'decided_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->postJson(route('dashboard.reports.generate'), [
            'report_type' => 'access_denials',
            'date_preset' => 'last_7_days'
        ]);

        $response->assertStatus(200);
        $this->assertEquals('access_denials', $response->json('meta.report_type'));
        $this->assertNotEmpty($response->json('columns'));
    }

    /** @test */
    public function it_generates_gate_overrides_report(): void
    {
        $this->actingAs($this->user);

        $person = ErpPerson::firstOrCreate(
            ['reg_no' => 'TEST/OVERRIDE/001'],
            ['first_name' => 'Override', 'last_name' => 'Student', 'category' => 'STUDENT', 'status' => 'ACTIVE']
        );

        AccessOverride::create([
            'erp_person_id' => $person->id,
            'requested_by' => $this->user->id,
            'approved_by' => $this->user->id,
            'reason' => 'Emergency access granted for contractor',
            'valid_from' => now()->subHour(),
            'valid_to' => now()->addHours(3),
            'status' => 'APPROVED',
            'is_active' => true,
        ]);

        $response = $this->postJson(route('dashboard.reports.generate'), [
            'report_type' => 'gate_overrides',
            'date_preset' => 'last_7_days'
        ]);

        $response->assertStatus(200);
        $this->assertEquals('gate_overrides', $response->json('meta.report_type'));
    }

    /** @test */
    public function it_generates_financial_compliance_report(): void
    {
        $this->actingAs($this->user);

        $response = $this->postJson(route('dashboard.reports.generate'), [
            'report_type' => 'financial_compliance',
            'date_preset' => 'this_month'
        ]);

        $response->assertStatus(200);
        $this->assertEquals('financial_compliance', $response->json('meta.report_type'));
    }

    /** @test */
    public function it_generates_campus_presence_report(): void
    {
        $this->actingAs($this->user);

        $response = $this->postJson(route('dashboard.reports.generate'), [
            'report_type' => 'campus_presence',
            'date_preset' => 'today'
        ]);

        $response->assertStatus(200);
        $this->assertEquals('campus_presence', $response->json('meta.report_type'));
    }

    /** @test */
    public function it_generates_audit_trail_report(): void
    {
        $this->actingAs($this->user);

        AccessAuditLog::create([
            'user_id' => $this->user->id,
            'action' => 'REPORT_MODULE_TEST',
            'details' => json_encode(['test' => true]),
            'ip_address' => '127.0.0.1'
        ]);

        $response = $this->postJson(route('dashboard.reports.generate'), [
            'report_type' => 'audit_trail',
            'date_preset' => 'today'
        ]);

        $response->assertStatus(200);
        $this->assertEquals('audit_trail', $response->json('meta.report_type'));
    }

    /** @test */
    public function it_exports_report_as_csv_stream(): void
    {
        $this->actingAs($this->user);

        $response = $this->get(route('dashboard.reports.export', [
            'report_type' => 'access_transactions',
            'date_preset' => 'last_7_days'
        ]));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertTrue(str_contains($response->headers->get('Content-Disposition'), 'attachment; filename="optigate_access_transactions_'));
    }
}
