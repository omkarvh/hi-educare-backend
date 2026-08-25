<?php

namespace App\Http\Controllers\Api\V1\Biometric;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessBiometricAttendance;
use App\Models\School\BiometricCommand;
use App\Models\School\BiometricDevice;
use App\Models\School\BiometricDeviceUser;
use App\Models\School\BiometricLog;
use App\Models\School\BiometricTemplate;
use App\Services\Biometric\IclockCommandBuilder;
use App\Services\Biometric\LogDeduplicator;
use Illuminate\Http\Request;

/**
 * ZKTeco / eSSL / Realtime "Cloud Server (ADMS)" push protocol — a.k.a. the
 * iclock / cdata protocol.
 *
 * This is what those devices ACTUALLY speak when you point their "Cloud Server"
 * setting at us: form/text bodies (NOT JSON), tab-separated ATTLOG records, and
 * a command channel the device POLLS via /iclock/getrequest. TimeWatch's JSON
 * webhook (BiometricWebhookController) does not work for these brands — this
 * controller is why zero-software cloud push now works for them.
 *
 * Endpoints (registered at host root, no /api/v1 prefix, CSRF-exempt):
 *   GET  /iclock/cdata?SN=&options=all   handshake → config block
 *   POST /iclock/cdata?SN=&table=ATTLOG  attendance punches
 *   POST /iclock/cdata?SN=&table=OPERLOG enrolled users + fingerprints
 *   GET  /iclock/getrequest?SN=          device polls for queued commands
 *   POST /iclock/devicecmd?SN=           device ACKs a command result
 *
 * Auth = the device serial number (SN), which must already be registered in the
 * panel as an iclock device with status=active. Unknown serials are recorded (so
 * the admin can see "a device is reaching us, here is its serial to register")
 * but their data is discarded.
 */
class IclockController extends Controller
{
    /** Cache key holding recently-seen but unregistered device serials. */
    public const UNREGISTERED_CACHE_KEY = 'iclock_unregistered_serials';

    /**
     * Resolve the registered device from the SN query param.
     * Records an onboarding hint for unknown serials.
     */
    private function resolveDevice(Request $request): ?BiometricDevice
    {
        $sn = $request->query('SN') ?? $request->query('sn');
        if (!$sn) {
            return null;
        }

        $device = BiometricDevice::where('serial_number', $sn)
            ->where('protocol', 'iclock')
            ->where('status', 'active')
            ->first();

        if (!$device) {
            // Not an error the device can fix — but the admin can, once they see
            // the serial. Throttle the note so a rogue/looping device can't flood.
            $this->noteUnregistered($sn, $request->ip());
            return null;
        }

        // Optional per-device IP allowlist — the only real defence for a
        // serial-authenticated protocol. Empty list = no restriction.
        if (!$this->ipAllowed($request->ip(), $device->allowed_ips)) {
            $device->update(['last_error' => 'Rejected request from disallowed IP ' . $request->ip() . ' at ' . now()->toDateTimeString()]);
            return null;
        }

        return $device;
    }

    /**
     * Is $ip permitted by a comma/space separated list of IPs/CIDRs?
     * Empty list = allow everything (backward compatible).
     */
    public static function ipAllowed(?string $ip, ?string $allowed): bool
    {
        $allowed = trim((string) $allowed);
        if ($allowed === '') {
            return true;
        }
        $list = array_values(array_filter(preg_split('/[\s,]+/', $allowed)));

        return $ip !== null && \Symfony\Component\HttpFoundation\IpUtils::checkIp($ip, $list);
    }

    /**
     * Record a serial we've seen but that isn't registered yet. There is no
     * school to attribute it to, so we keep a short-lived cache roster instead
     * of a DB row — the Add-Device screen reads this to offer "we detected this
     * device, click to register" (turns a silent failure into onboarding).
     */
    private function noteUnregistered(string $sn, ?string $ip): void
    {
        $seen = \Illuminate\Support\Facades\Cache::get(self::UNREGISTERED_CACHE_KEY, []);
        $seen[$sn] = ['sn' => $sn, 'ip' => $ip, 'at' => now()->toDateTimeString()];

        // Cap the roster so a rogue device can't grow it unbounded.
        if (count($seen) > 50) {
            $seen = array_slice($seen, -50, null, true);
        }

        \Illuminate\Support\Facades\Cache::put(self::UNREGISTERED_CACHE_KEY, $seen, now()->addHours(6));
    }

    /**
     * Keep the device clock aligned with the server so punch times (and Late
     * detection) are correct. Queues a `sync_time` command at most once every
     * 12h per device; getrequest delivers it as SET OPTIONS DateTime.
     */
    private function maybeQueueTimeSync(BiometricDevice $device): void
    {
        $key = "iclock_timesync_{$device->id}";
        if (!\Illuminate\Support\Facades\Cache::add($key, true, now()->addHours(12))) {
            return;
        }

        $pending = BiometricCommand::where('biometric_device_id', $device->id)
            ->where('command', 'sync_time')
            ->whereIn('status', ['pending', 'processing'])
            ->exists();

        if (!$pending) {
            BiometricCommand::create([
                'school_id' => $device->school_id,
                'biometric_device_id' => $device->id,
                'command' => 'sync_time',
                'status' => 'pending',
            ]);
        }
    }

    /**
     * GET /iclock/cdata — handshake. The device asks for its options; we reply
     * with the transfer config. Realtime=1 makes it push punches as they happen.
     */
    public function handshake(Request $request)
    {
        $device = $this->resolveDevice($request);
        $sn = $request->query('SN') ?? $request->query('sn') ?? 'UNKNOWN';

        if ($device) {
            $device->update(['last_synced_at' => now(), 'last_error' => null]);
            $this->maybeQueueTimeSync($device);
        }

        // Stamp/OpStamp are "records since" markers. Our natural-key dedup makes
        // re-delivery harmless, so we hand back a stable marker and let the
        // device stream; correctness never depends on the stamp.
        $lines = [
            "GET OPTION FROM: {$sn}",
            'Stamp=9999',
            'OpStamp=9999',
            'ErrorDelay=30',
            'Delay=10',
            'TransTimes=00:00;14:05',
            'TransInterval=1',
            'TransFlag=1111000000',
            'TimeZone=' . $this->serverTimeZoneMinutes(),
            'Realtime=1',
            'Encrypt=0',
        ];

        return $this->text(implode("\n", $lines) . "\n");
    }

    /**
     * POST /iclock/cdata — the device uploads a data table. `table` selects it:
     *   ATTLOG  → attendance punches
     *   OPERLOG → enrolled users (USER ...) and fingerprints (FP ...)
     */
    public function receive(Request $request)
    {
        $device = $this->resolveDevice($request);
        if (!$device) {
            // Keep the firmware happy so it doesn't hammer-retry; data discarded.
            return $this->text("OK\n");
        }

        $table = strtoupper((string) ($request->query('table') ?? $request->query('TABLE') ?? 'ATTLOG'));
        $body = $request->getContent();
        $dryRun = $request->boolean('dry_run');

        if (!$dryRun) {
            $device->update(['last_synced_at' => now(), 'last_error' => null]);
            \App\Services\Biometric\DeviceHealthService::recordInbound($device->id, [
                'ok' => true,
                'transport' => 'iclock',
                'format' => $table,
                'detail' => strlen($body) . ' bytes',
            ]);
        }

        return match ($table) {
            'ATTLOG' => $this->receiveAttlog($device, $body, $dryRun),
            'OPERLOG' => $this->receiveOperlog($device, $body),
            default => $this->text("OK\n"), // OPTIONS, BIODATA, etc. — accept, ignore
        };
    }

    /**
     * ATTLOG record: PIN \t YYYY-MM-DD HH:MM:SS \t status \t verify \t workcode ...
     */
    private function receiveAttlog(BiometricDevice $device, string $body, bool $dryRun = false)
    {
        $deduper = app(LogDeduplicator::class);
        $inserted = 0;
        $received = 0;
        $normalized = [];

        foreach (preg_split('/\r\n|\r|\n/', trim($body)) as $line) {
            if ($line === '') {
                continue;
            }
            $received++;

            $cols = explode("\t", $line);
            if (count($cols) < 2) {
                continue;
            }

            $userId = trim($cols[0]);
            $rawTime = trim($cols[1]);

            try {
                $timestamp = \Carbon\Carbon::parse($rawTime)->toDateTimeString();
            } catch (\Throwable $e) {
                continue; // malformed timestamp — skip this record, keep the rest
            }

            // ZK columns 2/3 are punch-state / verify-mode; keep them for the
            // pipeline (which can also fall back to time-window 'auto' logic).
            $status = isset($cols[2]) && $cols[2] !== '' ? (int) $cols[2] : 0;
            $verify = isset($cols[3]) && $cols[3] !== '' ? (int) $cols[3] : 1;

            // Dry-run (API Playground): report what WOULD be stored, insert nothing.
            if ($dryRun) {
                $normalized[] = [
                    'user_id' => $userId,
                    'timestamp' => $timestamp,
                    'status' => in_array($status, [0, 1], true) ? $status : 0,
                    'verify_mode' => $verify,
                ];
                continue;
            }

            if ($deduper->isDuplicate($device->school_id, $device->id, $userId, $timestamp)) {
                continue;
            }

            try {
                BiometricLog::create([
                    'school_id' => $device->school_id,
                    'biometric_device_id' => $device->id,
                    'user_id' => $userId,
                    'timestamp' => $timestamp,
                    'status' => in_array($status, [0, 1], true) ? $status : 0,
                    'verification_mode' => $verify,
                    'raw_data' => json_encode(['source' => 'iclock', 'line' => $line]),
                    'is_processed' => false,
                ]);
                $inserted++;
            } catch (\Illuminate\Database\QueryException $e) {
                // Natural-key unique index caught a concurrent duplicate — benign, skip.
                if ((int) ($e->errorInfo[1] ?? 0) !== 1062) {
                    throw $e;
                }
            }
        }

        if ($dryRun) {
            return response()->json([
                'success' => true,
                'dry_run' => true,
                'table' => 'ATTLOG',
                'device' => ['id' => $device->id, 'name' => $device->name],
                'received' => $received,
                'normalized' => $normalized,
            ]);
        }

        if ($inserted > 0) {
            ProcessBiometricAttendance::dispatch();
        }

        // Firmware accepts "OK" or "OK: <count>".
        return $this->text("OK: {$received}\n");
    }

    /**
     * OPERLOG carries enrolled users (USER ...) and fingerprint templates
     * (FP ...) uploaded from the device. We mirror them so the panel knows who
     * is on the device and can back up / restore fingerprints.
     */
    private function receiveOperlog(BiometricDevice $device, string $body)
    {
        foreach (preg_split('/\r\n|\r|\n/', trim($body)) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            if (str_starts_with($line, 'USER ')) {
                $this->upsertDeviceUser($device, $this->parseKv(substr($line, 5)));
            } elseif (str_starts_with($line, 'FP ')) {
                $this->upsertTemplate($device, $this->parseKv(substr($line, 3)));
            }
            // OPLOG / other operation records are ignored for now.
        }

        return $this->text("OK\n");
    }

    private function upsertDeviceUser(BiometricDevice $device, array $kv): void
    {
        $pin = trim($kv['PIN'] ?? '');
        if ($pin === '') {
            return;
        }

        BiometricDeviceUser::updateOrCreate(
            ['biometric_device_id' => $device->id, 'biometric_id' => $pin],
            [
                'name' => $kv['Name'] ?? null,
                'card_number' => $kv['Card'] ?? null,
                'role' => (isset($kv['Pri']) && (int) $kv['Pri'] >= 14) ? 'admin' : 'user',
            ]
        );
    }

    private function upsertTemplate(BiometricDevice $device, array $kv): void
    {
        $pin = trim($kv['PIN'] ?? '');
        if ($pin === '' || empty($kv['TMP'])) {
            return;
        }

        BiometricTemplate::updateOrCreate(
            [
                'school_id' => $device->school_id,
                'user_id' => $pin,
                'finger_index' => (int) ($kv['FID'] ?? 0),
            ],
            [
                'template_data' => $kv['TMP'],
                'template_version' => $kv['Ver'] ?? '10.0',
            ]
        );
    }

    /**
     * GET /iclock/getrequest — the device polls here on `Delay` interval. We
     * hand it any queued commands (one per line) and mark them fetched.
     */
    public function getRequest(Request $request)
    {
        $device = $this->resolveDevice($request);
        if (!$device) {
            return $this->text("OK\n");
        }

        $device->update(['last_synced_at' => now()]);

        $builder = app(IclockCommandBuilder::class);

        // Commands targeted at this device OR school-wide (null device).
        $commands = BiometricCommand::where('school_id', $device->school_id)
            ->where('status', 'pending')
            ->where(function ($q) use ($device) {
                $q->where('biometric_device_id', $device->id)
                  ->orWhereNull('biometric_device_id');
            })
            ->orderBy('id')
            ->limit(20)
            ->get();

        $out = [];
        foreach ($commands as $command) {
            $line = $builder->build($command);
            if ($line === null) {
                continue; // not representable over iclock — leave for another transport
            }
            $out[] = $line;
            $command->update(['status' => 'processing', 'fetched_at' => now()]);
        }

        if (empty($out)) {
            return $this->text("OK\n");
        }

        $device->update(['last_command_at' => now()]);

        return $this->text(implode("\n", $out) . "\n");
    }

    /**
     * POST /iclock/devicecmd — device reports a command result.
     * Body: ID=<cmdId>&Return=<code>&CMD=<name>   (Return 0 = success)
     */
    public function deviceCommand(Request $request)
    {
        $device = $this->resolveDevice($request);
        if (!$device) {
            return $this->text("OK\n");
        }

        // Body may be form-encoded lines; support both request input and raw.
        $id = $request->input('ID');
        $return = $request->input('Return');

        if ($id === null) {
            // Some firmware sends "ID=12&Return=0&CMD=DATA" as a raw body line.
            parse_str(str_replace(["\r", "\n"], '&', $request->getContent()), $parsed);
            $id = $parsed['ID'] ?? null;
            $return = $parsed['Return'] ?? null;
        }

        if ($id) {
            $command = BiometricCommand::where('id', $id)
                ->where('school_id', $device->school_id)
                ->first();

            if ($command) {
                $ok = (string) $return === '0';
                $command->update([
                    'status' => $ok ? 'completed' : 'failed',
                    'result' => 'Return=' . $return,
                    'executed_at' => now(),
                ]);
            }
        }

        return $this->text("OK\n");
    }

    // ── helpers ──────────────────────────────────────────────────────────

    /** Parse "PIN=1\tName=John\tCard=5" into an assoc array. */
    private function parseKv(string $s): array
    {
        $out = [];
        foreach (preg_split('/\t/', trim($s)) as $pair) {
            if ($pair === '' || !str_contains($pair, '=')) {
                continue;
            }
            [$k, $v] = explode('=', $pair, 2);
            $out[trim($k)] = trim($v);
        }
        return $out;
    }

    private function serverTimeZoneMinutes(): int
    {
        return (int) round(now()->getOffset() / 60);
    }

    private function text(string $body): \Illuminate\Http\Response
    {
        return response($body, 200)->header('Content-Type', 'text/plain');
    }
}
