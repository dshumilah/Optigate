<?php

namespace App\Services\ZKTeco;

interface AccessControlInterface
{
    /**
     * Test connection to the target ZKTeco stack or devices.
     */
    public function testConnection(): bool;

    /**
     * Retrieve list of persons registered on the ZKTeco hardware / server.
     */
    public function listPersons(): array;

    /**
     * Create or update person record in ZKTeco.
     */
    public function upsertPerson(array $person): bool;

    /**
     * Allow gate access for person (e.g. add to ACTIVE-GATE level or restore validity).
     */
    public function allow(string $zkPersonId): bool;

    /**
     * Block gate access for person (e.g. remove from ACTIVE-GATE level or queue disable).
     */
    public function block(string $zkPersonId, string $reason = ''): bool;

    /**
     * Pull transactions / punch events since given timestamp.
     */
    public function getTransactions($since = null): array;

    /**
     * Get adapter name / stack identifier.
     */
    public function getStackName(): string;
}
