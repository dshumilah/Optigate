<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\AccessSettings;
use App\Services\ZKTeco\AccessControlFactory;

class OptiGateTestConnectionCommand extends Command
{
    protected $signature = 'optigate:test-connection';
    protected $description = 'Test connectivity to the configured ZKTeco hardware / server stack';

    public function handle()
    {
        $settings = AccessSettings::first();
        if (!$settings) {
            $this->error("Access settings not configured. Please run seeders or configure in admin.");
            return Command::FAILURE;
        }

        $this->info("Stack Type: " . $settings->stack_type);
        $this->info("Target Base URL: " . ($settings->base_url ?? 'N/A'));
        $this->info("Testing connection to ZKTeco adapter...");

        $adapter = AccessControlFactory::make($settings);
        $status = $adapter->testConnection();

        if ($status) {
            $this->info("SUCCESS: Successfully verified connection to {$adapter->getStackName()} adapter.");
            return Command::SUCCESS;
        } else {
            $this->error("FAILED: Could not establish connection to {$adapter->getStackName()} adapter.");
            return Command::FAILURE;
        }
    }
}
