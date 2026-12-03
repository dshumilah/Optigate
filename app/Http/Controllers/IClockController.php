<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AccessDevice;
use App\Models\AccessCommandQueue;
use App\Models\AccessTransaction;
use App\Models\ErpPerson;
use App\Services\AccessPolicyEngine;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class IClockController extends Controller
{
    /**
     * Handle device data push / heartbeat: /iclock/cdata
     */
    public function cdata(Request $request)
    {
        $sn = $request->query('SN', 'UNKNOWN');
        $table = $request->query('table', '');

        // Update device last_seen
        $device = AccessDevice::firstOrCreate(
            ['serial_no' => $sn],
            [
                'name' => "Gate Device {$sn}",
                'ip' => $request->ip(),
                'port' => 4370,
                'stack_type' => 'standalone_push',
                'status' => 'ONLINE',
            ]
        );
        $device->last_seen = now();
        $device->ip = $request->ip();
        $device->status = 'ONLINE';
        $device->save();

        // If punch logs pushed
        if ($table === 'ATTLOG') {
            $content = $request->getContent();
            $lines = explode("\n", trim($content));
            foreach ($lines as $line) {
                if (empty(trim($line))) continue;
                $parts = preg_split('/\s+/', trim($line));
                $pin = $parts[0] ?? null;
                $time = isset($parts[1]) && isset($parts[2]) ? "{$parts[1]} {$parts[2]}" : now()->toDateTimeString();

                if ($pin) {
                    $person = ErpPerson::where('reg_no', $pin)
                        ->orWhere('id', (int) str_replace('ZK_P_', '', $pin))
                        ->first();

                    AccessTransaction::create([
                        'erp_person_id' => $person?->id,
                        'device_id' => $device->id,
                        'event_time' => Carbon::parse($time),
                        'direction' => 'IN',
                        'result' => 'GRANTED',
                        'verify_type' => 'FINGERPRINT',
                        'raw' => ['raw_line' => $line],
                    ]);
                }
            }
        }

        return response("OK\n", 200)->header('Content-Type', 'text/plain');
    }

    /**
     * Supply queued commands to device: /iclock/getrequest
     */
    public function getrequest(Request $request)
    {
        $sn = $request->query('SN');
        $device = AccessDevice::where('serial_no', $sn)->first();

        if ($device) {
            $device->last_seen = now();
            $device->save();

            $cmd = AccessCommandQueue::where('device_id', $device->id)
                ->where('status', 'QUEUED')
                ->oldest()
                ->first();

            if ($cmd) {
                $cmd->status = 'SENT';
                $cmd->attempts++;
                $cmd->last_attempt_at = now();
                $cmd->save();

                return response("C:{$cmd->id}:{$cmd->command}\n", 200)->header('Content-Type', 'text/plain');
            }
        }

        return response("OK\n", 200)->header('Content-Type', 'text/plain');
    }

    /**
     * Acknowledge command execution: /iclock/devicecmd
     */
    public function devicecmd(Request $request)
    {
        $content = $request->getContent();
        // ID=1&Return=0
        parse_str(trim($content), $params);
        $id = $params['ID'] ?? null;
        $returnCode = $params['Return'] ?? -1;

        if ($id) {
            $cmd = AccessCommandQueue::find($id);
            if ($cmd) {
                $cmd->status = ($returnCode == 0) ? 'SUCCESS' : 'FAILED';
                $cmd->response_log = $content;
                $cmd->save();
            }
        }

        return response("OK\n", 200)->header('Content-Type', 'text/plain');
    }
}
