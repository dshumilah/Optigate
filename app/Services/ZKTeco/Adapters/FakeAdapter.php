<?php

namespace App\Services\ZKTeco\Adapters;

use App\Models\AccessSettings;
use App\Models\ErpPerson;
use App\Services\ZKTeco\AccessControlInterface;
use Illuminate\Support\Facades\Cache;

class FakeAdapter implements AccessControlInterface
{
    protected AccessSettings $settings;
    protected string $storageKey = 'fake_zkteco_state';

    public function __construct(AccessSettings $settings)
    {
        $this->settings = $settings;
    }

    public function getBaseUrl(): string
    {
        return $this->settings->base_url ?: 'in-memory://fake-zkteco';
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
            'stack' => 'fake',
            'endpoint' => $this->getBaseUrl(),
            'state' => $targetState,
            'message' => "Simulated push of {$person->reg_no} ({$person->full_name}) to FakeAdapter [{$targetState}].",
        ];
    }

    public function testConnection(): bool
    {
        return true;
    }

    public function listPersons(): array
    {
        return Cache::get("{$this->storageKey}_persons", []);
    }

    public function upsertPerson(array $person): bool
    {
        $persons = $this->listPersons();
        $persons[$person['id']] = $person;
        Cache::forever("{$this->storageKey}_persons", $persons);
        return true;
    }

    public function allow(string $zkPersonId): bool
    {
        $states = Cache::get("{$this->storageKey}_states", []);
        $states[$zkPersonId] = 'ALLOWED';
        Cache::forever("{$this->storageKey}_states", $states);
        return true;
    }

    public function block(string $zkPersonId, string $reason = ''): bool
    {
        $states = Cache::get("{$this->storageKey}_states", []);
        $states[$zkPersonId] = 'BLOCKED';
        Cache::forever("{$this->storageKey}_states", $states);
        return true;
    }

    public function getPersonState(string $zkPersonId): string
    {
        $states = Cache::get("{$this->storageKey}_states", []);
        return $states[$zkPersonId] ?? 'UNKNOWN';
    }

    public function getTransactions($since = null): array
    {
        return [];
    }

    public function getStackName(): string
    {
        return 'fake';
    }
}
