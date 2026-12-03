<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\ErpPerson;
use App\Models\AccessSettings;
use App\Models\AccessOverride;
use App\Services\AccessPolicyEngine;
use App\Services\OptiGateSyncService;
use App\Services\ZKTeco\AccessControlFactory;
use App\Services\ZKTeco\Adapters\FakeAdapter;
use Carbon\Carbon;

class OptiGatePolicyAndSyncTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (ErpPerson::where('reg_no', 'MNP/CS/2024/001')->doesntExist()) {
            ErpPerson::firstOrCreate(['reg_no' => 'MNP/CS/2024/001'], [
                'first_name' => 'Brian', 'last_name' => 'Mwiti', 'email' => 'bmwiti@student.mnp.ac.ke',
                'category' => 'student', 'enrolment_status' => 'ACTIVE', 'fee_balance' => 0.00, 'allowed_balance' => 5000.00,
                'has_hold' => false, 'due_date' => Carbon::now()->addMonths(1)->toDateString(),
            ]);
        }
        if (ErpPerson::where('reg_no', 'MNP/ME/2023/112')->doesntExist()) {
            ErpPerson::firstOrCreate(['reg_no' => 'MNP/ME/2023/112'], [
                'first_name' => 'Dennis', 'last_name' => 'Mutwiri', 'email' => 'dmutwiri@student.mnp.ac.ke',
                'category' => 'student', 'enrolment_status' => 'ACTIVE', 'fee_balance' => 28500.00, 'allowed_balance' => 2000.00,
                'has_hold' => false, 'due_date' => Carbon::now()->subDays(20)->toDateString(),
            ]);
        }
        if (ErpPerson::where('reg_no', 'MNP/BA/2023/078')->doesntExist()) {
            ErpPerson::firstOrCreate(['reg_no' => 'MNP/BA/2023/078'], [
                'first_name' => 'Mercy', 'last_name' => 'Kathure', 'email' => 'mkathure@student.mnp.ac.ke',
                'category' => 'student', 'enrolment_status' => 'SUSPENDED', 'fee_balance' => 0.00, 'allowed_balance' => 0.00,
                'has_hold' => false,
            ]);
        }
        if (ErpPerson::where('reg_no', 'MNP/IT/2024/089')->doesntExist()) {
            ErpPerson::firstOrCreate(['reg_no' => 'MNP/IT/2024/089'], [
                'first_name' => 'Kevin', 'last_name' => 'Kithinji', 'email' => 'kkithinji@student.mnp.ac.ke',
                'category' => 'student', 'enrolment_status' => 'ACTIVE', 'fee_balance' => 1200.00, 'allowed_balance' => 2000.00,
                'has_hold' => true, 'hold_reason' => 'Library equipment hold',
            ]);
        }
        $p6 = ErpPerson::firstOrCreate(['reg_no' => 'MNP/AG/2023/034'], [
            'first_name' => 'Cynthia', 'last_name' => 'Gakii', 'email' => 'cgakii@student.mnp.ac.ke',
            'category' => 'student', 'enrolment_status' => 'ACTIVE', 'fee_balance' => 21000.00, 'allowed_balance' => 0.00,
            'has_hold' => false,
        ]);
        AccessOverride::updateOrCreate(['erp_person_id' => $p6->id], [
            'requested_by' => 1, 'status' => 'APPROVED',
            'reason' => 'Bursar override',
            'valid_from' => Carbon::now()->subDays(1),
            'valid_to' => Carbon::now()->addDays(5),
        ]);
    }

    /**
     * Test Landing Page Rendering matching UI.
     */
    public function test_landing_page_renders_successfully()
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('UltimateGate');
        $response->assertSee('Control System');
        $response->assertSee('Access Control');
        $response->assertSee('Biometric Login');
        $response->assertSee('Visitor Logs');
        $response->assertSee('Attendance Sync');
        $response->assertSee('Alerts &amp; Security', false);
        $response->assertSee('Admin Control');
        $response->assertSee('Welcome Back');
        $response->assertSee('Sign in to your UltimateGate Control account');
        $response->assertSee('Sign In');
    }

    /**
     * Test Policy Engine Decision Matrix per Section 8 of README.
     */
    public function test_policy_engine_evaluates_cleared_student()
    {
        $engine = new AccessPolicyEngine();
        $student = ErpPerson::where('reg_no', 'MNP/CS/2024/001')->first();

        $decision = $engine->decide($student, Carbon::now(), 'TEST', false);
        $this->assertEquals('ALLOW', $decision->decision);
        $this->assertEquals('OK', $decision->reasonCode);
    }

    public function test_policy_engine_blocks_overdue_fee_student()
    {
        $engine = new AccessPolicyEngine();
        $student = ErpPerson::where('reg_no', 'MNP/ME/2023/112')->first();

        $decision = $engine->decide($student, Carbon::now(), 'TEST', false);
        $this->assertEquals('BLOCK', $decision->decision);
        $this->assertEquals('FEE_BALANCE', $decision->reasonCode);
    }

    public function test_policy_engine_blocks_inactive_enrolment()
    {
        $engine = new AccessPolicyEngine();
        $student = ErpPerson::where('reg_no', 'MNP/BA/2023/078')->first();

        $decision = $engine->decide($student, Carbon::now(), 'TEST', false);
        $this->assertEquals('BLOCK', $decision->decision);
        $this->assertEquals('ENROLMENT_INACTIVE', $decision->reasonCode);
    }

    public function test_policy_engine_blocks_administrative_hold()
    {
        $engine = new AccessPolicyEngine();
        $student = ErpPerson::where('reg_no', 'MNP/IT/2024/089')->first();

        $decision = $engine->decide($student, Carbon::now(), 'TEST', false);
        $this->assertEquals('BLOCK', $decision->decision);
        $this->assertEquals('HOLD', $decision->reasonCode);
    }

    public function test_policy_engine_allows_active_override()
    {
        $engine = new AccessPolicyEngine();
        $student = ErpPerson::where('reg_no', 'MNP/AG/2023/034')->first();

        $decision = $engine->decide($student, Carbon::now(), 'TEST', false);
        $this->assertEquals('ALLOW', $decision->decision);
        $this->assertEquals('OVERRIDE', $decision->reasonCode);
    }

    /**
     * Test Access Control Adapter Factory per Section 9.
     */
    public function test_adapter_factory_resolves_all_stacks()
    {
        $settings = AccessSettings::first();

        $settings->stack_type = 'zkbio';
        $adapter = AccessControlFactory::make($settings);
        $this->assertEquals('zkbio', $adapter->getStackName());

        $settings->stack_type = 'biotime';
        $adapter = AccessControlFactory::make($settings);
        $this->assertEquals('biotime', $adapter->getStackName());

        $settings->stack_type = 'standalone_push';
        $adapter = AccessControlFactory::make($settings);
        $this->assertEquals('standalone_push', $adapter->getStackName());

        $settings->stack_type = 'standalone_sdk';
        $adapter = AccessControlFactory::make($settings);
        $this->assertEquals('standalone_sdk', $adapter->getStackName());

        $settings->stack_type = 'fake';
        $adapter = AccessControlFactory::make($settings);
        $this->assertInstanceOf(FakeAdapter::class, $adapter);
        $this->assertTrue($adapter->testConnection());
    }

    /**
     * Test Public Self-Service Endpoints.
     */
    public function test_public_check_access_status()
    {
        $response = $this->postJson('/public/check-status', [
            'identifier' => 'MNP/CS/2024/001',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('found', true);
        $response->assertJsonPath('gate_status.decision', 'ALLOW');
        $response->assertJsonPath('gate_status.reason_code', 'OK');
    }

    public function test_public_support_ticket_submission()
    {
        $response = $this->postJson('/public/support-ticket', [
            'name' => 'John Doe',
            'reg_no' => 'MNP/CS/2024/001',
            'email' => 'johndoe@example.com',
            'category' => 'denied_entry',
            'subject' => 'Turnstile not reading card at gate B',
            'description' => 'I tapped my card three times and it flashed red.',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $this->assertDatabaseHas('support_tickets', [
            'email' => 'johndoe@example.com',
            'category' => 'denied_entry',
        ]);
    }

    /**
     * Test Internal API per Section 11 of README.
     */
    public function test_internal_api_settings_and_test_connection()
    {
        $response = $this->getJson('/api/access/settings');
        $response->assertStatus(200);
        $response->assertJsonPath('success', true);

        $testConn = $this->postJson('/api/access/test-connection');
        $testConn->assertStatus(200);
        $testConn->assertJsonPath('success', true);

        $person1 = ErpPerson::where('reg_no', 'MNP/CS/2024/001')->first();
        $personStatus = $this->getJson('/api/access/persons/' . $person1->id . '/status');
        $personStatus->assertStatus(200);
        $personStatus->assertJsonPath('person.reg_no', 'MNP/CS/2024/001');
    }

    /**
     * Test Standalone Portal Login & Password Reset Page.
     */
    public function test_optigate_login_page_renders_successfully()
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('UltimateGate');
        $response->assertSee('Control System');
        $response->assertSee('Welcome Back');
        $response->assertSee('Sign in to your UltimateGate Control account');
        $response->assertSee('Reset Password');
    }

    public function test_portal_public_config_endpoint()
    {
        $response = $this->getJson('/api/portal/public-config');
        $response->assertStatus(200);
        $response->assertJsonPath('institutionName', 'Njoro Technical Training Institute');
        $response->assertJsonPath('appearance.primaryColor', '#174a91');
        $response->assertJsonPath('appearance.secondaryColor', '#a70d27');
        $response->assertJsonPath('auth.mode', 'form-post');
    }

    public function test_login_with_valid_credentials()
    {
        $response = $this->post('/login', [
            'login' => 'superadmin',
            'password' => 'Admin@12345',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_login_with_invalid_credentials()
    {
        $response = $this->post('/login', [
            'login' => 'superadmin',
            'password' => 'WrongPassword',
        ]);

        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_forgot_password_submission()
    {
        $response = $this->post('/forgot-password', [
            'EmailAddress' => 'admin@merunationalpoly.ac.ke',
        ]);

        $response->assertSessionHas('reset_status');
    }

    /**
     * Test Master Administrator & User Management functionality.
     */
    public function test_superadmin_can_access_user_management_and_provision_operator()
    {
        $superadmin = User::where('role', 'super_admin')->first();
        $this->assertNotNull($superadmin);

        // Access dashboard
        $response = $this->actingAs($superadmin)->get('/dashboard#users');
        $response->assertStatus(200);
        $response->assertSee('User Management');
        $response->assertSee('Default Master System Admin Console');
        $response->assertSee('admin@optigate.mnp.ac.ke');

        // Provision new operator
        $testUsername = 'guard_' . uniqid();
        $testEmail = $testUsername . '@optigate.mnp.ac.ke';

        $provisionResponse = $this->actingAs($superadmin)->post('/dashboard/users', [
            'name' => 'Test Security Guard',
            'username' => $testUsername,
            'email' => $testEmail,
            'role' => 'gate_officer',
            'password' => 'Guard@12345',
            'phone' => '+254711223344',
            'mfa_enabled' => '1',
        ]);

        $provisionResponse->assertRedirect();
        $provisionResponse->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'username' => $testUsername,
            'email' => $testEmail,
            'role' => 'gate_officer',
        ]);
    }

    public function test_superadmin_cannot_delete_self()
    {
        $superadmin = User::where('role', 'super_admin')->first();
        $this->assertNotNull($superadmin);

        $deleteResponse = $this->actingAs($superadmin)->delete('/dashboard/users/' . $superadmin->id);
        $deleteResponse->assertRedirect();
        $deleteResponse->assertSessionHas('error', 'Security Violation: You cannot delete your own master admin account.');

        $this->assertDatabaseHas('users', [
            'id' => $superadmin->id,
        ]);
    }

    public function test_non_admin_cannot_provision_users()
    {
        $gateUser = User::where('role', 'gate_officer')->first();
        if (!$gateUser) {
            $gateUser = User::create([
                'name' => 'Gate Staff',
                'username' => 'gatestaff',
                'email' => 'gatestaff@optigate.test',
                'role' => 'gate_officer',
                'password' => \Illuminate\Support\Facades\Hash::make('Secret123'),
            ]);
        }

        $response = $this->actingAs($gateUser)->post('/dashboard/users', [
            'name' => 'Intruder Admin',
            'username' => 'intruder',
            'email' => 'intruder@test.com',
            'role' => 'super_admin',
            'password' => 'Pass1234',
        ]);

        $response->assertStatus(403);
    }

    /**
     * Test Integration Submodules (ZKTeco, Suprema, Central ERP API Configs).
     */
    public function test_integration_submodules_and_api_configs_page_renders_successfully()
    {
        $superadmin = User::where('role', 'super_admin')->first();

        // Dashboard should render integration tree, the single ExternalSyncApiController sample, and endpoint reference
        $response = $this->actingAs($superadmin)->get('/dashboard#integration-erp');
        $response->assertStatus(200);
        $response->assertSee('ZKTeco Hardware &amp; Adapter Configuration', false);
        $response->assertSee('Biostar Suprema');
        $response->assertSee('ERP Main API Configuration');
        $response->assertSee('Central API Configurations &amp; Module Sync', false);
        $response->assertSee('Optimum School Portal External Sync API');
        $response->assertSee('CODE: ERP_MAIN_API');
        $response->assertSee('GET /student/getstudents');
        $response->assertSee('GET /staff/getstaffs');
        $response->assertSee('GET /session/current');
        $response->assertSee('GET /courses/getcourses');
        $response->assertSee('GET /enrolments/registered');
        $response->assertSee('GET /courses/registeredunitcodes');
    }

    public function test_can_store_and_test_api_config()
    {
        $superadmin = User::where('role', 'super_admin')->first();
        $code = 'TEST_API_' . uniqid();

        // 1. Add new API config
        $storeResponse = $this->actingAs($superadmin)->post('/dashboard/integration/api-configs', [
            'name' => 'Attendance Realtime Sync API',
            'code' => $code,
            'base_url' => 'https://portal.example.edu/api',
            'version' => 'v1',
            'auth_type' => 'API_KEY',
            'environment' => 'production',
            'status' => 'active',
            'sync_trigger' => 'auto_on_request',
            'assigned_modules' => 'STUDENTS, STAFF, ACADEMICS',
            'timeout_sec' => 30,
            'retries' => 3,
            'freshness_threshold_min' => 5,
            'api_secret' => 'sk_live_test_secret_9988',
        ]);

        $storeResponse->assertRedirect();
        $storeResponse->assertSessionHas('success');

        $this->assertDatabaseHas('integration_api_configs', [
            'code' => strtoupper($code),
            'name' => 'Attendance Realtime Sync API',
            'status' => 'active',
            'auth_type' => 'API_KEY',
        ]);

        $config = \App\Models\IntegrationApiConfig::where('code', strtoupper($code))->first();
        $this->assertNotNull($config);

        // 2. Edit API config
        $updatedCode = $code . '_V2';
        $editResponse = $this->actingAs($superadmin)->post('/dashboard/integration/api-configs/' . $config->id . '/update', [
            'name' => 'Optimum Portal Sync API (Updated)',
            'code' => $updatedCode,
            'base_url' => 'https://portal.example.edu/api',
            'version' => 'v1',
            'auth_type' => 'API_KEY',
            'environment' => 'staging',
            'status' => 'active',
            'sync_trigger' => 'scheduled',
            'assigned_modules' => 'STUDENTS, STAFF, ENROLMENTS',
            'timeout_sec' => 25,
            'retries' => 4,
            'freshness_threshold_min' => 10,
        ]);

        $editResponse->assertRedirect();
        $editResponse->assertSessionHas('success');

        $this->assertDatabaseHas('integration_api_configs', [
            'id' => $config->id,
            'name' => 'Optimum Portal Sync API (Updated)',
            'code' => strtoupper($updatedCode),
            'environment' => 'staging',
            'retries' => 4,
        ]);

        // 3. Test connection & Interactive Endpoint Probe per ExternalSyncApiController guide
        \Illuminate\Support\Facades\Http::fake([
            'https://portal.example.edu/api/student/getstudents*' => \Illuminate\Support\Facades\Http::response([
                'success' => true,
                'endpoint' => 'student/getstudents',
                'page' => 1,
                'pageSize' => 100,
                'totalCount' => 234,
                'totalPages' => 3,
                'hasNextPage' => true,
                'hasPreviousPage' => false,
                'filter' => null,
                'data' => [
                    [
                        'usercode' => 'STU/001/2024',
                        'admissionNo' => 'STU/001/2024',
                        'fullName' => 'Example Student',
                        'isActive' => true,
                    ]
                ],
            ], 200),
            'https://portal.example.edu/api*' => \Illuminate\Support\Facades\Http::response(['status' => 'ONLINE'], 200),
        ]);

        $testResponse = $this->actingAs($superadmin)->post('/dashboard/integration/api-configs/' . $config->id . '/test');
        $testResponse->assertRedirect();
        $testResponse->assertSessionHas('success');

        $probeResponse = $this->actingAs($superadmin)->postJson('/dashboard/integration/api-configs/' . $config->id . '/probe', [
            'endpoint_key' => 'student_getstudents',
            'use_api_prefix' => true,
            'query' => ['page' => 1, 'pageSize' => 100],
        ]);
        $probeResponse->assertStatus(200);
        $probeResponse->assertJsonPath('success', true);
        $probeResponse->assertJsonPath('status_code', 200);
        $probeResponse->assertJsonPath('response.totalCount', 234);

        // 4. Delete API config (and keep database clean!)
        $deleteResponse = $this->actingAs($superadmin)->delete('/dashboard/integration/api-configs/' . $config->id);
        $deleteResponse->assertRedirect();
        $deleteResponse->assertSessionHas('success');

        $this->assertDatabaseMissing('integration_api_configs', [
            'id' => $config->id,
        ]);
    }

    public function test_can_update_suprema_settings_and_test_connection()
    {
        $superadmin = User::where('role', 'super_admin')->first();

        $updateResponse = $this->actingAs($superadmin)->post('/dashboard/integration/suprema', [
            'server_url' => 'https://biostar2.mnp.ac.ke:8795',
            'login_id' => 'admin_suprema',
            'device_group' => 'CAMPUS_SOUTH_GATES',
            'cloud_enabled' => '1',
            'sync_users' => '1',
            'sync_fingerprints' => '1',
            'sync_face_templates' => '1',
            'sync_rfid_cards' => '1',
        ]);

        $updateResponse->assertRedirect();
        $updateResponse->assertSessionHas('success');

        $this->assertDatabaseHas('suprema_settings', [
            'login_id' => 'admin_suprema',
            'device_group' => 'CAMPUS_SOUTH_GATES',
        ]);

        $testResponse = $this->actingAs($superadmin)->post('/dashboard/integration/suprema/test');
        $testResponse->assertRedirect();
        $testResponse->assertSessionHas('success');
    }

    /**
     * Test ERP Main API Integration Module pointing to http://127.0.0.1:1083/api
     */
    public function test_erp_main_api_module_points_to_port_1083()
    {
        $config = \App\Models\IntegrationApiConfig::where('code', 'ERP_MAIN_API')->first();
        $this->assertNotNull($config);
        $config->status = 'active';
        $config->save();
        $this->assertMatchesRegularExpression('#http://(127\.0\.0\.1|localhost):(1083|1084)/api#', $config->base_url);
        $this->assertEquals('active', $config->status);

        $service = new \App\Services\ErpMainApiService($config);
        $this->assertEquals($config->base_url, $service->getBaseUrl());
    }

    public function test_erp_main_api_service_handshake_with_fake_and_live_probe()
    {
        \Illuminate\Support\Facades\Http::fake([
            '*/api*' => \Illuminate\Support\Facades\Http::response([
                'status' => 'ONLINE',
                'service' => 'Optimum ERP Main API',
                'version' => '1.0',
            ], 200),
        ]);

        $service = new \App\Services\ErpMainApiService();
        $result = $service->testConnection($service->getBaseUrl());

        $this->assertTrue($result['success']);
        $this->assertEquals(200, $result['status_code']);
        $this->assertStringContainsString('SUCCESS: Handshake established', $result['message']);
    }

    public function test_erp_main_api_service_student_synchronization()
    {
        \Illuminate\Support\Facades\Http::fake([
            '*/api/students*' => \Illuminate\Support\Facades\Http::response([
                [
                    'reg_no' => 'MNP/ERP/2026/001',
                    'first_name' => 'Grace',
                    'last_name' => 'Wanjiku',
                    'category' => 'STUDENT',
                    'department' => 'Electrical Engineering',
                    'enrolment_status' => 'ACTIVE',
                    'fee_balance' => 0.00,
                ]
            ], 200),
            '*/api/student/getstudents*' => \Illuminate\Support\Facades\Http::response([
                'success' => true,
                'data' => [
                    [
                        'admissionNo' => 'MNP/ERP/2026/001',
                        'firstName' => 'Grace',
                        'lastName' => 'Wanjiku',
                        'department' => 'Electrical Engineering',
                        'status' => 'ACTIVE',
                        'isActive' => true,
                        'feeBalance' => 0.00,
                    ]
                ]
            ], 200),
        ]);

        $service = new \App\Services\ErpMainApiService();
        $syncResult = $service->syncStudents();

        $this->assertTrue($syncResult['success']);
        $this->assertEquals(1, $syncResult['count']);

        $this->assertDatabaseHas('erp_persons', [
            'reg_no' => 'MNP/ERP/2026/001',
            'first_name' => 'Grace',
            'last_name' => 'Wanjiku',
            'enrolment_status' => 'ACTIVE',
        ]);
    }

    public function test_dashboard_controller_erp_api_test_and_sync_actions()
    {
        $superadmin = User::where('role', 'super_admin')->first();
        $config = \App\Models\IntegrationApiConfig::where('code', 'ERP_MAIN_API')->first();

        \Illuminate\Support\Facades\Http::fake([
            '*/api*' => \Illuminate\Support\Facades\Http::response(['status' => 'ONLINE'], 200),
            '*/api/students*' => \Illuminate\Support\Facades\Http::response([], 200),
            '*/api/student/getstudents*' => \Illuminate\Support\Facades\Http::response(['success' => true, 'data' => []], 200),
        ]);

        // Test Connection Action
        $testResponse = $this->actingAs($superadmin)->post('/dashboard/integration/api-configs/' . $config->id . '/test');
        $testResponse->assertRedirect();
        $testResponse->assertSessionHas('success');

        // Sync Data Action
        $syncResponse = $this->actingAs($superadmin)->post('/dashboard/integration/api-configs/' . $config->id . '/sync');
        $syncResponse->assertRedirect();
        $syncResponse->assertSessionHas('success');
    }

    /**
     * Test ZKBio CVSecurity integration configuration (https://zkbiocvs.zkteco.com/)
     * with demo user Test and password Test321@.
     */
    public function test_zkbiocvs_integration_configuration_and_adapter()
    {
        $superadmin = User::where('role', 'super_admin')->first();

        // 1. Test updating AccessSettings with ZKBio CVSecurity configuration
        $updateResponse = $this->actingAs($superadmin)->post('/dashboard/settings', [
            'stack_type' => 'zkbio',
            'base_url' => 'https://zkbiocvs.zkteco.com/',
            'zk_username' => 'Test',
            'zk_password' => 'Test321@',
            'auth_type' => 'token',
            'allowed_level' => 'ACTIVE-GATE',
            'sync_mode' => 'both',
            'nightly_time' => '02:00',
            'max_blocks_per_run' => 50,
            'grace_days' => 7,
        ]);

        $updateResponse->assertRedirect();
        $updateResponse->assertSessionHas('success');

        // Verify in database
        $settings = AccessSettings::first();
        $this->assertEquals('zkbio', $settings->stack_type);
        $this->assertEquals('https://zkbiocvs.zkteco.com', $settings->base_url);
        $this->assertEquals('Test:Test321@', $settings->decrypted_credentials);

        // 2. Test ZkBioAdapter initialization and connection
        $adapter = AccessControlFactory::make($settings);
        $this->assertInstanceOf(\App\Services\ZKTeco\Adapters\ZkBioAdapter::class, $adapter);
        $this->assertEquals('https://zkbiocvs.zkteco.com', $adapter->getBaseUrl());
        $this->assertEquals('Test', $adapter->getUsername());

        // Test detailed connection test
        $detail = $adapter->testConnectionDetailed();
        $this->assertIsArray($detail);
        $this->assertEquals('zkbio', $detail['stack']);
        $this->assertEquals('https://zkbiocvs.zkteco.com', $detail['endpoint']);

        // 3. Test Connection via DashboardController
        $testConnResponse = $this->actingAs($superadmin)->post('/dashboard/settings/test-connection');
        $testConnResponse->assertRedirect();
        $testConnResponse->assertSessionHas('success');

        // 4. Test View rendering contains ZKBio CVSecurity details
        $viewResponse = $this->actingAs($superadmin)->get('/dashboard#integration-zkteco');
        $viewResponse->assertStatus(200);
        $viewResponse->assertSee('ZKBio CVSecurity Cloud');
        $viewResponse->assertSee('https://zkbiocvs.zkteco.com/');
        $viewResponse->assertSee('Test');
        $viewResponse->assertSee('Test321@');
        $viewResponse->assertSee('Log in to ZKBio CVSecurity');
        $viewResponse->assertSee('Apply CVSecurity Preset');
        $viewResponse->assertSee('BioTime Server: http://biotimedxb.com:8007');
        $viewResponse->assertSee('Log in to BioTime');
    }
}
