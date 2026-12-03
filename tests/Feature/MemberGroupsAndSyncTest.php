<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\ErpPerson;
use App\Models\MemberGroup;
use App\Models\ErpSyncSchedule;
use App\Models\AccessSettings;
use App\Models\AccessPersonMap;
use App\Services\ErpMainApiService;
use Illuminate\Support\Facades\Http;

class MemberGroupsAndSyncTest extends TestCase
{
    /**
     * Test Member Groups listing and rendering on dashboard.
     */
    public function test_member_groups_tab_renders_successfully()
    {
        $superadmin = User::where('role', 'super_admin')->first();

        $response = $this->actingAs($superadmin)->get('/dashboard#member-categories');
        $response->assertStatus(200);
        $response->assertSee('Member categories');
        $response->assertSee('Showing 1 to 2 of 2 entries');
        $response->assertSee('Staff');
        $response->assertSee('Student');
        $response->assertSee('Select');
    }

    /**
     * Test Member Directory table redesign with Member NO, Name, Email, Department, Member Group, GateID,
     * the 5 action buttons toolbar and directory filter options.
     */
    public function test_member_directory_table_renders_redesigned_columns()
    {
        $superadmin = User::where('role', 'super_admin')->first();

        $response = $this->actingAs($superadmin)->get('/dashboard#members');
        $response->assertStatus(200);

        // Required Columns per user request
        $response->assertSee('Member NO:');
        $response->assertSee('Name');
        $response->assertSee('Email');
        $response->assertSee('Department');
        $response->assertSee('Member Group');
        $response->assertSee('GateID');
        $response->assertSee('Assigned Biometric ID');
        $response->assertSee('employeeNo');
        $response->assertSee('admissionNo');

        // 5 Action Buttons from user request
        $response->assertSee('Trigger Auto-Sync');
        $response->assertSee('Auto-Sync &amp; Cron', false);
        $response->assertSee('Bulk Pull API Data');
        $response->assertSee('Live Progress Puller');
        $response->assertSee('Clean Table');

        // Filter Options
        $response->assertSee('Search Directory');
        $response->assertSee('Member Category');
        $response->assertSee('Reset All Filters');
    }

    /**
     * Test cleaning members table.
     */
    public function test_can_clean_members_table()
    {
        $superadmin = User::where('role', 'super_admin')->first();

        // Create a temporary inactive member to verify clean_scope=inactive_only removes it cleanly
        $temp = ErpPerson::create([
            'reg_no' => 'MNP/CLEAN/TEMP01',
            'first_name' => 'Temp',
            'last_name' => 'Inactive',
            'category' => 'student',
            'enrolment_status' => 'INACTIVE',
        ]);

        $response = $this->actingAs($superadmin)->post('/dashboard/members/clean-table', [
            'clean_scope' => 'inactive_only',
        ]);

        $response->assertRedirect('/dashboard#members');
        $response->assertSessionHas('success');
        $this->assertNull(ErpPerson::find($temp->id));
    }

    /**
     * Test creating a new Extra / Custom Member Group.
     */
    public function test_can_create_new_extra_member_group()
    {
        $superadmin = User::where('role', 'super_admin')->first();
        $code = 'GRP_EXTRA_' . uniqid();

        $response = $this->actingAs($superadmin)->post('/dashboard/member-groups', [
            'name' => 'Board of Governors & Council',
            'code' => $code,
            'type' => 'extra',
            'default_policy' => 'ALLOW_FREE',
            'badge_color' => 'rose',
            'description' => 'Polytechnic council members and ministry dignitaries.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('member_groups', [
            'code' => strtoupper($code),
            'name' => 'Board of Governors & Council',
            'type' => 'extra',
        ]);

        MemberGroup::where('code', strtoupper($code))->delete();
    }

    /**
     * Test editing an existing Member Group.
     */
    public function test_can_edit_member_group()
    {
        $superadmin = User::where('role', 'super_admin')->first();
        // Use a throwaway group so repeated runs don't mutate real groups
        $group = MemberGroup::create([
            'name' => 'Edit Test Group',
            'code' => 'GRP_EDIT_' . uniqid(),
            'type' => 'extra',
            'default_policy' => 'ALLOW_FREE',
            'badge_color' => 'slate',
        ]);

        $response = $this->actingAs($superadmin)->post('/dashboard/member-groups/' . $group->id . '/update', [
            'name' => 'Edit Test Group (Updated)',
            'code' => $group->code,
            'type' => $group->type,
            'default_policy' => $group->default_policy,
            'badge_color' => 'indigo',
            'description' => 'Updated group description.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('member_groups', [
            'id' => $group->id,
            'name' => 'Edit Test Group (Updated)',
            'badge_color' => 'indigo',
        ]);

        $group->delete();
    }

    /**
     * Test group deletion restriction when members are mapped to it.
     */
    public function test_cannot_delete_group_with_mapped_members()
    {
        $superadmin = User::where('role', 'super_admin')->first();
        
        // Find group with members or ensure at least one member is assigned
        $group = MemberGroup::whereHas('members')->first();
        if (!$group) {
            $group = MemberGroup::first();
            $person = ErpPerson::first();
            if ($person && $group) {
                $person->group_id = $group->id;
                $person->save();
            }
        }
        $this->assertNotNull($group);
        $mappedCount = $group->members()->count();
        $this->assertGreaterThan(0, $mappedCount);

        $response = $this->actingAs($superadmin)->delete('/dashboard/member-groups/' . $group->id);
        $response->assertRedirect();
        $response->assertSessionHas('error');

        // Verify group still exists
        $this->assertDatabaseHas('member_groups', [
            'id' => $group->id,
        ]);
    }

    /**
     * Test group deletion success when NO members are mapped to it.
     */
    public function test_can_delete_group_without_mapped_members()
    {
        $superadmin = User::where('role', 'super_admin')->first();

        // Create empty group
        $emptyGroup = MemberGroup::create([
            'name' => 'Temporary Interns ' . uniqid(),
            'code' => 'GRP_EMPTY_' . uniqid(),
            'type' => 'extra',
            'default_policy' => 'RESTRICTED_HOURS',
            'badge_color' => 'slate',
        ]);

        $this->assertEquals(0, $emptyGroup->members()->count());

        $response = $this->actingAs($superadmin)->delete('/dashboard/member-groups/' . $emptyGroup->id);
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('member_groups', [
            'id' => $emptyGroup->id,
        ]);
    }

    /**
     * Test Student API endpoint pull per ExternalSyncApiController guide.
     * Route: /student/getstudents with X-Api-Key and pagination.
     */
    public function test_pull_student_page_per_external_sync_guide()
    {
        Http::fake([
            '*/api/student/getstudents*' => Http::response([
                'success' => true,
                'endpoint' => 'students',
                'page' => 1,
                'pageSize' => 100,
                'totalCount' => 2,
                'totalPages' => 1,
                'hasNextPage' => false,
                'hasPreviousPage' => false,
                'data' => [
                    [
                        'usercode' => 'STU901',
                        'admissionNo' => 'MNP/TEST/2026/001',
                        'fullName' => 'Dennis Mutua',
                        'gender' => 'Male',
                        'email' => 'dmutua@example.edu',
                        'phoneNumber' => '+254700112233',
                        'nationalId' => '39102938',
                        'department' => 'Building & Civil Engineering',
                        'programmeName' => 'Diploma in Civil Engineering',
                        'studyLevel' => 'Diploma',
                        'status' => 'ACTIVE',
                        'isActive' => true,
                        'fee_balance' => 1500.00,
                    ],
                    [
                        'usercode' => 'STU902',
                        'admissionNo' => 'MNP/TEST/2026/002',
                        'fullName' => 'Brenda Chebet',
                        'gender' => 'Female',
                        'email' => 'bchebet@example.edu',
                        'department' => 'Applied Sciences',
                        'status' => 'ACTIVE',
                        'isActive' => true,
                        'fee_balance' => 0.00,
                    ]
                ]
            ], 200),
        ]);

        $service = new ErpMainApiService();
        $res = $service->pullStudentPage(1, 100);

        $this->assertTrue($res['success']);
        $this->assertEquals(2, $res['synced_count']);
        $this->assertFalse($res['hasNextPage']);

        $this->assertDatabaseHas('erp_persons', [
            'reg_no' => 'MNP/TEST/2026/001',
            'first_name' => 'Dennis',
            'last_name' => 'Mutua',
            'department' => 'Building & Civil Engineering',
        ]);
    }

    /**
     * Test Staff API endpoint pull per ExternalSyncApiController guide.
     * Route: /staff/getstaffs with X-Api-Key and pagination.
     */
    public function test_pull_staff_page_per_external_sync_guide()
    {
        Http::fake([
            '*/api/staff/getstaffs*' => Http::response([
                'success' => true,
                'endpoint' => 'staff',
                'page' => 1,
                'pageSize' => 100,
                'totalCount' => 1,
                'totalPages' => 1,
                'hasNextPage' => false,
                'hasPreviousPage' => false,
                'data' => [
                    [
                        'usercode' => 'STF801',
                        'employeeNo' => 'MNP/EMP/8821',
                        'fullName' => 'Prof. Alex Mwangi',
                        'gender' => 'Male',
                        'email' => 'amwangi@example.edu',
                        'department' => 'Electrical Engineering',
                        'jobTitle' => 'Senior Lecturer',
                        'jobCategory' => 'Teaching Staff',
                        'employmentCategory' => 'Permanent',
                        'isActive' => true,
                    ]
                ]
            ], 200),
        ]);

        $service = new ErpMainApiService();
        $res = $service->pullStaffPage(1, 100);

        $this->assertTrue($res['success']);
        $this->assertEquals(1, $res['synced_count']);

        $this->assertDatabaseHas('erp_persons', [
            'reg_no' => 'MNP/EMP/8821',
            'first_name' => 'Prof.',
            'last_name' => 'Alex Mwangi',
            'category' => 'staff',
            'job_title' => 'Senior Lecturer',
        ]);
    }

    /**
     * Test Auto-Sync Trigger Action and Cron Schedule Settings.
     */
    public function test_trigger_auto_sync_and_cron_settings()
    {
        $superadmin = User::where('role', 'super_admin')->first();

        Http::fake([
            '*/api/student/getstudents*' => Http::response([
                'success' => true,
                'totalCount' => 1,
                'totalPages' => 1,
                'hasNextPage' => false,
                'data' => [
                    [
                        'admissionNo' => 'MNP/SYNC/001',
                        'firstName' => 'Sync',
                        'lastName' => 'Student',
                        'status' => 'ACTIVE',
                        'isActive' => true,
                    ]
                ]
            ], 200),
            '*/api/staff/getstaffs*' => Http::response([
                'success' => true,
                'totalCount' => 1,
                'totalPages' => 1,
                'hasNextPage' => false,
                'data' => [
                    [
                        'employeeNo' => 'MNP/SYNC/STF01',
                        'firstName' => 'Sync',
                        'lastName' => 'Staff',
                        'isActive' => true,
                    ]
                ]
            ], 200),
        ]);

        // Trigger Auto-Sync
        $triggerResponse = $this->actingAs($superadmin)->post('/dashboard/members/sync/trigger');
        $triggerResponse->assertRedirect();
        $triggerResponse->assertSessionHas('success');

        // Update Cron Schedule Settings
        $cronResponse = $this->actingAs($superadmin)->post('/dashboard/members/sync/cron-settings', [
            'frequency_preset' => 'hourly',
            'cron_expression' => '0 * * * *',
            'default_page_size' => 150,
            'auto_sync_enabled' => '1',
            'sync_students' => '1',
            'sync_staff' => '1',
        ]);

        $cronResponse->assertRedirect();
        $cronResponse->assertSessionHas('success');

        $this->assertDatabaseHas('erp_sync_schedules', [
            'frequency_preset' => 'hourly',
            'cron_expression' => '0 * * * *',
            'default_page_size' => 150,
            'auto_sync_enabled' => true,
        ]);
    }

    /**
     * Test Live Progress Puller step endpoint (AJAX).
     */
    public function test_live_pull_step_endpoint_returns_json()
    {
        $superadmin = User::where('role', 'super_admin')->first();

        Http::fake([
            '*/api/student/getstudents*' => Http::response([
                'success' => true,
                'endpoint' => 'students',
                'page' => 1,
                'pageSize' => 50,
                'totalCount' => 150,
                'totalPages' => 3,
                'hasNextPage' => true,
                'data' => [
                    [
                        'admissionNo' => 'MNP/LIVE/001',
                        'firstName' => 'Live',
                        'lastName' => 'Tester',
                        'department' => 'Computing',
                        'status' => 'ACTIVE',
                        'isActive' => true,
                    ]
                ]
            ], 200),
        ]);

        $response = $this->actingAs($superadmin)->postJson('/dashboard/members/sync/live-pull-step', [
            'entity' => 'student',
            'page' => 1,
            'page_size' => 50,
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('page', 1);
        $response->assertJsonPath('totalPages', 3);
        $response->assertJsonPath('hasNextPage', true);
        $response->assertJsonPath('progress_percent', 33);
        $response->assertJsonPath('synced_count', 1);
    }

    /**
     * Live puller requests 1,000 records per page from the ERP by default,
     * and the redesigned batch puller modal renders.
     */
    public function test_live_pull_defaults_to_1000_records_per_page_and_modal_renders()
    {
        $superadmin = User::where('role', 'super_admin')->first();

        Http::fake([
            '*/api/student/getstudents*' => Http::response([
                'success' => true,
                'page' => 1,
                'pageSize' => 1000,
                'totalCount' => 510598,
                'totalPages' => 511,
                'hasNextPage' => true,
                'data' => [
                    ['admissionNo' => 'MNP/BATCH/001', 'firstName' => 'Batch', 'lastName' => 'One', 'isActive' => true],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($superadmin)->postJson('/dashboard/members/sync/live-pull-step', [
            'entity' => 'student',
            'page' => 1,
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('pageSize', 1000);
        $response->assertJsonPath('totalPages', 511);
        $response->assertJsonPath('totalCount', 510598);

        Http::assertSent(fn ($request) => str_contains($request->url(), 'pageSize=1000'));

        $page = $this->actingAs($superadmin)->get('/dashboard');
        $page->assertSee('Interactive Live Batch Puller', false);
        $page->assertSee('Synced in Run');
        $page->assertSee('Pages Finished');
        $page->assertSee('Total ERP Count');
        $page->assertSee('Start Live Sync');
        $page->assertSee('Done &amp; Refresh', false);

        ErpPerson::whereIn('reg_no', [
            'MNP/TEST/2026/001',
            'MNP/TEST/2026/002',
            'MNP/EMP/8821',
            'MNP/SYNC/001',
            'MNP/SYNC/STF01',
            'MNP/LIVE/001',
            'MNP/BATCH/001',
        ])->delete();
    }

    /**
     * Test that pulling /student/getstudents and /staff/getstaffs via ERP Main API Configuration
     * maps all ExternalSyncApiController fields (admissionNo/employeeNo, names, email, department,
     * student/staff group, and GateID) to the Member Management Directory columns.
     */
    public function test_erp_student_and_staff_pull_maps_all_member_directory_columns()
    {
        $superadmin = User::where('role', 'super_admin')->first();

        Http::fake([
            '*/api/student/getstudents*' => Http::response([
                'success' => true,
                'endpoint' => 'student/getstudents',
                'page' => 1,
                'pageSize' => 1000,
                'totalCount' => 1,
                'totalPages' => 1,
                'hasNextPage' => false,
                'hasPreviousPage' => false,
                'data' => [
                    [
                        'usercode' => 'STU/DIR/2026',
                        'admissionNo' => 'MNP/DEG/2026/099',
                        'names' => 'Amina Wanjiru Hassan',
                        'gender' => 'Female',
                        'email' => 'ahassan@student.mnp.ac.ke',
                        'phoneNumber' => '+254712345678',
                        'nationalId' => '40112233',
                        'classCode' => 'BTECH-CS-26',
                        'programmeCode' => 'BTECH/CS',
                        'programmeName' => 'Bachelor of Technology in Computer Science',
                        'department' => 'Computing & Informatics',
                        'studyLevel' => 'Undergraduate Degree',
                        'year' => 2,
                        'semester' => 1,
                        'intake' => 'SEPT 2025',
                        'campus' => 'Main Campus',
                        'status' => 'ACTIVE',
                        'isClosed' => false,
                        'isActive' => true,
                    ],
                    [
                        'usercode' => 'STU/CLOSED/2021',
                        'admissionNo' => 'MNP/CLOSED/2021/001',
                        'names' => 'Inactive Closed Student',
                        'department' => 'Business Studies',
                        'status' => 'ACTIVE',
                        'isClosed' => true,
                        'isActive' => false,
                    ],
                ],
            ], 200),
            '*/api/staff/getstaffs*' => Http::response([
                'success' => true,
                'endpoint' => 'staff/getstaffs',
                'page' => 1,
                'pageSize' => 1000,
                'totalCount' => 1,
                'totalPages' => 1,
                'hasNextPage' => false,
                'hasPreviousPage' => false,
                'data' => [
                    [
                        'usercode' => 'STF/DIR/2026',
                        'employeeNo' => 'MNP/STF/2099',
                        'names' => 'Eng. Samuel Otieno Ouma',
                        'gender' => 'Male',
                        'email' => 'souma@staff.mnp.ac.ke',
                        'phoneNumber' => '+254722998877',
                        'nationalId' => '22334455',
                        'department' => 'Mechanical & Automotive Engineering',
                        'section' => 'Workshops',
                        'jobTitle' => 'Chief Principal Trainer',
                        'jobCategory' => 'Teaching Staff',
                        'employmentCategory' => 'Permanent & Pensionable',
                        'hireDate' => '2020-01-15',
                        'terminationDate' => null,
                        'isActive' => true,
                    ],
                ],
            ], 200),
        ]);

        // Trigger Auto-Sync from the Member Management Directory (return_tab=members)
        $syncResp = $this->actingAs($superadmin)->post('/dashboard/members/sync/trigger', [
            'return_tab' => 'members',
        ]);
        $syncResp->assertRedirect('/dashboard#members');
        $syncResp->assertSessionHas('success');

        $student = ErpPerson::where('reg_no', 'MNP/DEG/2026/099')->with(['group', 'personMap'])->first();
        $this->assertNotNull($student);
        // Inactive/closed student must NOT be pulled
        $this->assertNull(ErpPerson::where('reg_no', 'MNP/CLOSED/2021/001')->first());
        $this->assertEquals('Amina', $student->first_name);
        $this->assertEquals('Wanjiru Hassan', $student->last_name);
        $this->assertEquals('Amina Wanjiru Hassan', $student->full_name);
        $this->assertEquals('ahassan@student.mnp.ac.ke', $student->email);
        $this->assertEquals('Computing & Informatics', $student->department);
        $this->assertEquals('student', $student->category);
        $this->assertNotNull($student->personMap);
        $this->assertNotEmpty($student->gate_id);

        $staff = ErpPerson::where('reg_no', 'MNP/STF/2099')->with(['group', 'personMap'])->first();
        $this->assertNotNull($staff);
        $this->assertEquals('Eng. Samuel Otieno Ouma', $staff->full_name);
        $this->assertEquals('souma@staff.mnp.ac.ke', $staff->email);
        $this->assertEquals('Mechanical & Automotive Engineering', $staff->department);
        $this->assertEquals('staff', $staff->category);
        $this->assertNotNull($staff->personMap);
        $this->assertNotEmpty($staff->gate_id);

        // Verify the Member Management Directory renders all mapped columns for both records
        $dirPage = $this->actingAs($superadmin)->get('/dashboard#members');
        $dirPage->assertStatus(200);
        $dirPage->assertSee('MNP/DEG/2026/099');
        $dirPage->assertSee('Amina Wanjiru Hassan');
        $dirPage->assertSee('ahassan@student.mnp.ac.ke');
        $dirPage->assertSee('Computing &amp; Informatics', false);
        $dirPage->assertSee($student->gate_id);

        $dirPage->assertSee('MNP/STF/2099');
        $dirPage->assertSee('Eng. Samuel Otieno Ouma');
        $dirPage->assertSee('souma@staff.mnp.ac.ke');
        $dirPage->assertSee('Mechanical &amp; Automotive Engineering', false);
        $dirPage->assertSee($staff->gate_id);

        // Clean up temporary test persons and maps
        \App\Models\AccessPersonMap::whereIn('erp_person_id', [$student->id, $staff->id])->delete();
        ErpPerson::whereIn('id', [$student->id, $staff->id])->delete();
    }

    /**
     * Test ZKTeco hardware adapter sync buttons and endpoint execution.
     */
    public function test_sync_to_zkteco_hardware_and_ui_buttons()
    {
        $superadmin = User::where('role', 'super_admin')->first();

        // 1. Dashboard UI verification for ZKTeco buttons
        $response = $this->actingAs($superadmin)->get('/dashboard');
        $response->assertStatus(200);

        // Verification of Member Directory and ERP Sync buttons
        $response->assertSee('Sync to ZKTeco');
        $response->assertSee('Sync ZK');
        $response->assertSee('http://biotimedxb.com:8007');
        $response->assertSee('Log in to BioTime');

        // 2. Test bulk sync to ZKTeco endpoint
        $postBulk = $this->actingAs($superadmin)->post('/dashboard/members/sync-zkteco', [
            'category' => 'all',
            'return_tab' => 'members',
        ]);
        $postBulk->assertRedirect('/dashboard#members');

        // 3. Test single member sync to ZKTeco endpoint
        $firstPerson = ErpPerson::first();
        if ($firstPerson) {
            $postSingle = $this->actingAs($superadmin)->post('/dashboard/members/sync-zkteco', [
                'person_id' => $firstPerson->id,
                'return_tab' => 'members',
            ]);
            $postSingle->assertRedirect('/dashboard#members');
        }
    }

    /**
     * Test synchronization of student/staff (e.g. PSC/002/2026) to ZKTeco server:
     * - Replaces assigned gate ID (zk_person_id) from dummy placeholder with server ID / PIN.
     * - Maps all data cleanly to the ZKBio CVSecurity Personnel form fields.
     */
    public function test_synchronize_student_to_zkteco_server_replaces_assigned_gate_id_with_server_id_and_maps_fields(): void
    {
        $superadmin = User::firstOrCreate(
            ['email' => 'superadmin_sync_test@optigate.test'],
            [
                'name' => 'Sync Superadmin',
                'password' => bcrypt('Password123!'),
                'role' => 'SUPERADMIN',
                'is_active' => true,
            ]
        );

        // Ensure ZKBio settings
        $settings = AccessSettings::firstOrCreate(
            ['stack_type' => 'zkbio'],
            [
                'base_url' => 'https://zkbiocvs.zkteco.com',
                'allowed_level' => 'Test0000',
                'is_active' => true,
                'is_enabled' => true,
            ]
        );

        // Target student/staff: PSC/002/2026 (Victor George Miruka)
        $person = ErpPerson::updateOrCreate(
            ['reg_no' => 'PSC/002/2026'],
            [
                'full_name' => 'Victor George Miruka',
                'first_name' => 'Victor George',
                'last_name' => 'Miruka',
                'gender' => 'Male',
                'phone' => '0740610810',
                'national_id' => '36721822',
                'email' => 'mirukavictor17@gmail.com',
                'department' => 'BUILDING AND CIVIL ENGINEERING',
                'category' => 'staff',
                'enrolment_status' => 'ACTIVE',
                'biometric_enrolled' => false,
            ]
        );

        // Initial mapping with internal placeholder ZK_P_...
        $map = AccessPersonMap::updateOrCreate(
            ['erp_person_id' => $person->id],
            [
                'zk_person_id' => 'ZK_P_' . str_pad((string)$person->id, 5, '0', STR_PAD_LEFT),
                'stack_type' => 'zkbio',
                'last_state' => 'UNKNOWN',
            ]
        );

        $this->assertEquals('ZK_P_' . str_pad((string)$person->id, 5, '0', STR_PAD_LEFT), $person->gate_id);

        // Trigger single member sync via OptiGateSyncService / Controller
        $syncService = new \App\Services\OptiGateSyncService($settings);
        $result = $syncService->syncMembersToZKTeco(null, $person->id, $superadmin);

        $this->assertTrue($result['success']);
        $this->assertEquals(1, $result['synced_count']);
        $this->assertEquals('PSC/002/2026', $result['gate_id']);

        // Verify main ERP system Database Records are NOT mutated during synchronization
        $person->refresh();
        $this->assertFalse((bool)$person->biometric_enrolled);
        $this->assertEquals('ZK_P_' . str_pad((string)$person->id, 5, '0', STR_PAD_LEFT), $person->personMap->zk_person_id);

        // Also verify via HTTP AJAX endpoint
        $ajaxResponse = $this->actingAs($superadmin)->postJson('/dashboard/members/sync-zkteco', [
            'person_id' => $person->id,
            'return_tab' => 'members',
        ]);

        $ajaxResponse->assertStatus(200);
        $ajaxResponse->assertJson([
            'success' => true,
            'synced_count' => 1,
        ]);
    }

    /**
     * Test push student ACEI/01856/25J to CVSecurity system for access control management on click Sync ZK.
     */
    public function test_push_student_acei_01856_25j_to_cvsecurity_system_on_click_sync_zk(): void
    {
        $superadmin = User::firstOrCreate(
            ['email' => 'superadmin_cvs_test@optigate.test'],
            [
                'name' => 'CVSecurity Superadmin',
                'password' => bcrypt('Password123!'),
                'role' => 'SUPERADMIN',
                'is_active' => true,
            ]
        );

        // Ensure ZKBio CVSecurity settings with Test0000 access level
        $settings = AccessSettings::first();
        if ($settings) {
            $settings->update([
                'stack_type' => 'zkbio',
                'base_url' => 'https://zkbiocvs.zkteco.com',
                'allowed_level' => 'Test0000',
                'is_active' => true,
                'is_enabled' => true,
            ]);
        } else {
            $settings = AccessSettings::create([
                'stack_type' => 'zkbio',
                'base_url' => 'https://zkbiocvs.zkteco.com',
                'allowed_level' => 'Test0000',
                'is_active' => true,
                'is_enabled' => true,
            ]);
        }

        // Target student: ACEI/01856/25J (Ali Imran)
        $student = ErpPerson::updateOrCreate(
            ['reg_no' => 'ACEI/01856/25J'],
            [
                'full_name' => 'Ali Imran',
                'first_name' => 'Ali',
                'last_name' => 'Imran',
                'gender' => 'Male',
                'phone' => '0741155719',
                'national_id' => '647196504',
                'email' => 'p@gmail.com',
                'department' => 'ELECTRICAL INSTALLATION LEVEL 4 (MODULAR)',
                'course' => 'ELECTRICAL INSTALLATION LEVEL 4 (MODULAR)',
                'category' => 'student',
                'enrolment_status' => 'ACTIVE',
                'fee_balance' => 0.00,
                'allowed_balance' => 5000.00,
                'has_hold' => false,
                'is_reported' => true,
            ]
        );

        // Map initial gate id as placeholder
        AccessPersonMap::updateOrCreate(
            ['erp_person_id' => $student->id],
            [
                'zk_person_id' => 'ZK_P_' . $student->id,
                'stack_type' => 'zkbio',
                'last_state' => 'UNKNOWN',
            ]
        );

        // 1. Test clicking "Sync ZK" via JSON AJAX endpoint
        $response = $this->actingAs($superadmin)->postJson('/dashboard/members/sync-zkteco', [
            'person_id' => $student->id,
            'return_tab' => 'members',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'synced_count' => 1,
            'allowed_count' => 1,
            'gate_id' => 'ACEI/01856/25J',
        ]);

        // 2. Verify main ERP Database Records (erp_persons, access_person_map) were NOT mutated during sync
        $student->refresh();
        $this->assertFalse((bool)$student->biometric_enrolled);
        $this->assertEquals('ZK_P_' . $student->id, $student->personMap->zk_person_id);

        // 3. Verify Member Directory view renders the student and Sync ZK button with AJAX trigger
        $viewResponse = $this->actingAs($superadmin)->get('/dashboard#members');
        $viewResponse->assertStatus(200);
        $viewResponse->assertSee('ACEI/01856/25J');
        $viewResponse->assertSee('Ali Imran');
        $viewResponse->assertSee('Sync ZK');
        $viewResponse->assertSee("syncSingleMemberToZk(event, {$student->id})", false);
    }

    /**
     * Test ERP pull skips inactive, completed, graduated, suspended, or terminated students and staff.
     */
    public function test_pull_skips_inactive_or_completed_students_and_staff()
    {
        $superadmin = User::where('role', 'super_admin')->first();

        // 1. Mock student API response with 1 active and 5 inactive/completed/graduated students
        Http::fake([
            '*/api/student/getstudents*' => Http::response([
                'success' => true,
                'endpoint' => 'students',
                'page' => 1,
                'pageSize' => 100,
                'totalCount' => 6,
                'totalPages' => 1,
                'hasNextPage' => false,
                'data' => [
                    [
                        'admissionNo' => 'MNP/TEST/ACT/01',
                        'fullName' => 'Active Student',
                        'status' => 'ACTIVE',
                        'isActive' => true,
                    ],
                    [
                        'admissionNo' => 'MNP/TEST/GRAD/01',
                        'fullName' => 'Graduated Student',
                        'enrolmentStatus' => 'GRADUATED',
                    ],
                    [
                        'admissionNo' => 'MNP/TEST/COMP/01',
                        'fullName' => 'Completed Student',
                        'classStatus' => 'COMPLETED',
                    ],
                    [
                        'admissionNo' => 'MNP/TEST/SUSP/01',
                        'fullName' => 'Suspended Student',
                        'status' => 'SUSPENDED',
                    ],
                    [
                        'admissionNo' => 'MNP/TEST/INACT/01',
                        'fullName' => 'Inactive Student',
                        'isActive' => false,
                    ],
                    [
                        'admissionNo' => 'MNP/TEST/CLOSED/01',
                        'fullName' => 'Closed Student',
                        'isClosed' => true,
                    ],
                ]
            ], 200),
            '*/api/staff/getstaffs*' => Http::response([
                'success' => true,
                'endpoint' => 'staff',
                'page' => 1,
                'pageSize' => 100,
                'totalCount' => 5,
                'totalPages' => 1,
                'hasNextPage' => false,
                'data' => [
                    [
                        'employeeNo' => 'MNP/EMP/ACT/01',
                        'fullName' => 'Active Lecturer',
                        'status' => 'ACTIVE',
                        'isActive' => true,
                    ],
                    [
                        'employeeNo' => 'MNP/EMP/TERM/01',
                        'fullName' => 'Terminated Staff',
                        'employmentStatus' => 'TERMINATED',
                    ],
                    [
                        'employeeNo' => 'MNP/EMP/RES/01',
                        'fullName' => 'Resigned Staff',
                        'jobStatus' => 'RESIGNED',
                    ],
                    [
                        'employeeNo' => 'MNP/EMP/DATE/01',
                        'fullName' => 'Expired Staff',
                        'terminationDate' => '2020-01-01',
                    ],
                    [
                        'employeeNo' => 'MNP/EMP/INACT/01',
                        'fullName' => 'Inactive Staff',
                        'isActive' => false,
                    ],
                ]
            ], 200),
        ]);

        $service = new ErpMainApiService();

        // Pull students with onlyActive = true
        $studentRes = $service->pullStudentPage(1, 100, null, null, true);
        $this->assertTrue($studentRes['success']);
        $this->assertEquals(1, $studentRes['synced_count']);
        $this->assertEquals(5, $studentRes['skipped_inactive_count']);

        $this->assertDatabaseHas('erp_persons', ['reg_no' => 'MNP/TEST/ACT/01']);
        $this->assertDatabaseMissing('erp_persons', ['reg_no' => 'MNP/TEST/GRAD/01']);
        $this->assertDatabaseMissing('erp_persons', ['reg_no' => 'MNP/TEST/COMP/01']);
        $this->assertDatabaseMissing('erp_persons', ['reg_no' => 'MNP/TEST/SUSP/01']);
        $this->assertDatabaseMissing('erp_persons', ['reg_no' => 'MNP/TEST/INACT/01']);
        $this->assertDatabaseMissing('erp_persons', ['reg_no' => 'MNP/TEST/CLOSED/01']);

        // Pull staff with onlyActive = true
        $staffRes = $service->pullStaffPage(1, 100, null, null, true);
        $this->assertTrue($staffRes['success']);
        $this->assertEquals(1, $staffRes['synced_count']);
        $this->assertEquals(4, $staffRes['skipped_inactive_count']);

        $this->assertDatabaseHas('erp_persons', ['reg_no' => 'MNP/EMP/ACT/01']);
        $this->assertDatabaseMissing('erp_persons', ['reg_no' => 'MNP/EMP/TERM/01']);
        $this->assertDatabaseMissing('erp_persons', ['reg_no' => 'MNP/EMP/RES/01']);
        $this->assertDatabaseMissing('erp_persons', ['reg_no' => 'MNP/EMP/DATE/01']);
        $this->assertDatabaseMissing('erp_persons', ['reg_no' => 'MNP/EMP/INACT/01']);

        // Test live pull step endpoint enforces only_active
        $liveResponse = $this->actingAs($superadmin)->postJson('/dashboard/members/sync/live-pull-step', [
            'entity' => 'student',
            'page' => 1,
            'page_size' => 100,
            'only_active' => true,
        ]);
        $liveResponse->assertStatus(200);
        $liveResponse->assertJsonPath('success', true);
        $liveResponse->assertJsonPath('synced_count', 1);
        $liveResponse->assertJsonPath('skipped_inactive_count', 5);

        // Verify status filter renders in dashboard view
        $viewResponse = $this->actingAs($superadmin)->get('/dashboard#members');
        $viewResponse->assertStatus(200);
        $viewResponse->assertSee('erp_sync_status_filter');
        $viewResponse->assertSee('Active Members Only');
    }

    /**
     * Test pulling lecturers with national ID, payroll number, or default C#/SQL termination dates.
     */
    public function test_pull_lecturers_with_national_id_or_default_termination_date()
    {
        Http::fake([
            '*/api/staff/getstaffs*' => Http::response([
                'success' => true,
                'endpoint' => 'staff',
                'page' => 1,
                'pageSize' => 100,
                'totalCount' => 2,
                'totalPages' => 1,
                'hasNextPage' => false,
                'data' => [
                    [
                        // Lecturer with nationalId '27219696' and default C# DateTime.MinValue
                        'idNumber' => '27219696',
                        'nationalId' => '27219696',
                        'fullName' => 'Dr. James Murithi',
                        'department' => 'Computing & Informatics',
                        'jobTitle' => 'Senior Lecturer',
                        'jobCategory' => 'Teaching Staff',
                        'terminationDate' => '0001-01-01T00:00:00',
                        'isActive' => null, // Legacy null value
                    ],
                    [
                        // Lecturer with payrollNo / pfNo
                        'payrollNo' => 'PF/9021',
                        'fullName' => 'Grace Muthoni',
                        'department' => 'Electrical Engineering',
                        'jobTitle' => 'Lecturer',
                        'terminationDate' => '1900-01-01',
                    ],
                ]
            ], 200),
        ]);

        $service = new ErpMainApiService();
        $res = $service->pullStaffPage(1, 100, null, null, true);

        $this->assertTrue($res['success']);
        $this->assertEquals(2, $res['synced_count']);
        $this->assertEquals(0, $res['skipped_inactive_count']);

        $this->assertDatabaseHas('erp_persons', [
            'reg_no' => '27219696',
            'national_id' => '27219696',
            'enrolment_status' => 'ACTIVE',
            'category' => 'staff',
        ]);

        $this->assertDatabaseHas('erp_persons', [
            'reg_no' => 'PF/9021',
            'enrolment_status' => 'ACTIVE',
            'category' => 'staff',
        ]);
    }

    /**
     * Test single pull from ERP endpoint (/dashboard/members/sync/single-pull)
     * pulls only the matching staff or student record even when upstream returns a multi-record page.
     */
    public function test_single_pull_from_erp_pulls_individual_staff_or_student()
    {
        $superadmin = User::where('role', 'super_admin')->first();

        Http::fake([
            '*/api/staff/getstaffs*' => Http::response([
                'success' => true,
                'endpoint' => 'staff',
                'page' => 1,
                'pageSize' => 500,
                'totalCount' => 2,
                'totalPages' => 1,
                'hasNextPage' => false,
                'data' => [
                    [
                        'employeeNo' => '27219696',
                        'usercode' => '27219696',
                        'nationalId' => '27219696',
                        'fullName' => 'Enoch Otuoma',
                        'department' => 'Administration',
                        'jobTitle' => 'Ict Manager',
                        'isActive' => 1,
                    ],
                    [
                        'employeeNo' => 'OTHER/9999',
                        'fullName' => 'Unrelated Staff',
                        'department' => 'Finance',
                        'isActive' => 1,
                    ],
                ],
            ], 200),
        ]);

        ErpPerson::where('reg_no', 'OTHER/9999')->delete();

        $response = $this->actingAs($superadmin)->postJson('/dashboard/members/sync/single-pull', [
            'identifier' => '27219696',
            'entity' => 'staff',
            'source' => 'api',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('synced_count', 1);
        $response->assertJsonPath('record.reg_no', '27219696');
        $response->assertJsonPath('record.name', 'Enoch Otuoma');
        $response->assertJsonPath('record.category', 'staff');

        $this->assertDatabaseHas('erp_persons', [
            'reg_no' => '27219696',
            'first_name' => 'Enoch',
            'last_name' => 'Otuoma',
            'category' => 'staff',
        ]);

        // Ensure unrelated records on the same page were NOT ingested during single pull
        $this->assertDatabaseMissing('erp_persons', [
            'reg_no' => 'OTHER/9999',
        ]);
    }
}
