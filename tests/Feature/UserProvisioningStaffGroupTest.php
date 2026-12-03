<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\ErpPerson;
use App\Models\MemberGroup;

class UserProvisioningStaffGroupTest extends TestCase
{
    protected User $superadmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superadmin = User::firstOrCreate(
            ['email' => 'admin@optigate.test'],
            [
                'name' => 'System Admin',
                'username' => 'sysadmin',
                'password' => bcrypt('Admin@123'),
                'role' => 'super_admin',
            ]
        );
    }

    public function test_provision_user_modal_renders_staff_groups_and_role_groups()
    {
        $response = $this->actingAs($this->superadmin)->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Pull from Staff Group (Recommended)');
        $response->assertSee('Link to Role Group');
        $response->assertSee('userStaffGroupSelect');
        $response->assertSee('userStaffPersonSelect');
        $response->assertSee('staffSearchInput');
        $response->assertSee('staffDropdownMenu');
        $response->assertSee('provision_role_group');
    }

    public function test_can_provision_operator_pulling_from_staff_and_linking_to_role_group()
    {
        $staffGroup = MemberGroup::firstOrCreate(
            ['code' => 'GRP_STAFF_FIN_TEST'],
            [
                'name' => 'Finance & Bursary Staff',
                'type' => 'staff',
                'description' => 'Test Finance Staff Group',
            ]
        );

        $staffPerson = ErpPerson::firstOrCreate(
            ['reg_no' => 'EMP/TEST/8899'],
            [
                'first_name' => 'Esther',
                'last_name' => 'Wanjiru',
                'category' => 'staff',
                'department' => 'Finance & Accounts',
                'email' => 'ewanjiru.test@optigate.mnp.ac.ke',
                'phone' => '+254712998877',
                'group_id' => $staffGroup->id,
            ]
        );

        $username = 'ewanjiru_' . time();
        $email = "ewanjiru_{$username}@optigate.mnp.ac.ke";

        $response = $this->actingAs($this->superadmin)->post('/dashboard/users', [
            'name' => 'Esther Wanjiru',
            'username' => $username,
            'email' => $email,
            'role' => 'finance_officer',
            'role_group' => 'finance',
            'erp_person_id' => $staffPerson->id,
            'member_group_id' => $staffGroup->id,
            'password' => 'SecurePass@2026',
            'phone' => '+254712998877',
            'mfa_enabled' => true,
        ]);

        $response->assertRedirect('/dashboard#users');

        $user = User::where('username', $username)->first();
        $this->assertNotNull($user);
        $this->assertEquals('finance_officer', $user->role);
        $this->assertEquals('finance', $user->role_group);
        $this->assertEquals($staffPerson->id, $user->erp_person_id);
        $this->assertEquals($staffGroup->id, $user->member_group_id);
        $this->assertEquals('Finance & Bursary Clearance', $user->resolved_role_group);
        $this->assertNotNull($user->person);
        $this->assertEquals('Esther Wanjiru', $user->person->full_name);
        $this->assertEquals('EMP/TEST/8899', $user->person->reg_no);
    }

    public function test_superadmin_can_edit_user_profile()
    {
        $operator = User::create([
            'name' => 'Original Name',
            'username' => 'orig_user_' . time(),
            'email' => 'orig_' . time() . '@optigate.test',
            'role' => 'gate_officer',
            'role_group' => 'operations',
            'password' => bcrypt('OldPass@123'),
            'phone' => '+254700000001',
            'mfa_enabled' => false,
        ]);

        $newUsername = 'updated_' . time();
        $newEmail = 'updated_' . time() . '@optigate.test';

        $response = $this->actingAs($this->superadmin)->post("/dashboard/users/{$operator->id}/update", [
            'name' => 'Updated Officer Name',
            'username' => $newUsername,
            'email' => $newEmail,
            'phone' => '+254799887766',
            'role' => 'it_admin',
            'role_group' => 'admin_it',
            'mfa_enabled' => true,
            'password' => 'NewPassword@2026',
            'password_confirmation' => 'NewPassword@2026',
        ]);

        $response->assertRedirect('/dashboard#users');
        $response->assertSessionHas('success');

        $operator->refresh();
        $this->assertEquals('Updated Officer Name', $operator->name);
        $this->assertEquals($newUsername, $operator->username);
        $this->assertEquals($newEmail, $operator->email);
        $this->assertEquals('+254799887766', $operator->phone);
        $this->assertEquals('it_admin', $operator->role);
        $this->assertEquals('admin_it', $operator->role_group);
        $this->assertTrue((bool)$operator->mfa_enabled);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('NewPassword@2026', $operator->password));
    }

    public function test_individual_logged_in_user_can_edit_own_profile_and_reset_password()
    {
        $staffUser = User::create([
            'name' => 'Staff Individual',
            'username' => 'staff_indiv_' . time(),
            'email' => 'staff_indiv_' . time() . '@optigate.test',
            'role' => 'staff',
            'role_group' => 'academic',
            'password' => bcrypt('InitialPass@123'),
            'phone' => '+254711111111',
            'mfa_enabled' => false,
        ]);

        // 1. Staff user edits own profile
        $updatedUsername = 'staff_new_' . time();
        $updatedEmail = 'staff_new_' . time() . '@optigate.test';

        $editResponse = $this->actingAs($staffUser)->post("/dashboard/users/{$staffUser->id}/update", [
            'name' => 'Staff Updated Name',
            'username' => $updatedUsername,
            'email' => $updatedEmail,
            'phone' => '+254722222222',
            'mfa_enabled' => true,
        ]);

        $editResponse->assertRedirect('/dashboard#users');
        $staffUser->refresh();
        $this->assertEquals('Staff Updated Name', $staffUser->name);
        $this->assertEquals($updatedUsername, $staffUser->username);
        $this->assertEquals($updatedEmail, $staffUser->email);
        $this->assertEquals('+254722222222', $staffUser->phone);
        // Role cannot be escalated by non-admin
        $this->assertEquals('staff', $staffUser->role);

        // 2. Staff user resets own password via user endpoint
        $resetResponse = $this->actingAs($staffUser)->post("/dashboard/users/{$staffUser->id}/reset-password", [
            'password' => 'StaffNewSecret@2026',
            'password_confirmation' => 'StaffNewSecret@2026',
        ]);
        $resetResponse->assertRedirect('/dashboard#users');
        $staffUser->refresh();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('StaffNewSecret@2026', $staffUser->password));

        // 3. Staff user resets password via self-service profile endpoint
        $selfServiceReset = $this->actingAs($staffUser)->post('/dashboard/profile/reset-password', [
            'password' => 'AnotherNewSecret@2026',
            'password_confirmation' => 'AnotherNewSecret@2026',
        ]);
        $selfServiceReset->assertRedirect();
        $staffUser->refresh();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('AnotherNewSecret@2026', $staffUser->password));
    }

    public function test_non_superadmin_cannot_edit_other_user_profile()
    {
        $user1 = User::create([
            'name' => 'Gate User 1',
            'username' => 'gate_u1_' . time(),
            'email' => 'gate_u1_' . time() . '@optigate.test',
            'role' => 'gate_officer',
            'password' => bcrypt('Pass@123'),
        ]);

        $user2 = User::create([
            'name' => 'Gate User 2',
            'username' => 'gate_u2_' . time(),
            'email' => 'gate_u2_' . time() . '@optigate.test',
            'role' => 'gate_officer',
            'password' => bcrypt('Pass@123'),
        ]);

        // user1 tries to edit user2
        $response = $this->actingAs($user1)->post("/dashboard/users/{$user2->id}/update", [
            'name' => 'Hacked Name',
            'username' => 'hacked_user',
            'email' => 'hacked@optigate.test',
        ]);

        $response->assertStatus(403);

        // user1 tries to reset user2's password
        $resetResponse = $this->actingAs($user1)->post("/dashboard/users/{$user2->id}/reset-password", [
            'password' => 'HackedPass@123',
            'password_confirmation' => 'HackedPass@123',
        ]);

        $resetResponse->assertStatus(403);
    }

    public function test_dashboard_ui_renders_edit_action_and_self_service_password_reset()
    {
        $response = $this->actingAs($this->superadmin)->get('/dashboard');
        $response->assertStatus(200);

        // Table ACTIONS column has Edit button
        $response->assertSee('openEditUserModal');
        $response->assertSee('Edit');

        // Modal for editing user profile exists
        $response->assertSee('editUserModal');
        $response->assertSee('Edit Operator Profile');

        // Self-service menu in profile dropdown
        $response->assertSee('openEditMyProfileModal');
        $response->assertSee('Edit My Profile');
        $response->assertSee('Reset / Change Password');
    }
}
