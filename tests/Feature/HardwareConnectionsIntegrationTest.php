<?php

namespace Tests\Feature;

use App\Models\AccessSettings;
use App\Models\User;
use Tests\TestCase;

class HardwareConnectionsIntegrationTest extends TestCase
{
    protected ?array $originalSettingsSnapshot = null;

    protected function setUp(): void
    {
        parent::setUp();
        $settings = \App\Models\AccessSettings::first();
        if ($settings) {
            $this->originalSettingsSnapshot = [
                'stack_type' => $settings->stack_type,
                'base_url' => $settings->base_url,
                'auth_type' => $settings->auth_type,
                'credentials_enc' => $settings->getRawOriginal('credentials_enc'),
                'allowed_level' => $settings->allowed_level,
                'devices' => $settings->devices,
                'sync_mode' => $settings->sync_mode,
            ];
        }
    }

    protected function tearDown(): void
    {
        \App\Models\IntegrationApiConfig::where('code', 'ERP_MAIN_API')->update(['status' => 'active']);
        if ($this->originalSettingsSnapshot) {
            \Illuminate\Support\Facades\DB::table('access_settings')
                ->where('id', 1)
                ->update([
                    'stack_type' => $this->originalSettingsSnapshot['stack_type'],
                    'base_url' => $this->originalSettingsSnapshot['base_url'],
                    'auth_type' => $this->originalSettingsSnapshot['auth_type'],
                    'credentials_enc' => $this->originalSettingsSnapshot['credentials_enc'],
                    'allowed_level' => $this->originalSettingsSnapshot['allowed_level'],
                    'devices' => is_array($this->originalSettingsSnapshot['devices'])
                        ? json_encode($this->originalSettingsSnapshot['devices'])
                        : $this->originalSettingsSnapshot['devices'],
                    'sync_mode' => $this->originalSettingsSnapshot['sync_mode'],
                ]);
        }
        parent::tearDown();
    }

    public function test_hardware_connections_tab_renders_mockup_elements()
    {
        $superadmin = User::where('role', 'super_admin')->first();

        $response = $this->actingAs($superadmin)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Hardware &amp; Adapter Connections', false);
        $response->assertSee('Add connections, enable the ones you need, and choose which one is in use.');
        $response->assertSee('Test connection');
        $response->assertSee('Sync to ZKTeco');
        $response->assertSee('+ Add connection');
        $response->assertSee('Connections');
        $response->assertSee('Enabled');
        $response->assertSee('In use now');
        $response->assertSee('Disabled');
        $response->assertSee('ZKBio CVSecurity Cloud');
        $response->assertSee('BioTime Server');
        $response->assertSee('Standalone device');
        $response->assertSee('Edit connection');
        $response->assertSee('Display name');
        $response->assertSee('Architecture');
        $response->assertSee('Server endpoint');
        $response->assertSee('Use as active gateway');
    }

    public function test_test_connection_returns_json_on_ajax()
    {
        $superadmin = User::where('role', 'super_admin')->first();

        $response = $this->actingAs($superadmin)->postJson(route('dashboard.settings.test_connection'));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'latency_ms',
            'endpoint',
            'stack',
            'session_id',
            'message',
        ]);
    }

    public function test_can_switch_active_gateway_via_ajax()
    {
        $superadmin = User::where('role', 'super_admin')->first();

        $response = $this->actingAs($superadmin)->postJson(route('dashboard.settings.update'), [
            'connection_id' => 'biotime-server',
            'action' => 'switch_active',
            'stack_type' => 'biotime',
            'base_url' => 'http://biotimedxb.com:8007',
            'zk_username' => 'admin',
            'zk_password' => 'admin',
            'auth_type' => 'jwt',
            'allowed_level' => 'ACTIVE-GATE'
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);

        $settings = AccessSettings::first();
        $this->assertEquals('biotime', $settings->stack_type);
        $this->assertEquals('http://biotimedxb.com:8007', $settings->base_url);
    }

    public function test_erp_api_tab_renders_mockup_layout_and_elements()
    {
        $superadmin = User::where('role', 'super_admin')->first();

        $response = $this->actingAs($superadmin)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('ERP Main API Configuration');
        $response->assertSee('Central API Configurations &amp; Module Sync', false);
        $response->assertSee('Edit API connection');
        $response->assertSee('+ Add API Config');
        $response->assertSee('+ Add another API connection');
        $response->assertSee('Sync Data');
        $response->assertSee('GET /student/getstudents');
        $response->assertSee('GET /staff/getstaffs');
        $response->assertSee('CODE: ERP_MAIN_API');
    }

    public function test_erp_api_test_connection_returns_json_on_ajax()
    {
        $superadmin = User::where('role', 'super_admin')->first();
        $apiConfig = \App\Models\IntegrationApiConfig::first();

        $response = $this->actingAs($superadmin)->postJson(route('dashboard.integration.api_configs.test', $apiConfig->id));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'latency_ms',
            'endpoint',
            'message',
        ]);
    }

    public function test_erp_api_sync_returns_json_on_ajax()
    {
        $superadmin = User::where('role', 'super_admin')->first();
        $apiConfig = \App\Models\IntegrationApiConfig::first();

        $response = $this->actingAs($superadmin)->postJson(route('dashboard.integration.api_configs.sync', $apiConfig->id));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'message',
            'students_count',
            'staff_count',
            'total_count',
        ]);
    }

    public function test_erp_api_pulling_strictly_relies_on_active_and_enabled_config_and_blocks_when_disabled()
    {
        $apiConfig = \App\Models\IntegrationApiConfig::first();
        $apiConfig->status = 'disabled';
        $apiConfig->save();

        // With no active config in DB, service must NOT fallback to hardcoded URLs
        $service = new \App\Services\ErpMainApiService();
        $this->assertFalse($service->isConfiguredAndActive());
        $this->assertNull($service->getBaseUrl());

        // Student pull must fail gracefully without connecting to hardcoded URL
        $studentPull = $service->pullStudentPage();
        $this->assertFalse($studentPull['success']);
        $this->assertStringContainsString('disabled or not set as active', $studentPull['message']);

        // Staff pull must fail gracefully
        $staffPull = $service->pullStaffPage();
        $this->assertFalse($staffPull['success']);
        $this->assertStringContainsString('disabled or not set as active', $staffPull['message']);

        // Auto sync must fail gracefully
        $autoSync = $service->triggerAutoSync();
        $this->assertFalse($autoSync['success']);
        $this->assertStringContainsString('disabled or not', $autoSync['message']);

        // Prepopulate policy must fail gracefully
        $policyPrepop = $service->prepopulatePolicyFromErp();
        $this->assertFalse($policyPrepop['success']);
        $this->assertStringContainsString('disabled or not', $policyPrepop['message']);

        // Restore active status
        $apiConfig->status = 'active';
        $apiConfig->save();
    }

    public function test_can_activate_and_toggle_erp_api_config_via_ajax()
    {
        $superadmin = User::where('role', 'super_admin')->first();
        $apiConfig = \App\Models\IntegrationApiConfig::first();
        $apiConfig->status = 'active';
        $apiConfig->save();

        // 1. Toggle to disabled
        $toggleResp = $this->actingAs($superadmin)->postJson(route('dashboard.integration.api_configs.toggle', $apiConfig->id));
        $toggleResp->assertStatus(200);
        $toggleResp->assertJson(['success' => true, 'status' => 'disabled']);
        $this->assertEquals('disabled', $apiConfig->fresh()->status);

        // 2. Activate via activate endpoint
        $actResp = $this->actingAs($superadmin)->postJson(route('dashboard.integration.api_configs.activate', $apiConfig->id));
        $actResp->assertStatus(200);
        $actResp->assertJson(['success' => true]);
        $this->assertEquals('active', $apiConfig->fresh()->status);
    }

    public function test_can_toggle_hardware_connection_enabled_via_ajax()
    {
        $superadmin = User::where('role', 'super_admin')->first();

        // 1. Enable standalone-tcp
        $response = $this->actingAs($superadmin)->postJson(route('dashboard.settings.update'), [
            'connection_id' => 'standalone-tcp',
            'action' => 'toggle_enabled',
            'is_enabled' => 1,
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'is_enabled' => true,
        ]);

        $settings = AccessSettings::first();
        $connections = $settings->getConnectionsList();
        $standalone = collect($connections)->firstWhere('id', 'standalone-tcp');
        $this->assertNotNull($standalone);
        $this->assertTrue($standalone['enabled']);

        // 2. Disable standalone-tcp
        $response2 = $this->actingAs($superadmin)->postJson(route('dashboard.settings.update'), [
            'connection_id' => 'standalone-tcp',
            'action' => 'toggle_enabled',
            'is_enabled' => 0,
        ]);

        $response2->assertStatus(200);
        $response2->assertJson([
            'success' => true,
            'is_enabled' => false,
        ]);

        $settings = AccessSettings::first();
        $standalone2 = collect($settings->getConnectionsList())->firstWhere('id', 'standalone-tcp');
        $this->assertFalse($standalone2['enabled']);
    }

    public function test_can_edit_and_save_hardware_connection_via_ajax()
    {
        $superadmin = User::where('role', 'super_admin')->first();

        $response = $this->actingAs($superadmin)->postJson(route('dashboard.settings.update'), [
            'connection_id' => 'zkbio-cloud',
            'display_name' => 'ZKBio Main Gate Campus',
            'stack_type' => 'zkbio',
            'base_url' => 'https://campus-zkbio.local:8098',
            'zk_username' => 'gate_admin',
            'zk_password' => 'GatePass123!',
            'auth_type' => 'token',
            'allowed_level' => 'CAMPUS-GATES',
            'sync_mode' => 'both',
            'is_enabled' => 1,
            'is_active' => 1,
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);
        $response->assertJsonStructure([
            'success',
            'message',
            'connections',
            'settings',
        ]);

        $settings = AccessSettings::first();
        $this->assertEquals('https://campus-zkbio.local:8098', $settings->base_url);
        $this->assertEquals('CAMPUS-GATES', $settings->allowed_level);

        $zkConn = collect($settings->getConnectionsList())->firstWhere('id', 'zkbio-cloud');
        $this->assertNotNull($zkConn);
        $this->assertEquals('ZKBio Main Gate Campus', $zkConn['name']);
        $this->assertEquals('https://campus-zkbio.local:8098', $zkConn['base_url']);
        $this->assertEquals('CAMPUS-GATES', $zkConn['allowed_level']);
        $this->assertTrue($zkConn['enabled']);
        $this->assertTrue($zkConn['is_active']);
    }

    public function test_test_connection_validates_updated_password_and_rejects_invalid_credentials()
    {
        $superadmin = User::where('role', 'super_admin')->first();

        \Illuminate\Support\Facades\Http::fake(function (\Illuminate\Http\Client\Request $req) {
            if (str_contains($req->url(), '/login.do')) {
                $data = $req->data();
                if (($data['password'] ?? '') === md5('Admin@123')) {
                    return \Illuminate\Support\Facades\Http::response([
                        'ret' => 'ok',
                        'msg' => 'The operation succeeded!',
                        'success' => true,
                    ], 200, ['Set-Cookie' => 'SESSION=VALID_SESSION_TOKEN; Path=/; HttpOnly']);
                }
                return \Illuminate\Support\Facades\Http::response([
                    'ret' => '500',
                    'msg' => 'Incorrect username or password.',
                    'success' => false,
                ], 200, ['Set-Cookie' => 'SESSION=UNAUTH_TOMCAT_SESSION; Path=/; HttpOnly']);
            }
            return \Illuminate\Support\Facades\Http::response([], 404);
        });

        // 1. Test with wrong password (Admin@1231) -> MUST fail even when Tomcat sends Set-Cookie: SESSION
        $failResp = $this->actingAs($superadmin)->postJson(route('dashboard.settings.test_connection'), [
            'stack_type' => 'zkbio',
            'base_url' => 'https://localhost:8098',
            'zk_username' => 'admin',
            'zk_password' => 'Admin@1231',
            'auth_type' => 'token',
            'allowed_level' => 'ACTIVE-GATE',
        ]);

        $failResp->assertStatus(200);
        $failResp->assertJson([
            'success' => false,
        ]);
        $this->assertStringContainsString('Incorrect username or password', $failResp->json('message'));

        // 2. Test with valid password (Admin@123) -> MUST succeed
        $okResp = $this->actingAs($superadmin)->postJson(route('dashboard.settings.test_connection'), [
            'stack_type' => 'zkbio',
            'base_url' => 'https://localhost:8098',
            'zk_username' => 'admin',
            'zk_password' => 'Admin@123',
            'auth_type' => 'token',
            'allowed_level' => 'ACTIVE-GATE',
        ]);

        $okResp->assertStatus(200);
        $okResp->assertJson([
            'success' => true,
        ]);
    }

    public function test_quick_portals_bind_to_configured_active_and_enabled_service()
    {
        $superadmin = User::where('role', 'super_admin')->first();

        $this->actingAs($superadmin)->postJson(route('dashboard.settings.update'), [
            'connection_id' => 'zkbio-cloud',
            'display_name' => 'ZKBio CVSecurity Local',
            'stack_type' => 'zkbio',
            'base_url' => 'https://localhost:8098',
            'zk_username' => 'admin',
            'zk_password' => 'Admin@123',
            'auth_type' => 'token',
            'allowed_level' => 'ACTIVE-GATE',
            'sync_mode' => 'both',
            'is_enabled' => 1,
            'is_active' => 1,
        ])->assertStatus(200);

        $view = $this->actingAs($superadmin)->get('/dashboard');
        $view->assertStatus(200);
        $view->assertSee('id="quick-portal-zkbio" href="https://localhost:8098/"', false);
        $view->assertSee("openQuickPortal(event, 'zkbio')", false);
        $view->assertSee("openQuickPortal(event, 'biotime')", false);
    }

    public function test_member_synchronization_switches_dynamically_based_on_active_configured_zk_stack()
    {
        $superadmin = User::where('role', 'super_admin')->first();
        $person = \App\Models\ErpPerson::first();
        $this->assertNotNull($person);

        \Illuminate\Support\Facades\Http::fake([
            'https://localhost:8098/login.do' => \Illuminate\Support\Facades\Http::response([
                'ret' => 'ok',
                'success' => true,
            ], 200, ['Set-Cookie' => 'SESSION=ZKBIO_SESS_1; Path=/; HttpOnly']),
            'https://localhost:8098/*' => \Illuminate\Support\Facades\Http::response([
                'ret' => 'ok',
                'code' => 0,
                'success' => true,
                'data' => ['pin' => $person->reg_no],
            ], 200),
            'http://biotimedxb.com:8007/jwt-api-token-auth/' => \Illuminate\Support\Facades\Http::response([
                'token' => 'BIOTIME_JWT_TOKEN_123',
            ], 200),
            'http://biotimedxb.com:8007/personnel/api/employees/*' => \Illuminate\Support\Facades\Http::response([
                'id' => 5501,
                'count' => 0,
                'data' => [],
            ], 200),
        ]);

        // 1. Set ZKBio CVSecurity (zkbio-cloud) as Active & Enabled -> verify sync pushes via zkbio adapter
        $this->actingAs($superadmin)->postJson(route('dashboard.settings.update'), [
            'connection_id' => 'zkbio-cloud',
            'display_name' => 'ZKBio CVSecurity Local',
            'stack_type' => 'zkbio',
            'base_url' => 'https://localhost:8098',
            'zk_username' => 'admin',
            'zk_password' => 'Admin@123',
            'auth_type' => 'token',
            'allowed_level' => 'ACTIVE-GATE',
            'sync_mode' => 'both',
            'is_enabled' => 1,
            'is_active' => 1,
        ])->assertStatus(200);

        $zkResp = $this->actingAs($superadmin)->postJson(route('dashboard.members.sync.zkteco'), [
            'person_id' => $person->id,
        ]);
        $zkResp->assertStatus(200);
        $zkResp->assertJson([
            'success' => true,
            'stack' => 'zkbio',
            'endpoint' => 'https://localhost:8098',
            'synced_count' => 1,
        ]);

        // 2. Switch Active Gateway to BioTime Server (biotime-server) -> verify sync switches to biotime adapter
        $this->actingAs($superadmin)->postJson(route('dashboard.settings.update'), [
            'action' => 'switch_active',
            'connection_id' => 'biotime-server',
        ])->assertStatus(200);

        $btResp = $this->actingAs($superadmin)->postJson(route('dashboard.members.sync.zkteco'), [
            'person_id' => $person->id,
        ]);
        $btResp->assertStatus(200);
        $btResp->assertJson([
            'success' => true,
            'stack' => 'biotime',
            'endpoint' => 'http://biotimedxb.com:8007',
            'synced_count' => 1,
        ]);

        // 3. Switch Active Gateway to Standalone TCP SDK (standalone-tcp) -> verify sync switches to standalone_sdk
        $this->actingAs($superadmin)->postJson(route('dashboard.settings.update'), [
            'action' => 'switch_active',
            'connection_id' => 'standalone-tcp',
        ])->assertStatus(200);

        $sdkResp = $this->actingAs($superadmin)->postJson(route('dashboard.members.sync.zkteco'), [
            'person_id' => $person->id,
        ]);
        $sdkResp->assertStatus(200);
        $sdkResp->assertJson([
            'success' => true,
            'stack' => 'standalone_sdk',
            'endpoint' => '192.168.1.201:4370',
            'synced_count' => 1,
        ]);

        // 4. Disable all connections -> verify member sync is blocked when no ZKTeco connection is enabled
        foreach (['zkbio-cloud', 'biotime-server', 'standalone-tcp'] as $cid) {
            $this->actingAs($superadmin)->postJson(route('dashboard.settings.update'), [
                'action' => 'toggle_enabled',
                'connection_id' => $cid,
                'is_enabled' => 0,
            ])->assertStatus(200);
        }

        $blockedResp = $this->actingAs($superadmin)->postJson(route('dashboard.members.sync.zkteco'), [
            'person_id' => $person->id,
        ]);
        $blockedResp->assertStatus(200);
        $blockedResp->assertJson([
            'success' => false,
            'synced_count' => 0,
        ]);
    }
}

