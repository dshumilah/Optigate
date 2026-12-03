<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\ErpMainApiService;
use App\Models\ErpPerson;
use App\Models\AccessPersonMap;
use App\Models\AccessDecision;
use App\Models\AccessOverride;
use App\Models\AccessTransaction;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SyncAttendanceApiCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'attendance:sync-api 
                            {--entity=all : Entity to pull: all, student, or staff}
                            {--page-size=1000 : Number of records per batch page (default 1,000)}
                            {--limit=1000000 : Maximum total records to ingest}
                            {--all : Pull all pages until exhaustion}
                            {--include-inactive : Include inactive and completed records (default is active members only)}
                            {--clean : Clean table and reset cache pointers before syncing}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Ingest ERP member records using Client-Orchestrated Paged Streaming with Zero-Timeout chunked upserts';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info("=========================================================================");
        $this->info("   OptiGate - Client-Orchestrated Paged Streaming Batch Ingestion Engine  ");
        $this->info("   Target Scale: > 500,000 Records | Zero-Timeout Chunked Upserts (100)  ");
        $this->info("=========================================================================");

        $entityChoice = strtolower($this->option('entity') ?: 'all');
        $pageSize = min(10000, max(1, (int) $this->option('page-size')));
        $limit = max(1, (int) $this->option('limit'));
        $pullAll = $this->option('all');
        $cleanFirst = $this->option('clean');
        $onlyActive = !$this->option('include-inactive');

        if ($cleanFirst) {
            $this->warn("Performing Clean Table & Pointer Reset...");
            DB::transaction(function () {
                AccessPersonMap::query()->delete();
                AccessDecision::query()->delete();
                AccessOverride::query()->delete();
                AccessTransaction::query()->delete();
                ErpPerson::query()->delete();
            });
            Cache::forget('member_sync_next_page');
            Cache::forget('member_last_sync_count');
            Cache::forget('member_last_sync_pages');
            Cache::forget('member_sync_state');
            $this->info("✔ Clean complete: Local table reset, cache pointers returned to Page 1.");
        }

        $service = new ErpMainApiService();
        if (!$service->isConfiguredAndActive()) {
            $this->error("✖ ERP Main API configuration is disabled or not set as active in Integration settings.");
            return Command::FAILURE;
        }

        $this->line("ERP Base URL: " . $service->getBaseUrl());
        $this->line("Batch Page Size: {$pageSize} records/page | Target Limit: " . number_format($limit));
        $this->newLine();

        $entities = match ($entityChoice) {
            'student', 'students' => ['student'],
            'staff' => ['staff'],
            default => ['student', 'staff'],
        };

        $totalSyncedAcrossRun = 0;
        $totalPagesFinished = 0;
        $runStartTime = microtime(true);

        foreach ($entities as $entity) {
            $page = 1;
            $hasNext = true;
            $entitySynced = 0;
            $entityTotalApi = null;
            $entityPagesTotal = null;

            $this->info(">>> Starting Stream: " . strtoupper($entity) . " Records <<<");

            while ($hasNext && $totalSyncedAcrossRun < $limit) {
                $pageStart = microtime(true);
                $this->output->write("Processing " . strtoupper($entity) . " Page {$page}... ");

                if ($entity === 'staff') {
                    $result = $service->pullStaffPage($page, $pageSize, null, null, $onlyActive);
                } else {
                    $result = $service->pullStudentPage($page, $pageSize, null, null, $onlyActive);
                }

                $pageSecs = round(microtime(true) - $pageStart, 2);

                if (!$result['success']) {
                    $this->error("FAILED ({$pageSecs}s)");
                    $this->error("   Reason: " . ($result['message'] ?? 'Unknown error'));
                    break;
                }

                $recordsSynced = $result['records_synced'] ?? $result['synced_count'] ?? 0;
                $entitySynced += $recordsSynced;
                $totalSyncedAcrossRun += $recordsSynced;
                $totalPagesFinished++;

                if ($entityTotalApi === null) {
                    $entityTotalApi = (int) ($result['total_api_count'] ?? $result['totalCount'] ?? 0);
                    $entityPagesTotal = (int) ($result['totalPages'] ?? 1);
                }

                $pct = $entityTotalApi > 0 ? min(100, round(($entitySynced / $entityTotalApi) * 100, 1)) : 100;
                $skippedInactive = (int) ($result['skipped_inactive_count'] ?? 0);
                $skipMsg = $skippedInactive > 0 ? " ({$skippedInactive} inactive skipped)" : "";

                $this->info("✔ {$recordsSynced} active upserted in {$pageSecs}s{$skipMsg} [{$entitySynced}/" . number_format($entityTotalApi) . " - {$pct}%]");

                $hasNext = !empty($result['hasNextPage']) && ($page < $entityPagesTotal);
                if (!$pullAll && $page >= 1) {
                    // If not --all, stop after 1 page unless limit allows
                }

                $page++;

                // Yield 100ms for garbage collection
                usleep(100000);
            }

            $this->line("Finished {$entity}: " . number_format($entitySynced) . " records ingested across " . ($page - 1) . " page(s).");
            $this->newLine();
        }

        $totalElapsed = round(microtime(true) - $runStartTime, 2);
        $rate = $totalElapsed > 0 ? round($totalSyncedAcrossRun / $totalElapsed) : 0;

        $this->info("=========================================================================");
        $this->info("✔ Paged Ingestion Complete: " . number_format($totalSyncedAcrossRun) . " records ingested in {$totalElapsed}s (~" . number_format($rate) . " rec/s)");
        $this->info("  Total Pages Processed: {$totalPagesFinished}");
        $this->info("=========================================================================");

        return Command::SUCCESS;
    }
}
