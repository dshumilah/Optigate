<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\ErpMainApiService;
use App\Models\ErpSyncSchedule;

class ErpSyncCronCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'optigate:erp-sync-cron {--force : Force sync execution regardless of schedule enabled state}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Execute scheduled automated synchronization from ERP Main API (students & staff)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info("=========================================================================");
        $this->info("   OptiGate - Automated ERP Synchronization Cron Worker");
        $this->info("=========================================================================");

        $schedule = ErpSyncSchedule::first();
        $force = $this->option('force');

        if ($schedule && !$schedule->auto_sync_enabled && !$force) {
            $this->warn("Auto-sync is currently DISABLED in configuration. Use --force to override.");
            return 0;
        }

        $service = new ErpMainApiService();
        $this->line("Target ERP Endpoint: " . $service->getBaseUrl());
        $this->line("Initiating scheduled synchronization...");

        $res = $service->triggerAutoSync();

        if ($res['success']) {
            $this->info("✔ Auto-Sync executed successfully: {$res['message']}");
            $this->line("Students updated: {$res['students_count']} | Staff updated: {$res['staff_count']}");
            return 0;
        } else {
            $this->error("✖ Auto-Sync encounter error: {$res['message']}");
            return 1;
        }
    }
}
