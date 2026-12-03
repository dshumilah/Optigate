<?php

namespace App\Services\ZKTeco;

use App\Models\AccessSettings;
use App\Services\ZKTeco\Adapters\ZkBioAdapter;
use App\Services\ZKTeco\Adapters\BioTimeAdapter;
use App\Services\ZKTeco\Adapters\StandalonePushAdapter;
use App\Services\ZKTeco\Adapters\StandaloneSdkAdapter;
use App\Services\ZKTeco\Adapters\FakeAdapter;
use InvalidArgumentException;

class AccessControlFactory
{
    /**
     * Create appropriate AccessControl adapter based on settings.
     */
    public static function make(?AccessSettings $settings = null): AccessControlInterface
    {
        $hasExplicitSettings = ($settings !== null);
        $settings = $settings ?? AccessSettings::first() ?? new AccessSettings([
            'stack_type' => 'zkbio',
            'base_url' => 'https://zkbiocvs.zkteco.com',
            'auth_type' => 'token',
            'allowed_level' => 'Test0000',
        ]);

        if (!$hasExplicitSettings && method_exists($settings, 'getActiveConnection')) {
            $activeConn = $settings->getActiveConnection();
            if (!empty($activeConn)) {
                if (!empty($activeConn['stack_type'])) {
                    $settings->stack_type = $activeConn['stack_type'];
                }
                if (!empty($activeConn['base_url'])) {
                    $settings->base_url = $activeConn['base_url'];
                }
                if (!empty($activeConn['allowed_level'])) {
                    $settings->allowed_level = $activeConn['allowed_level'];
                }
                if (!empty($activeConn['username'])) {
                    $settings->credentials_enc = $activeConn['username'] . ':' . ($activeConn['password'] ?? '');
                }
                if (!empty($activeConn['auth_type'])) {
                    $settings->auth_type = $activeConn['auth_type'];
                }
            }
        }

        $stackType = $settings->stack_type ?? 'zkbio';

        return match ($stackType) {
            'zkbio' => new ZkBioAdapter($settings),
            'biotime' => new BioTimeAdapter($settings),
            'standalone_push' => new StandalonePushAdapter($settings),
            'standalone_sdk' => new StandaloneSdkAdapter($settings),
            'fake' => new FakeAdapter($settings),
            default => throw new InvalidArgumentException("Unsupported ZKTeco stack type: {$stackType}"),
        };
    }
}
