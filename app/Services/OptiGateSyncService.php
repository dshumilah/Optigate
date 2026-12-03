<?php

namespace App\Services;

use App\Models\ErpPerson;
use App\Models\AccessSettings;
use App\Models\AccessPersonMap;
use App\Models\AccessAuditLog;
use App\Models\User;
use App\Services\ZKTeco\AccessControlFactory;
use App\Services\ZKTeco\AccessControlInterface;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Exception;

class OptiGateSyncService
{
    protected AccessSettings $settings;
    protected AccessPolicyEngine $policyEngine;
    protected AccessControlInterface $adapter;

    public function __construct(?AccessSettings $settings = null)
    {
        $this->settings = $settings ?? AccessSettings::first() ?? new AccessSettings();
        $hasDirtyOverrides = $settings !== null && $this->settings->isDirty(['stack_type', 'base_url', 'credentials_enc', 'allowed_level', 'auth_type']);
        if (!$hasDirtyOverrides && method_exists($this->settings, 'getActiveConnection')) {
            $activeConn = $this->settings->getActiveConnection();
            if (!empty($activeConn)) {
                if (!empty($activeConn['stack_type'])) {
                    $this->settings->stack_type = $activeConn['stack_type'];
                }
                if (!empty($activeConn['base_url'])) {
                    $this->settings->base_url = $activeConn['base_url'];
                }
                if (!empty($activeConn['allowed_level'])) {
                    $this->settings->allowed_level = $activeConn['allowed_level'];
                }
                if (!empty($activeConn['auth_type'])) {
                    $this->settings->auth_type = $activeConn['auth_type'];
                }
                if (!empty($activeConn['username'])) {
                    $this->settings->credentials_enc = $activeConn['username'] . ':' . ($activeConn['password'] ?? '');
                }
            }
        }
        $this->policyEngine = new AccessPolicyEngine($this->settings);
        $this->adapter = AccessControlFactory::make($this->settings);
    }

    public function getAdapter(): AccessControlInterface
    {
        return $this->adapter;
    }

    public function getSettings(): AccessSettings
    {
        return $this->settings;
    }

    /**
     * Reconcile a single person between ERP policy decision and ZKTeco hardware state.
     * Idempotent: called on fee payment, enrolment change, hold toggle, or nightly sync.
     */
    public function reconcilePerson(ErpPerson $person, ?Carbon $today = null, ?User $actor = null, string $source = 'EVENT_HOOK', ?bool $forceDryRun = null): array
    {
        $today = $today ?? Carbon::now();
        $dryRun = $forceDryRun ?? (bool) $this->settings->dry_run;

        // 1. Evaluate policy
        $decision = $this->policyEngine->decide($person, $today, $source);

        // 2. Locate or create person map
        $map = AccessPersonMap::firstOrCreate(
            ['erp_person_id' => $person->id],
            [
                'zk_person_id' => 'ZK_P_' . str_pad($person->id, 5, '0', STR_PAD_LEFT),
                'stack_type' => $this->settings->stack_type ?? 'zkbio',
                'last_state' => 'UNKNOWN',
            ]
        );

        $currentState = $map->last_state;
        $targetState = $decision->isAllowed() ? 'ALLOWED' : 'BLOCKED';

        $actionTaken = 'NO_CHANGE';
        $error = null;

        if ($currentState !== $targetState) {
            if ($dryRun) {
                $actionTaken = "WOULD_{$targetState}";
                Log::info("OptiGate Sync [DRY-RUN]: Would change person {$person->reg_no} from {$currentState} to {$targetState}. Reason: {$decision->message}");
            } else {
                try {
                    // Make sure person exists on ZKTeco with complete field mapping
                    $this->adapter->upsertPerson([
                        'id' => $map->zk_person_id,
                        'erp_person_id' => $person->id,
                        'reg_no' => $person->reg_no,
                        'name' => $person->full_name,
                        'first_name' => $person->first_name,
                        'last_name' => $person->last_name,
                        'gender' => $person->gender,
                        'phone' => $person->phone,
                        'national_id' => $person->national_id,
                        'department' => $person->department,
                        'category' => $person->category,
                        'email' => $person->email,
                        'card' => $person->card_no ?? '',
                    ]);

                    // Replace dummy internal placeholder with server Personnel ID
                    if (str_starts_with((string) $map->zk_person_id, 'ZK_P_')) {
                        $map->zk_person_id = (string) $person->reg_no;
                    }

                    if ($targetState === 'ALLOWED') {
                        $this->adapter->allow($map->zk_person_id);
                    } else {
                        $this->adapter->block($map->zk_person_id, $decision->reasonCode);
                    }

                    $map->last_state = $targetState;
                    $map->last_synced_at = now();
                    $map->last_error = null;
                    $map->save();

                    $actionTaken = $targetState;

                    // Audit Log
                    AccessAuditLog::log(
                        $actor,
                        "PERSON_SYNC_{$targetState}",
                        "Person {$person->reg_no} ({$person->full_name})",
                        ['state' => $currentState],
                        ['state' => $targetState, 'reason_code' => $decision->reasonCode, 'details' => $decision->message]
                    );
                } catch (Exception $e) {
                    $error = $e->getMessage();
                    $map->last_error = $error;
                    $map->save();
                    Log::error("OptiGate Sync error for {$person->reg_no}: " . $error);
                }
            }
        } else {
            // If already matching state, ensure dummy placeholder ZK_P_ is updated to server Personnel ID
            if (str_starts_with((string) $map->zk_person_id, 'ZK_P_')) {
                $map->zk_person_id = (string) $person->reg_no;
            }
            $map->last_synced_at = now();
            $map->save();
        }

        return [
            'person_id' => $person->id,
            'reg_no' => $person->reg_no,
            'name' => $person->full_name,
            'decision' => $decision->decision,
            'reason_code' => $decision->reasonCode,
            'reason_message' => $decision->message,
            'current_state' => $currentState,
            'target_state' => $targetState,
            'action_taken' => $actionTaken,
            'dry_run' => $dryRun,
            'error' => $error,
        ];
    }

    /**
     * Run full reconciliation across all active ERP persons.
     * Enforces max_blocks_per_run safety brake.
     */
    public function runFullReconciliation(?User $actor = null, ?bool $forceDryRun = null): array
    {
        @ini_set('memory_limit', '512M');
        $dryRun = $forceDryRun ?? (bool) $this->settings->dry_run;
        $maxBlocks = (int) ($this->settings->max_blocks_per_run ?? 50);
        $today = Carbon::now();

        $persons = ErpPerson::all();
        $totalPersons = $persons->count();

        // Pass 1: Pre-calculate decisions to check safety brake
        $intendedBlocks = 0;
        $reconciliationPlan = [];

        foreach ($persons as $person) {
            $decision = $this->policyEngine->decide($person, $today, 'NIGHTLY_SYNC', false);
            $map = AccessPersonMap::where('erp_person_id', $person->id)->first();
            $currentState = $map?->last_state ?? 'UNKNOWN';

            $targetState = $decision->isAllowed() ? 'ALLOWED' : 'BLOCKED';
            $isNewBlock = ($currentState === 'ALLOWED' && $targetState === 'BLOCKED');

            if ($isNewBlock) {
                $intendedBlocks++;
            }

            $reconciliationPlan[] = [
                'person' => $person,
                'decision' => $decision,
                'map' => $map,
                'currentState' => $currentState,
                'targetState' => $targetState,
                'isNewBlock' => $isNewBlock,
            ];
        }

        // Safety brake evaluation
        if ($intendedBlocks > $maxBlocks) {
            $msg = "SAFETY BRAKE TRIPPED: Run would block {$intendedBlocks} persons, which exceeds the max allowed threshold ({$maxBlocks}). Aborting live changes to prevent accidental mass lockout. Please review policy or run with dry-run.";
            Log::critical($msg);

            AccessAuditLog::log(
                $actor,
                'SAFETY_BRAKE_ABORT',
                'Nightly Full Reconciliation',
                null,
                ['intended_blocks' => $intendedBlocks, 'max_blocks' => $maxBlocks, 'message' => $msg]
            );

            return [
                'success' => false,
                'tripped_safety_brake' => true,
                'message' => $msg,
                'intended_blocks' => $intendedBlocks,
                'max_blocks_threshold' => $maxBlocks,
                'total_processed' => $totalPersons,
                'dry_run' => $dryRun,
                'results' => [],
            ];
        }

        // Pass 2: Execute actual reconciliation
        $results = [];
        $appliedAllows = 0;
        $appliedBlocks = 0;
        $unchanged = 0;

        foreach ($reconciliationPlan as $plan) {
            $res = $this->reconcilePerson($plan['person'], $today, $actor, 'NIGHTLY_SYNC', $dryRun);
            $results[] = $res;

            if ($res['action_taken'] === 'ALLOWED' || $res['action_taken'] === 'WOULD_ALLOWED') {
                $appliedAllows++;
            } elseif ($res['action_taken'] === 'BLOCKED' || $res['action_taken'] === 'WOULD_BLOCKED') {
                $appliedBlocks++;
            } else {
                $unchanged++;
            }
        }

        AccessAuditLog::log(
            $actor,
            'FULL_RECONCILIATION_COMPLETED',
            'All ERP Persons',
            null,
            [
                'total' => $totalPersons,
                'allows' => $appliedAllows,
                'blocks' => $appliedBlocks,
                'unchanged' => $unchanged,
                'dry_run' => $dryRun,
            ]
        );

        return [
            'success' => true,
            'tripped_safety_brake' => false,
            'message' => "Reconciliation completed successfully. Processed {$totalPersons} persons. (" . ($dryRun ? 'DRY RUN' : 'LIVE') . ")",
            'total_processed' => $totalPersons,
            'allows' => $appliedAllows,
            'blocks' => $appliedBlocks,
            'unchanged' => $unchanged,
            'dry_run' => $dryRun,
            'results' => $results,
        ];
    }

    /**
     * Synchronize a specific batch/chunk of ErpPerson records directly to ZKTeco hardware / software.
     * Ultra-fast vector processing designed for 500,000+ member scale in seconds.
     */
    public function syncPersonsBatch(iterable $persons, ?User $actor = null): array
    {
        $today = Carbon::now();
        $syncedCount = 0;
        $allowedCount = 0;
        $blockedCount = 0;
        $errors = [];
        $mapUpdates = [];
        $now = now()->toDateTimeString();

        // 1. In-memory vector policy decision pass
        $batchDecisions = [];
        foreach ($persons as $person) {
            $decision = $this->policyEngine->decide($person, $today, 'ZKTECO_DIRECT_SYNC', true);
            $targetState = $decision->isAllowed() ? 'ALLOWED' : 'BLOCKED';
            $batchDecisions[$person->id] = [
                'person' => $person,
                'targetState' => $targetState,
                'decision' => $decision,
            ];
        }

        // 2. Delegate to adapter batch synchronization if supported
        if (method_exists($this->adapter, 'syncErpPersonsBatch')) {
            $batchResult = $this->adapter->syncErpPersonsBatch($batchDecisions);
            $syncedCount = $batchResult['synced_count'] ?? count($batchDecisions);
            $allowedCount = $batchResult['allowed_count'] ?? 0;
            $blockedCount = $batchResult['blocked_count'] ?? 0;
            $errors = $batchResult['errors'] ?? [];
        } else {
            foreach ($batchDecisions as $pId => $item) {
                $person = $item['person'];
                $targetState = $item['targetState'];

                if (method_exists($this->adapter, 'syncErpPerson')) {
                    $res = $this->adapter->syncErpPerson($person, $targetState);
                    if ($res['success']) {
                        $syncedCount++;
                        if ($targetState === 'ALLOWED') $allowedCount++; else $blockedCount++;
                    } else {
                        $errors[] = "{$person->reg_no}: {$res['message']}";
                    }
                } else {
                    $res = $this->reconcilePerson($person, $today, $actor, 'ZKTECO_DIRECT_SYNC', false);
                    if (empty($res['error'])) {
                        $syncedCount++;
                        if ($targetState === 'ALLOWED') $allowedCount++; else $blockedCount++;
                    } else {
                        $errors[] = "{$person->reg_no}: {$res['error']}";
                    }
                }
            }
        }

        // 3. Ultra-fast bulk update of AccessPersonMap
        $stackName = strtolower($this->adapter->getStackName());
        $pIds = array_keys($batchDecisions);

        if (!empty($pIds)) {
            if (\Illuminate\Support\Facades\DB::getDriverName() === 'sqlite') {
                try {
                    \Illuminate\Support\Facades\DB::statement('PRAGMA synchronous = NORMAL;');
                    \Illuminate\Support\Facades\DB::statement('PRAGMA journal_mode = WAL;');
                } catch (\Throwable $t) {}
            }

            \Illuminate\Support\Facades\DB::transaction(function () use ($batchDecisions, $pIds, $stackName, $now) {
                // Find existing maps in chunks of 500
                $existingMapPersonIds = [];
                foreach (array_chunk($pIds, 500) as $chunkPIds) {
                    foreach (AccessPersonMap::whereIn('erp_person_id', $chunkPIds)->pluck('erp_person_id')->all() as $id) {
                        $existingMapPersonIds[$id] = true;
                    }
                }

                $allowedExistingIds = [];
                $blockedExistingIds = [];
                $toInsert = [];

                foreach ($batchDecisions as $pId => $item) {
                    $person = $item['person'];
                    $targetState = $item['targetState'];
                    $zkPin = (string) $person->reg_no;

                    if (isset($existingMapPersonIds[$pId])) {
                        if ($targetState === 'ALLOWED') {
                            $allowedExistingIds[] = $pId;
                        } else {
                            $blockedExistingIds[] = $pId;
                        }
                    } else {
                        $toInsert[] = [
                            'erp_person_id' => $pId,
                            'zk_person_id' => $zkPin,
                            'stack_type' => $stackName,
                            'last_state' => $targetState,
                            'last_synced_at' => $now,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }

                // Batch update existing ALLOWED in chunks of 500
                foreach (array_chunk($allowedExistingIds, 500) as $chunkAllowed) {
                    AccessPersonMap::whereIn('erp_person_id', $chunkAllowed)->update([
                        'stack_type' => $stackName,
                        'last_state' => 'ALLOWED',
                        'last_synced_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                // Batch update existing BLOCKED in chunks of 500
                foreach (array_chunk($blockedExistingIds, 500) as $chunkBlocked) {
                    AccessPersonMap::whereIn('erp_person_id', $chunkBlocked)->update([
                        'stack_type' => $stackName,
                        'last_state' => 'BLOCKED',
                        'last_synced_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                // Batch insert missing mappings in chunks of 500
                if (!empty($toInsert)) {
                    foreach (array_chunk($toInsert, 500) as $chunkInsert) {
                        AccessPersonMap::insert($chunkInsert);
                    }
                }
            });
        }

        return [
            'success' => $syncedCount > 0 || empty($errors),
            'synced_count' => $syncedCount,
            'allowed_count' => $allowedCount,
            'blocked_count' => $blockedCount,
            'errors' => $errors,
        ];
    }

    /**
     * Push and synchronize ERP members (all, by category, or a single member) directly to ZKTeco hardware / BioTime.
     */
    public function syncMembersToZKTeco(?string $category = null, ?int $personId = null, ?User $actor = null): array
    {
        if (!empty($this->settings->devices) && method_exists($this->settings, 'hasEnabledConnection') && !$this->settings->hasEnabledConnection()) {
            return [
                'success' => false,
                'synced_count' => 0,
                'allowed_count' => 0,
                'blocked_count' => 0,
                'stack' => null,
                'endpoint' => null,
                'errors' => ['No active and enabled ZKTeco hardware/software connection is configured.'],
                'message' => 'Synchronization blocked: No active and enabled ZKTeco hardware/software connection is configured. Please enable a connection under ZKTeco Hardware & Adapter Connections.',
            ];
        }

        $today = Carbon::now();
        $query = ErpPerson::query();

        if ($personId !== null) {
            $query->where('id', $personId);
            $person = $query->first();
            if (!$person) {
                return [
                    'success' => false,
                    'synced_count' => 0,
                    'allowed_count' => 0,
                    'blocked_count' => 0,
                    'errors' => ['Member not found.'],
                    'message' => 'Member not found.',
                ];
            }

            $decision = $this->policyEngine->decide($person, $today, 'ZKTECO_DIRECT_SYNC', true);
            $targetState = $decision->isAllowed() ? 'ALLOWED' : 'BLOCKED';

            if (method_exists($this->adapter, 'syncErpPerson')) {
                $res = $this->adapter->syncErpPerson($person, $targetState);
            } else {
                $res = $this->reconcilePerson($person, $today, $actor, 'ZKTECO_DIRECT_SYNC', false);
            }

            $stackName = strtoupper($this->adapter->getStackName());
            $baseUrl = method_exists($this->adapter, 'getBaseUrl')
                ? $this->adapter->getBaseUrl()
                : ($this->settings->base_url ?: 'https://zkbiocvs.zkteco.com');

            return [
                'success' => $res['success'] ?? empty($res['error']),
                'stack' => strtolower($this->adapter->getStackName()),
                'endpoint' => $baseUrl,
                'synced_count' => ($res['success'] ?? empty($res['error'])) ? 1 : 0,
                'allowed_count' => $targetState === 'ALLOWED' ? 1 : 0,
                'blocked_count' => $targetState === 'BLOCKED' ? 1 : 0,
                'person_id' => $person->id,
                'reg_no' => $person->reg_no,
                'gate_id' => $res['gate_id'] ?? $person->gate_id,
                'current_decision' => $person->current_decision,
                'message' => $res['message'] ?? ($res['success'] ? "Member {$person->reg_no} synced successfully." : "Failed to sync member {$person->reg_no}."),
            ];
        }

        if (!empty($category) && in_array(strtolower($category), ['student', 'staff'])) {
            $query->where('category', strtolower($category));
        }

        $syncedCount = 0;
        $allowedCount = 0;
        $blockedCount = 0;
        $errors = [];

        // High-Throughput Chunked Sync: 1,000 records per chunk (prioritizing staff first)
        $query->orderByRaw("CASE WHEN LOWER(category) = 'staff' THEN 0 ELSE 1 END ASC")
            ->orderBy('id', 'asc')
            ->chunk(1000, function ($chunk) use (&$syncedCount, &$allowedCount, &$blockedCount, &$errors, $actor) {
            $batchResult = $this->syncPersonsBatch($chunk, $actor);
            $syncedCount += $batchResult['synced_count'];
            $allowedCount += $batchResult['allowed_count'];
            $blockedCount += $batchResult['blocked_count'];
            if (!empty($batchResult['errors'])) {
                $errors = array_merge($errors, $batchResult['errors']);
            }
        });

        $stackName = strtoupper($this->adapter->getStackName());
        $baseUrl = method_exists($this->adapter, 'getBaseUrl')
            ? $this->adapter->getBaseUrl()
            : ($this->settings->base_url ?: 'https://zkbiocvs.zkteco.com');
        $activeConn = method_exists($this->settings, 'getActiveConnection') ? $this->settings->getActiveConnection() : [];

        AccessAuditLog::log(
            $actor,
            'ZKTECO_MEMBER_SYNC',
            $personId ? "Member ID {$personId}" : "Directory Sync ({$stackName})",
            null,
            [
                'stack' => $stackName,
                'endpoint' => $baseUrl,
                'synced_count' => $syncedCount,
                'allowed' => $allowedCount,
                'blocked' => $blockedCount,
                'errors' => array_slice($errors, 0, 5),
            ]
        );

        $ok = $syncedCount > 0 || empty($errors);
        $msg = $ok
            ? "ZKTeco ({$stackName} @ {$baseUrl}) Sync Completed: {$syncedCount} member(s) synchronized ({$allowedCount} ALLOWED, {$blockedCount} BLOCKED)."
            : "ZKTeco ({$stackName} @ {$baseUrl}) Sync Notice: " . implode(' | ', array_slice($errors, 0, 2));

        $resPayload = [
            'success' => $ok,
            'stack' => strtolower($this->adapter->getStackName()),
            'endpoint' => $baseUrl,
            'active_connection' => $activeConn['name'] ?? $stackName,
            'synced_count' => $syncedCount,
            'allowed_count' => $allowedCount,
            'blocked_count' => $blockedCount,
            'errors' => $errors,
            'message' => $msg,
        ];

        if ($personId !== null && isset($person)) {
            $resPayload['person_id'] = $person->id;
            $resPayload['reg_no'] = $person->reg_no;
            $resPayload['gate_id'] = $res['gate_id'] ?? $person->gate_id;
            $resPayload['current_decision'] = $person->current_decision;
        }

        return $resPayload;
    }
}
