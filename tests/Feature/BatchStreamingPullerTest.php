<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\ErpPerson;
use App\Models\AccessPersonMap;
use App\Models\IntegrationApiConfig;
use App\Services\ErpMainApiService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class BatchStreamingPullerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        IntegrationApiConfig::updateOrCreate(
            ['code' => 'ERP_MAIN_API'],
            [
                'name' => 'ERP Main API',
                'base_url' => 'http://127.0.0.1:1083/api',
                'status' => 'active',
                'auth_type' => 'none',
                'timeout_sec' => 25,
            ]
        );
    }

    public function test_live_pull_step_returns_chunked_streaming_payload()
    {
        $superadmin = User::firstOrCreate(
            ['email' => 'admin@optigate.test'],
            [
                'name' => 'System Admin',
                'password' => bcrypt('Admin@123'),
                'role' => 'super_admin',
            ]
        );

        Http::fake([
            '*/student/getstudents*' => Http::response([
                'success' => true,
                'totalCount' => 2500,
                'totalPages' => 3,
                'hasNextPage' => true,
                'data' => [
                    [
                        'admissionNo' => 'MNP/STREAM/001',
                        'firstName' => 'John',
                        'lastName' => 'Doe',
                        'department' => 'Computing',
                        'status' => 'ACTIVE',
                        'fee_balance' => 0.00,
                    ],
                    [
                        'admissionNo' => 'MNP/STREAM/002',
                        'firstName' => 'Jane',
                        'lastName' => 'Smith',
                        'department' => 'Business',
                        'status' => 'ACTIVE',
                        'fee_balance' => 1500.00,
                    ],
                    // Duplicate admissionNo in same batch to verify in-memory key deduplication
                    [
                        'admissionNo' => 'MNP/STREAM/002',
                        'firstName' => 'Jane',
                        'lastName' => 'Smith Updated',
                        'department' => 'Business & Accounts',
                        'status' => 'ACTIVE',
                        'fee_balance' => 1200.00,
                    ],
                ]
            ], 200),
        ]);

        $response = $this->actingAs($superadmin)->postJson('/dashboard/members/sync/live-pull-step', [
            'entity' => 'student',
            'page' => 1,
            'page_size' => 1000,
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('records_synced', 2);
        $response->assertJsonPath('total_api_count', 2500);
        $response->assertJsonPath('current_page', 1);
        $response->assertJsonPath('next_page', 2);
        $response->assertJsonPath('hasNextPage', true);

        // Verify deduplication: latest occurrence won
        $this->assertDatabaseHas('erp_persons', [
            'reg_no' => 'MNP/STREAM/002',
            'last_name' => 'Smith Updated',
            'department' => 'Business & Accounts',
        ]);

        // Verify AccessPersonMap was provisioned
        $person = ErpPerson::where('reg_no', 'MNP/STREAM/001')->first();
        $this->assertNotNull($person);
        $this->assertDatabaseHas('access_person_map', [
            'erp_person_id' => $person->id,
            'last_state' => 'ALLOW',
        ]);
    }

    public function test_clean_members_table_resets_pointers_and_purges()
    {
        $superadmin = User::firstOrCreate(
            ['email' => 'admin@optigate.test'],
            [
                'name' => 'System Admin',
                'password' => bcrypt('Admin@123'),
                'role' => 'super_admin',
            ]
        );

        Cache::put('member_sync_next_page', 45);
        Cache::put('member_last_sync_count', 45000);

        $response = $this->actingAs($superadmin)->postJson('/dashboard/members/clean-table', [
            'clean_scope' => 'all',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('next_page', 1);

        $this->assertNull(Cache::get('member_sync_next_page'));
        $this->assertNull(Cache::get('member_last_sync_count'));
    }

    public function test_cli_artisan_streaming_sync_command()
    {
        Http::fake([
            '*/student*' => Http::response([
                'success' => true,
                'totalCount' => 1000,
                'totalPages' => 1,
                'hasNextPage' => false,
                'data' => [
                    [
                        'admissionNo' => 'MNP/CLI/001',
                        'firstName' => 'Alice',
                        'lastName' => 'Brown',
                        'department' => 'Engineering',
                        'status' => 'ACTIVE',
                    ]
                ]
            ], 200),
            '*/staff*' => Http::response([
                'success' => true,
                'totalCount' => 500,
                'totalPages' => 1,
                'hasNextPage' => false,
                'data' => [
                    [
                        'employeeNo' => 'EMP/CLI/001',
                        'firstName' => 'Bob',
                        'lastName' => 'Dean',
                        'department' => 'Security',
                        'isActive' => true,
                    ]
                ]
            ], 200),
        ]);

        $this->artisan('attendance:sync-api', [
            '--entity' => 'student',
            '--page-size' => 1000,
        ])->assertExitCode(0);

        $this->assertDatabaseHas('erp_persons', [
            'reg_no' => 'MNP/CLI/001',
            'first_name' => 'Alice',
        ]);

        $this->artisan('members:pull-erp', [
            '--entity' => 'staff',
            '--page-size' => 1000,
        ])->assertExitCode(0);

        $this->assertDatabaseHas('erp_persons', [
            'reg_no' => 'EMP/CLI/001',
            'first_name' => 'Bob',
        ]);
    }

    public function test_live_push_step_streaming_endpoint()
    {
        $superadmin = User::firstOrCreate(
            ['email' => 'admin@optigate.test'],
            [
                'name' => 'System Admin',
                'password' => bcrypt('Admin@123'),
                'role' => 'super_admin',
            ]
        );

        // Seed 5 test members
        for ($i = 1; $i <= 5; $i++) {
            ErpPerson::updateOrCreate(
                ['reg_no' => "TEST/PUSH/{$i}"],
                [
                    'first_name' => "Member{$i}",
                    'last_name' => "Bulk",
                    'category' => 'student',
                    'department' => 'Computing',
                    'enrolment_status' => 'ACTIVE',
                    'fee_balance' => 0.00,
                ]
            );
        }

        $response = $this->actingAs($superadmin)->postJson('/dashboard/members/sync/live-push-step', [
            'page' => 1,
            'page_size' => 2500,
            'category' => 'all',
            'mode' => 'all',
            'target' => 'zkbio',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('current_page', 1);
        $this->assertGreaterThanOrEqual(5, $response->json('records_synced'));
        $this->assertGreaterThanOrEqual(5, $response->json('totalCount'));
    }
}
