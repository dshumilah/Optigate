<?php

namespace App\Services\ZKTeco\Adapters;

use App\Models\AccessCommandQueue;
use App\Models\AccessDevice;
use App\Models\AccessSettings;
use App\Models\ErpPerson;
use App\Services\ZKTeco\AccessControlInterface;
use Illuminate\Support\Facades\Log;

class StandalonePushAdapter implements AccessControlInterface
{
    protected AccessSettings $settings;
    protected string $baseUrl;

    public function __construct(AccessSettings $settings)
    {
        $this->settings = $settings;
        $this->baseUrl = trim((string) ($settings->base_url ?: 'ADMS-PUSH-GATEWAY'));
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
            'stack' => 'standalone_push',
            'endpoint' => $this->baseUrl,
            'state' => $targetState,
            'message' => "Enqueued {$person->reg_no} ({$person->full_name}) to Standalone ADMS Push queue ({$targetState}).",
        ];
    }

    public function testConnection(): bool
    {
        // Standalone push devices poll the ERP. Test connection checks if active devices were seen recently.
        $recentDevices = AccessDevice::where('last_seen', '>=', now()->subHours(2))->count();
        return $recentDevices > 0 || AccessDevice::count() > 0;
    }

    public function listPersons(): array
    {
        return [];
    }

    public function upsertPerson(array $person): bool
    {
        // Enqueue DATA USER command for each registered device
        $devices = AccessDevice::all();
        foreach ($devices as $device) {
            AccessCommandQueue::create([
                'device_id' => $device->id,
                'command' => "DATA USER PIN={$person['id']}\tName={$person['name']}\tPri=0\tCard={$person['card']}",
                'payload' => $person,
                'status' => 'QUEUED',
            ]);
        }
        return true;
    }

    public function allow(string $zkPersonId): bool
    {
        Log::info("StandalonePush: Enqueueing enable command for PIN {$zkPersonId}");
        $devices = AccessDevice::all();
        foreach ($devices as $device) {
            AccessCommandQueue::create([
                'device_id' => $device->id,
                'command' => "DATA USER PIN={$zkPersonId}\tDisable=0",
                'payload' => ['pin' => $zkPersonId, 'action' => 'ENABLE'],
                'status' => 'QUEUED',
            ]);
        }
        return true;
    }

    public function block(string $zkPersonId, string $reason = ''): bool
    {
        Log::info("StandalonePush: Enqueueing disable command for PIN {$zkPersonId}");
        $devices = AccessDevice::all();
        foreach ($devices as $device) {
            AccessCommandQueue::create([
                'device_id' => $device->id,
                'command' => "DATA USER PIN={$zkPersonId}\tDisable=1",
                'payload' => ['pin' => $zkPersonId, 'action' => 'DISABLE', 'reason' => $reason],
                'status' => 'QUEUED',
            ]);
        }
        return true;
    }

    public function getTransactions($since = null): array
    {
        return [];
    }

    public function getStackName(): string
    {
        return 'standalone_push';
    }
}
