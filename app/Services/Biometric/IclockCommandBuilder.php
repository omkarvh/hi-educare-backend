<?php

namespace App\Services\Biometric;

use App\Models\School\BiometricCommand;

/**
 * Translates our internal BiometricCommand rows into the ZKTeco/eSSL "iclock"
 * push-protocol command strings a device fetches from GET /iclock/getrequest.
 *
 * Wire format (one command per line):
 *
 *     C:<id>:<COMMAND STRING>
 *
 * where <id> is the command's DB id (the device echoes it back on
 * POST /iclock/devicecmd so we can mark it done). Fields inside a command are
 * TAB-separated, exactly as the firmware expects.
 *
 * Returns null for commands that have no iclock representation (e.g. agent-only
 * commands), so the controller can skip them cleanly.
 */
class IclockCommandBuilder
{
    private const TAB = "\t";

    public function build(BiometricCommand $command): ?string
    {
        $payload = $command->payload ?? [];
        $body = $this->body($command->command, $payload);

        if ($body === null) {
            return null;
        }

        return "C:{$command->id}:{$body}";
    }

    private function body(string $command, array $p): ?string
    {
        return match ($command) {
            // Enroll / update a user on the device.
            'push_user', 'update_user' => $this->userInfo($p),

            // Remove a user from the device.
            'delete_user' => 'DATA DELETE USERINFO PIN=' . ($p['pin'] ?? $p['biometric_id'] ?? ''),

            // Wipe the on-device attendance transaction log.
            'clear_logs' => 'CLEAR LOG',

            // Wipe all enrolled users/fingerprints from the device.
            'clear_admins', 'clear_users' => 'CLEAR DATA',

            'reboot' => 'REBOOT',

            // Push the server clock to the device.
            'sync_time' => 'SET OPTIONS DateTime=' . $this->encodeZkTime(now()),

            default => null,
        };
    }

    /**
     * DATA UPDATE USERINFO — the enroll/update record.
     */
    private function userInfo(array $p): string
    {
        $fields = [
            'PIN=' . ($p['pin'] ?? $p['biometric_id'] ?? ''),
            'Name=' . $this->clean($p['name'] ?? ''),
            'Pri=' . ($p['privilege'] ?? 0),          // 0 = normal user, 14 = admin
            'Passwd=' . ($p['password'] ?? ''),
            'Card=' . ($p['card'] ?? $p['card_number'] ?? ''),
            'Grp=' . ($p['group'] ?? 1),
            'TZ=0000000000000000',
        ];

        return 'DATA UPDATE USERINFO ' . implode(self::TAB, $fields);
    }

    /**
     * ZKTeco encodes a datetime as seconds elapsed in its own calendar epoch
     * (year 2000, treating every month as 31 days). This is the canonical
     * formula the firmware uses for SET OPTIONS DateTime.
     */
    public function encodeZkTime(\DateTimeInterface $dt): int
    {
        $y = (int) $dt->format('Y');
        $m = (int) $dt->format('n');
        $d = (int) $dt->format('j');
        $h = (int) $dt->format('G');
        $i = (int) $dt->format('i');
        $s = (int) $dt->format('s');

        return ((($y - 2000) * 12 * 31 + ($m - 1) * 31 + ($d - 1)) * 24 * 60 * 60)
            + ($h * 60 * 60) + ($i * 60) + $s;
    }

    /** Tabs/newlines inside a value would corrupt the record framing. */
    private function clean(string $value): string
    {
        return trim(str_replace(["\t", "\r", "\n"], ' ', $value));
    }
}
