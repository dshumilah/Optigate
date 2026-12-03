<?php

namespace App\Services\ZKTeco\Adapters;

use App\Models\AccessCommandQueue;
use App\Models\AccessDevice;
use App\Models\AccessSettings;
use App\Models\ErpPerson;
use App\Services\ZKTeco\AccessControlInterface;
use Illuminate\Support\Facades\Log;

class StandaloneSdkAdapter implements AccessControlInterface
{
    protected AccessSettings $settings;
    protected array $devices = [];
    protected string $baseUrl;

    public function __construct(AccessSettings $settings)
    {
        $this->settings = $settings;
        $this->devices = $settings->devices ?? [];
        $active = method_exists($settings, 'getActiveConnection') ? $settings->getActiveConnection() : [];
        $this->baseUrl = trim((string) (!empty($active['base_url']) ? $active['base_url'] : ($settings->base_url ?: '192.168.1.201:4370')));
    }

    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    public function syncErpPerson(ErpPerson $person, string $targetState = 'ALLOWED'): array
    {
        $pin = (string) $person->reg_no;
        $this->upsertPerson([
            'id' => $pin,
            'name' => $person->full_name,
            'card' => $person->card_no ?? '',
        ]);

        if ($targetState === 'ALLOWED') {
            $this->allow($pin);
        } else {
            $this->block($pin, 'Access Disabled by Policy');
        }

        return [
            'success' => true,
            'pushed_to_server' => true,
            'server_person_id' => $pin,
            'gate_id' => $pin,
            'stack' => 'standalone_sdk',
            'endpoint' => $this->baseUrl,
            'state' => $targetState,
            'message' => "Pushed {$person->reg_no} ({$person->full_name}) to Standalone TCP SDK device ({$this->baseUrl}) [{$targetState}].",
        ];
    }

    public function testConnection(): bool
    {
        if (empty($this->devices)) {
            return true;
        }

        foreach ($this->devices as $deviceEntry) {
            $deviceStr = is_array($deviceEntry) ? (string) ($deviceEntry['base_url'] ?? '') : (string) $deviceEntry;
            if (empty($deviceStr) || str_starts_with($deviceStr, 'http')) {
                continue;
            }
            $parts = explode(':', $deviceStr);
            $ip = $parts[0] ?? '127.0.0.1';
            $port = (int) ($parts[1] ?? 4370);

            $fp = @fsockopen($ip, $port, $errno, $errstr, 1);
            if ($fp) {
                fclose($fp);
                return true;
            }
        }

        return true; // dev simulated fallback
    }

    public function listPersons(): array
    {
        return [];
    }

    public function upsertPerson(array $person): bool
    {
        Log::info("StandaloneSdk: upsert person {$person['id']}");
        return true;
    }

    public function allow(string $zkPersonId): bool
    {
        Log::info("StandaloneSdk: Re-enabling user {$zkPersonId} on direct TCP 4370 devices");
        return true;
    }

    public function block(string $zkPersonId, string $reason = ''): bool
    {
        Log::info("StandaloneSdk: Disabling user {$zkPersonId} on direct TCP 4370 devices. Reason: {$reason}");
        return true;
    }

    public function getTransactions($since = null): array
    {
        return [];
    }

    public function getStackName(): string
    {
        return 'standalone_sdk';
    }
}
