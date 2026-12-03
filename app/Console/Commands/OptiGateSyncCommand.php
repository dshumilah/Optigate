<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\OptiGateSyncService;

class OptiGateSyncCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'optigate:sync {--dry-run : Run reconciliation without modifying ZKTeco state} {--force : Bypass confirmation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reconcile ERP student/staff fee and enrolment status with ZKTeco gate access control';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info("==================================================");
        $this->info("   OptiGate Access Control Reconciliation Engine   ");
        $this->info("      Meru National Polytechnic - Gate Sync       ");
        $this->info("==================================================");

        $dryRunOpt = $this->option('dry-run');
        $syncService = new OptiGateSyncService();

        $forceDryRun = $dryRunOpt ? true : null;

        $this->line("Evaluating person policies against gate rules...");
        $result = $syncService->runFullReconciliation(null, $forceDryRun);

        if (!$result['success'] && ($result['tripped_safety_brake'] ?? false)) {
            $this->error($result['message']);
            return Command::FAILURE;
        }

        $this->info($result['message']);
        $this->table(
            ['Total', 'Allows', 'Blocks', 'Unchanged', 'Mode'],
            [[
                $result['total_processed'],
                $result['allows'],
                $result['blocks'],
                $result['unchanged'],
                $result['dry_run'] ? 'DRY-RUN (Safe)' : 'LIVE SYNC'
            ]]
        );

        return Command::SUCCESS;
    }
}
