<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IClockController;

/*
|--------------------------------------------------------------------------
| Web Routes - OptiGate Access Control
|--------------------------------------------------------------------------
*/

// 1. Landing & Authentication
Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->name('password.forgot');
Route::post('/login/biometric', [AuthController::class, 'biometricLogin'])->name('login.biometric');
Route::get('/login/sso', [AuthController::class, 'ssoLogin'])->name('login.sso');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/api/portal/public-config', [LandingController::class, 'getPublicConfig'])->name('portal.public_config');

// 2. Public Self-Service Portals (Modals on Landing Page)
Route::post('/public/check-status', [LandingController::class, 'checkAccessStatus'])->name('public.check_status');
Route::post('/public/fee-clearance', [LandingController::class, 'getFeeClearance'])->name('public.fee_clearance');
Route::post('/public/biometric-enrolment', [LandingController::class, 'getBiometricEnrolment'])->name('public.biometric_enrolment');
Route::post('/public/entry-history', [LandingController::class, 'getEntryHistory'])->name('public.entry_history');
Route::post('/public/support-ticket', [LandingController::class, 'submitSupportTicket'])->name('public.support_ticket');

// 3. Authenticated Administrative & Operator Dashboard
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/dashboard/scan-turnstile', [DashboardController::class, 'scanTurnstile'])->name('dashboard.scan_turnstile');
    Route::post('/dashboard/members', [DashboardController::class, 'storeMember'])->name('dashboard.members.store');
    Route::put('/dashboard/members/{id}', [DashboardController::class, 'updateMember'])->name('dashboard.members.update');
    Route::post('/dashboard/persons/{id}/toggle-access', [DashboardController::class, 'toggleGateAccess'])->name('dashboard.persons.toggle_access');
    Route::post('/dashboard/persons/{id}/toggle-hold', [DashboardController::class, 'toggleHold'])->name('dashboard.persons.toggle_hold');
    Route::post('/dashboard/overrides/request', [DashboardController::class, 'requestOverride'])->name('dashboard.overrides.request');
    Route::post('/dashboard/overrides/{id}/action', [DashboardController::class, 'handleOverrideAction'])->name('dashboard.overrides.action');
    Route::post('/dashboard/settings', [DashboardController::class, 'updateSettings'])->name('dashboard.settings.update');
    Route::post('/dashboard/settings/test-connection', [DashboardController::class, 'testConnection'])->name('dashboard.settings.test_connection');
    Route::post('/dashboard/sync/run', [DashboardController::class, 'runSync'])->name('dashboard.sync.run');
    
    // Integration Submodules (ZKTeco, Suprema, Central ERP API)
    Route::post('/dashboard/integration/api-configs', [DashboardController::class, 'storeApiConfig'])->name('dashboard.integration.api_configs.store');
    Route::post('/dashboard/integration/api-configs/{id}/update', [DashboardController::class, 'updateApiConfig'])->name('dashboard.integration.api_configs.update');
    Route::delete('/dashboard/integration/api-configs/{id}', [DashboardController::class, 'deleteApiConfig'])->name('dashboard.integration.api_configs.delete');
    Route::post('/dashboard/integration/api-configs/{id}/test', [DashboardController::class, 'testApiConfig'])->name('dashboard.integration.api_configs.test');
    Route::post('/dashboard/integration/api-configs/{id}/probe', [DashboardController::class, 'probeApiEndpoint'])->name('dashboard.integration.api_configs.probe');
    Route::post('/dashboard/integration/api-configs/{id}/sync', [DashboardController::class, 'syncErpStudents'])->name('dashboard.integration.api_configs.sync');
    Route::post('/dashboard/integration/api-configs/{id}/activate', [DashboardController::class, 'activateApiConfig'])->name('dashboard.integration.api_configs.activate');
    Route::post('/dashboard/integration/api-configs/{id}/toggle', [DashboardController::class, 'toggleApiConfig'])->name('dashboard.integration.api_configs.toggle');
    Route::post('/dashboard/integration/suprema', [DashboardController::class, 'updateSupremaSettings'])->name('dashboard.integration.suprema.update');
    Route::post('/dashboard/integration/suprema/test', [DashboardController::class, 'testSupremaConnection'])->name('dashboard.integration.suprema.test');
    Route::post('/dashboard/integration/suprema/sync', [DashboardController::class, 'syncSupremaMembers'])->name('dashboard.integration.suprema.sync');

    // System User Management (Super Admin & Master Control)
    Route::post('/dashboard/users', [DashboardController::class, 'storeUser'])->name('dashboard.users.store');
    Route::post('/dashboard/users/{id}/update', [DashboardController::class, 'updateUser'])->name('dashboard.users.update');
    Route::post('/dashboard/users/{id}/reset-password', [DashboardController::class, 'resetUserPassword'])->name('dashboard.users.reset_password');
    Route::delete('/dashboard/users/{id}', [DashboardController::class, 'deleteUser'])->name('dashboard.users.delete');

    // Self-Service Profile & Password Reset for Logged-In User
    Route::post('/dashboard/profile/update', [DashboardController::class, 'updateOwnProfile'])->name('dashboard.profile.update');
    Route::post('/dashboard/profile/reset-password', [DashboardController::class, 'resetOwnPassword'])->name('dashboard.profile.reset_password');

    // Member Groups Management
    Route::post('/dashboard/member-groups', [DashboardController::class, 'storeMemberGroup'])->name('dashboard.member_groups.store');
    Route::post('/dashboard/member-groups/{id}/update', [DashboardController::class, 'updateMemberGroup'])->name('dashboard.member_groups.update');
    Route::delete('/dashboard/member-groups/{id}', [DashboardController::class, 'deleteMemberGroup'])->name('dashboard.member_groups.delete');

    // ERP Member Sync & Data Puller Submodule
    Route::post('/dashboard/members/sync/trigger', [DashboardController::class, 'triggerMemberSync'])->name('dashboard.members.sync.trigger');
    Route::post('/dashboard/members/sync/cron-settings', [DashboardController::class, 'updateSyncSchedule'])->name('dashboard.members.sync.cron_settings');
    Route::post('/dashboard/members/sync/bulk-pull', [DashboardController::class, 'bulkPullMemberData'])->name('dashboard.members.sync.bulk_pull');
    Route::post('/dashboard/members/sync/single-pull', [DashboardController::class, 'singlePullMember'])->name('dashboard.members.sync.single_pull');
    Route::post('/dashboard/members/sync/live-pull-step', [DashboardController::class, 'livePullStep'])->name('dashboard.members.sync.live_pull_step');
    Route::post('/dashboard/members/sync/live-push-step', [DashboardController::class, 'livePushStep'])->name('dashboard.members.sync.live_push_step');
    Route::post('/dashboard/members/sync-zkteco', [DashboardController::class, 'syncToZKTeco'])->name('dashboard.members.sync.zkteco');
    Route::post('/dashboard/members/clean-table', [DashboardController::class, 'cleanMembersTable'])->name('dashboard.members.clean_table');

    // Policy Module Configuration & Simulation
    Route::post('/dashboard/policies/save', [DashboardController::class, 'saveGatePolicy'])->name('dashboard.policies.save');
    Route::post('/dashboard/policies/reset', [DashboardController::class, 'resetGatePolicy'])->name('dashboard.policies.reset');
    Route::post('/dashboard/policies/prepopulate-erp', [DashboardController::class, 'prepopulatePolicyFromErp'])->name('dashboard.policies.prepopulate_erp');
    Route::post('/dashboard/policies/prepopulate-class-status', [DashboardController::class, 'prepopulateClassStatus'])->name('dashboard.policies.prepopulate_class_status');
    Route::get('/dashboard/policies/class-statuses', [DashboardController::class, 'prepopulateClassStatus'])->name('dashboard.policies.class_statuses');
    Route::post('/dashboard/policies/test-person', [DashboardController::class, 'testPersonPolicy'])->name('dashboard.policies.test_person');
    Route::get('/dashboard/policies/impact-preview', [DashboardController::class, 'getImpactPreview'])->name('dashboard.policies.impact_preview');

    // Member Gate Access Diagnostic Check
    Route::get('/dashboard/members/{id}/check-status', [DashboardController::class, 'checkMemberStatus'])->name('dashboard.members.check_status');

    // Advanced Reports Module
    Route::post('/dashboard/reports/generate', [DashboardController::class, 'generateReport'])->name('dashboard.reports.generate');
    Route::get('/dashboard/reports/export', [DashboardController::class, 'exportReport'])->name('dashboard.reports.export');

    // Gate Operations Suite (Phase 1, 2, 3)
    Route::post('/dashboard/gates/remote-control', [DashboardController::class, 'gateRemoteControl'])->name('dashboard.gates.remote_control');
    Route::get('/dashboard/gates/live-feed', [DashboardController::class, 'getLiveGateFeed'])->name('dashboard.gates.live_feed');
    Route::post('/dashboard/gates/devices/pull', [DashboardController::class, 'pullConnectedDevices'])->name('dashboard.gates.devices.pull');
    Route::get('/dashboard/gates/verify-credential', [DashboardController::class, 'verifyCredential'])->name('dashboard.gates.verify_credential');
    Route::post('/dashboard/gates/anti-passback/toggle', [DashboardController::class, 'toggleAntiPassback'])->name('dashboard.gates.anti_passback.toggle');
    Route::post('/dashboard/visitors/register', [DashboardController::class, 'registerVisitor'])->name('dashboard.visitors.register');
    Route::post('/dashboard/visitors/{id}/checkout', [DashboardController::class, 'checkoutVisitor'])->name('dashboard.visitors.checkout');
    Route::post('/dashboard/incidents/report', [DashboardController::class, 'reportIncident'])->name('dashboard.incidents.report');
    Route::post('/dashboard/incidents/{id}/resolve', [DashboardController::class, 'resolveIncident'])->name('dashboard.incidents.resolve');
});

// 4. Standalone Push (ADMS) Device Protocol Endpoints
Route::any('/iclock/cdata', [IClockController::class, 'cdata'])->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class]);
Route::any('/iclock/getrequest', [IClockController::class, 'getrequest'])->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class]);
Route::any('/iclock/devicecmd', [IClockController::class, 'devicecmd'])->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class]);
