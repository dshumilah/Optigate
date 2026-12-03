<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AccessSettings;
use App\Models\ErpPerson;
use App\Models\AccessOverride;
use App\Models\AccessTransaction;
use App\Models\AccessAuditLog;
use App\Services\AccessPolicyEngine;
use App\Services\OptiGateSyncService;
use App\Services\ZKTeco\AccessControlFactory;
use Carbon\Carbon;

class AccessController extends Controller
{
    /**
     * GET /api/access/settings
     */
    public function getSettings()
    {
        $settings = AccessSettings::first();
        return response()->json([
            'success' => true,
            'settings' => [
                'stack_type' => $settings->stack_type,
                'base_url' => $settings->base_url,
                'auth_type' => $settings->auth_type,
                'allowed_level' => $settings->allowed_level,
                'devices' => $settings->devices,
                'sync_mode' => $settings->sync_mode,
                'nightly_time' => $settings->nightly_time,
                'dry_run' => $settings->dry_run,
                'max_blocks_per_run' => $settings->max_blocks_per_run,
                'grace_days' => $settings->grace_days,
                'updated_at' => $settings->updated_at,
            ]
        ]);
    }

    /**
     * PUT /api/access/settings
     */
    public function updateSettings(Request $request)
    {
        $settings = AccessSettings::first() ?? new AccessSettings();
        $settings->fill($request->only([
            'stack_type', 'base_url', 'auth_type', 'allowed_level', 'devices',
            'sync_mode', 'nightly_time', 'dry_run', 'max_blocks_per_run', 'grace_days'
        ]));

        if ($request->has('credentials')) {
            $settings->credentials_enc = $request->input('credentials');
        }

        $settings->save();

        return response()->json([
            'success' => true,
            'message' => 'Settings updated successfully',
        ]);
    }

    /**
     * POST /api/access/test-connection
     */
    public function testConnection()
    {
        $settings = AccessSettings::first();
        $adapter = AccessControlFactory::make($settings);
        $ok = $adapter->testConnection();

        return response()->json([
            'success' => $ok,
            'stack_type' => $adapter->getStackName(),
            'message' => $ok ? 'Connected successfully' : 'Failed to reach ZKTeco endpoint',
        ]);
    }

    /**
     * POST /api/access/sync
     */
    public function runSync(Request $request)
    {
        $dryRun = $request->boolean('dry_run', false);
        $syncService = new OptiGateSyncService();
        $result = $syncService->runFullReconciliation(auth()->user(), $dryRun);

        return response()->json($result);
    }

    /**
     * GET /api/access/persons/{id}/status
     */
    public function getPersonStatus($id)
    {
        $person = ErpPerson::with('activeOverride')->where('id', $id)->orWhere('reg_no', $id)->firstOrFail();
        $engine = new AccessPolicyEngine();
        $decision = $engine->decide($person, Carbon::now(), 'API_QUERY', false);

        return response()->json([
            'person' => [
                'id' => $person->id,
                'reg_no' => $person->reg_no,
                'name' => $person->full_name,
                'enrolment_status' => $person->enrolment_status,
                'fee_balance' => (float) $person->fee_balance,
                'allowed_balance' => (float) $person->allowed_balance,
                'has_hold' => (bool) $person->has_hold,
            ],
            'decision' => $decision->toArray(),
        ]);
    }

    /**
     * POST /api/access/overrides
     */
    public function createOverride(Request $request)
    {
        $validated = $request->validate([
            'erp_person_id' => 'required|exists:erp_persons,id',
            'reason' => 'required|string|max:500',
            'valid_from' => 'nullable|date',
            'valid_to' => 'required|date|after:valid_from',
        ]);

        $override = AccessOverride::create([
            'erp_person_id' => $validated['erp_person_id'],
            'requested_by' => auth()->id() ?? 1,
            'reason' => $validated['reason'],
            'valid_from' => $validated['valid_from'] ?? now(),
            'valid_to' => $validated['valid_to'],
            'status' => 'PENDING',
        ]);

        return response()->json([
            'success' => true,
            'override' => $override,
        ], 201);
    }

    /**
     * POST /api/access/overrides/{id}/approve
     */
    public function approveOverride(Request $request, $id)
    {
        $override = AccessOverride::with('person')->findOrFail($id);
        $override->status = 'APPROVED';
        $override->approved_by = auth()->id() ?? 1;
        $override->approval_notes = $request->input('notes', 'Approved via API');
        $override->save();

        $syncService = new OptiGateSyncService();
        $syncService->reconcilePerson($override->person, now(), auth()->user(), 'API_OVERRIDE_APPROVED');

        return response()->json([
            'success' => true,
            'message' => 'Override approved and gate access granted',
            'override' => $override,
        ]);
    }

    /**
     * GET /api/access/transactions
     */
    public function getTransactions(Request $request)
    {
        $transactions = AccessTransaction::with(['person', 'device'])
            ->orderBy('event_time', 'desc')
            ->paginate($request->input('per_page', 50));

        return response()->json($transactions);
    }

    /**
     * GET /api/access/audit
     */
    public function getAudit(Request $request)
    {
        $audit = AccessAuditLog::orderBy('created_at', 'desc')
            ->paginate($request->input('per_page', 50));

        return response()->json($audit);
    }
}
