<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class AccessSettings extends Model
{
    use HasFactory;

    protected $table = 'access_settings';

    protected $fillable = [
        'stack_type',
        'base_url',
        'auth_type',
        'credentials_enc',
        'allowed_level',
        'devices',
        'sync_mode',
        'nightly_time',
        'dry_run',
        'max_blocks_per_run',
        'grace_days',
        'updated_by',
    ];

    protected $casts = [
        'devices' => 'array',
        'dry_run' => 'boolean',
        'max_blocks_per_run' => 'integer',
        'grace_days' => 'integer',
    ];

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function getDecryptedCredentialsAttribute(): ?string
    {
        if (empty($this->credentials_enc)) {
            return null;
        }

        try {
            return Crypt::decryptString($this->credentials_enc);
        } catch (\Exception $e) {
            return $this->credentials_enc;
        }
    }

    public function setCredentialsEncAttribute($value)
    {
        if (!empty($value)) {
            $this->attributes['credentials_enc'] = Crypt::encryptString($value);
        } else {
            $this->attributes['credentials_enc'] = null;
        }
    }

    /**
     * Get structured list of configured hardware connections.
     */
    public function getConnectionsList(): array
    {
        $devices = $this->devices;
        if (is_array($devices) && !empty($devices) && isset($devices[0]['name'])) {
            return $devices;
        }

        $isZkBio = ($this->stack_type === 'zkbio');
        $isBioTime = ($this->stack_type === 'biotime');

        $creds = $this->decrypted_credentials;
        $zkUsername = 'Test';
        $zkPassword = 'Test321@';
        if (!empty($creds) && str_contains($creds, ':')) {
            [$u, $p] = explode(':', $creds, 2);
            $zkUsername = $u;
            $zkPassword = $p;
        }

        return [
            [
                'id' => 'zkbio-cloud',
                'name' => 'ZKBio CVSecurity Cloud',
                'stack_type' => 'zkbio',
                'base_url' => $isZkBio ? ($this->base_url ?: 'https://zkbiocvs.zkteco.com') : 'https://zkbiocvs.zkteco.com',
                'username' => $isZkBio ? $zkUsername : 'Test',
                'password' => $isZkBio ? $zkPassword : 'Test321@',
                'auth_type' => 'token',
                'allowed_level' => $this->allowed_level ?: 'ACTIVE-GATE',
                'sync_mode' => 'both',
                'enabled' => true,
                'is_active' => $isZkBio || (!$isBioTime),
                'status' => 'online',
                'badge' => 'CVS',
                'last_sync' => '2 min ago',
            ],
            [
                'id' => 'biotime-server',
                'name' => 'BioTime Server',
                'stack_type' => 'biotime',
                'base_url' => $isBioTime ? ($this->base_url ?: 'http://biotimedxb.com:8007') : 'http://biotimedxb.com:8007',
                'username' => $isBioTime ? $zkUsername : 'admin',
                'password' => $isBioTime ? $zkPassword : 'admin',
                'auth_type' => 'jwt',
                'allowed_level' => $this->allowed_level ?: 'ACTIVE-GATE',
                'sync_mode' => 'pull',
                'enabled' => true,
                'is_active' => $isBioTime,
                'status' => 'online',
                'badge' => 'BT',
                'last_sync' => 'yesterday',
            ],
            [
                'id' => 'standalone-tcp',
                'name' => 'Standalone device',
                'stack_type' => 'standalone_sdk',
                'base_url' => '192.168.1.201:4370',
                'username' => '',
                'password' => '',
                'auth_type' => 'none',
                'allowed_level' => 'ACTIVE-GATE',
                'sync_mode' => 'push',
                'enabled' => false,
                'is_active' => false,
                'status' => 'offline',
                'badge' => 'TCP',
                'last_sync' => 'Not syncing',
            ],
        ];
    }

    /**
     * Check whether at least one hardware/software connection is enabled.
     */
    public function hasEnabledConnection(): bool
    {
        foreach ($this->getConnectionsList() as $c) {
            if (!empty($c['enabled'])) {
                return true;
            }
        }
        return false;
    }

    /**
     * Get the currently active and enabled hardware connection profile.
     */
    public function getActiveConnection(): array
    {
        $connections = $this->getConnectionsList();
        foreach ($connections as $c) {
            if (!empty($c['is_active']) && !empty($c['enabled'])) {
                return $c;
            }
        }
        foreach ($connections as $c) {
            if (!empty($c['enabled'])) {
                return $c;
            }
        }
        foreach ($connections as $c) {
            if (!empty($c['is_active'])) {
                return $c;
            }
        }
        return $connections[0] ?? [];
    }

    /**
     * Find a connection profile by its ID.
     */
    public function getConnectionById(string $id): ?array
    {
        foreach ($this->getConnectionsList() as $c) {
            if (($c['id'] ?? '') === $id) {
                return $c;
            }
        }
        return null;
    }

    /**
     * Get the active or enabled connection profile for a specific stack ('zkbio' or 'biotime').
     */
    public function getActiveConnectionForStack(string $stack): ?array
    {
        $connections = $this->getConnectionsList();
        foreach ($connections as $c) {
            if (($c['stack_type'] ?? '') === $stack && !empty($c['is_active']) && !empty($c['enabled'])) {
                return $c;
            }
        }
        foreach ($connections as $c) {
            if (($c['stack_type'] ?? '') === $stack && !empty($c['enabled'])) {
                return $c;
            }
        }
        foreach ($connections as $c) {
            if (($c['stack_type'] ?? '') === $stack) {
                return $c;
            }
        }
        return null;
    }
}
