<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\ErpMainApiService;
use App\Models\IntegrationApiConfig;

class TestErpApi extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'optigate:test-erp-api {--url= : Target ERP Main API URL} {--sync : Attempt student data sync}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test connection and handshake to ERP Main API module (defaults to configured database base_url or http://localhost:1084/api)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $config = IntegrationApiConfig::where('code', 'ERP_MAIN_API')
            ->orWhere('base_url', 'like', '%1084%')
            ->orWhere('base_url', 'like', '%1083%')
            ->first();

        $targetUrl = $this->option('url') ?: ($config?->base_url ?: 'http://localhost:1084/api');

        $this->info("=========================================================================");
        $this->info("   OptiGate - ERP Main API Integration Test Runner");
        $this->info("   Target Endpoint: {$targetUrl}");
        $this->info("=========================================================================");

        if ($config) {
            $this->line("Configuration Record: [{$config->code}] {$config->name}");
            $this->line("Status: {$config->status} | Auth: {$config->auth_type} | Environment: {$config->environment}");
        }

        $service = new ErpMainApiService($config);

        $this->line("\n[1/2] Initiating HTTP handshake probe to {$targetUrl}...");
        $result = $service->testConnection($targetUrl);

        if ($result['success']) {
            $this->info("✓ " . $result['message']);
            $this->line("Roundtrip Latency: {$result['latency_ms']} ms");
        } else {
            $this->warn("! " . $result['message']);
            $this->line("Note: Verify that the ERP service on IIS is running and listening on the configured port.");
        }

        if ($this->option('sync')) {
            $this->line("\n[2/2] Attempting student record synchronization from ERP...");
            $syncResult = $service->syncStudents();
            if ($syncResult['success']) {
                $this->info("✓ " . $syncResult['message']);
            } else {
                $this->warn("! " . $syncResult['message']);
            }
        }

        $this->info("\nTest run completed.");
        return 0;
    }
}
