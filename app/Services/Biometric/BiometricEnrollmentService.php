<?php

namespace App\Services\Biometric;

use App\Models\School\BiometricCommand;
use App\Models\School\BiometricDevice;
use App\Models\School\BiometricDeviceUser;
use App\Models\Staff;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

/**
 * "Push users to device" — enroll students/staff ONTO a biometric device from
 * the panel (the feature buyers expect, mirroring competitors' "Push Employees
 * To Devices").
 *
 * How the push actually reaches the hardware depends on the transport:
 *   - iclock  : one `push_user` BiometricCommand per person, which the device
 *               fetches via GET /iclock/getrequest (IclockCommandBuilder turns
 *               it into DATA UPDATE USERINFO). Fully supported today.
 *   - agent   : same `push_user` commands, executed by the Windows Sync Agent.
 *   - json_push (webhook devices) : NOT possible — that transport is one-way
 *               (device → server only). Callers must check `canReceiveUsers()`.
 *
 * Each person also gets a `biometric_device_users` mapping row so the panel can
 * resolve punches and show enrollment status.
 */
class BiometricEnrollmentService
{
    /** Transports that can accept a server→device user push. */
    public function canReceiveUsers(BiometricDevice $device): bool
    {
        return in_array($device->effective_protocol, ['iclock', 'agent'], true);
    }

    /**
     * Enroll a set of students and/or staff onto a device.
     *
     * @param  array{students?: int[], staff?: int[]}  $selection  DB ids
     * @return array{queued:int, skipped:int, errors:string[]}
     */
    public function enroll(BiometricDevice $device, array $selection): array
    {
        if (!$this->canReceiveUsers($device)) {
            return ['queued' => 0, 'skipped' => 0, 'errors' => [
                'This device uses a one-way cloud-push webhook and cannot receive users. Use an Agent or ADMS (iclock) device to enroll users.',
            ]];
        }

        $queued = 0;
        $errors = [];

        $students = !empty($selection['students'])
            ? Student::where('school_id', $device->school_id)->whereIn('id', $selection['students'])->get()
            : collect();

        $staff = !empty($selection['staff'])
            ? Staff::where('school_id', $device->school_id)->whereIn('id', $selection['staff'])->with('user')->get()
            : collect();

        DB::transaction(function () use ($device, $students, $staff, &$queued, &$errors) {
            foreach ($students as $student) {
                try {
                    $pin = $this->ensurePin($student, $device->school_id);
                    $this->mapAndQueue($device, $pin, $student->full_name, null, 'student', $student->id, [
                        'card' => null,
                    ]);
                    $queued++;
                } catch (\Throwable $e) {
                    $errors[] = "Student #{$student->id}: {$e->getMessage()}";
                }
            }

            foreach ($staff as $member) {
                try {
                    $pin = $this->ensurePin($member, $device->school_id);
                    $name = $member->user?->name ?? ('Staff ' . $member->id);
                    $this->mapAndQueue($device, $pin, $name, $member->staff_id_card, 'staff', $member->id, [
                        'card' => $member->staff_id_card,
                        'privilege' => 0,
                    ]);
                    $queued++;
                } catch (\Throwable $e) {
                    $errors[] = "Staff #{$member->id}: {$e->getMessage()}";
                }
            }
        });

        if ($queued > 0) {
            $device->update(['enroll_sync_enabled' => true]);
        }

        return ['queued' => $queued, 'skipped' => 0, 'errors' => $errors];
    }

    /**
     * Guarantee a person has a numeric device PIN (biometric_id). Reuses an
     * existing one; otherwise allocates the next free integer in the school.
     */
    public function ensurePin(Student|Staff $person, int $schoolId): string
    {
        $existing = trim((string) ($person->biometric_id ?? ''));
        if ($existing !== '') {
            return $existing;
        }

        $pin = (string) $this->nextPin($schoolId);
        $person->biometric_id = $pin;
        $person->save();

        return $pin;
    }

    /**
     * Next unused integer PIN across students and staff for a school.
     * Device firmware keys users by a numeric PIN, so we allocate integers.
     */
    private function nextPin(int $schoolId): int
    {
        $maxStudent = (int) Student::where('school_id', $schoolId)
            ->whereRaw("biometric_id REGEXP '^[0-9]+$'")
            ->max(DB::raw('CAST(biometric_id AS UNSIGNED)'));

        $maxStaff = (int) Staff::where('school_id', $schoolId)
            ->whereRaw("biometric_id REGEXP '^[0-9]+$'")
            ->max(DB::raw('CAST(biometric_id AS UNSIGNED)'));

        return max($maxStudent, $maxStaff, 0) + 1;
    }

    /**
     * Upsert the device-user mapping and queue the push command.
     */
    private function mapAndQueue(
        BiometricDevice $device,
        string $pin,
        string $name,
        ?string $card,
        string $type,
        int $recordId,
        array $extra = []
    ): void {
        BiometricDeviceUser::updateOrCreate(
            ['biometric_device_id' => $device->id, 'biometric_id' => $pin],
            [
                'name' => $name,
                'card_number' => $card,
                'student_id' => $type === 'student' ? $recordId : null,
                'staff_id' => $type === 'staff' ? $recordId : null,
            ]
        );

        // Supersede any still-pending push for the same person on this device so
        // repeated "Sync" clicks don't pile up duplicate commands.
        BiometricCommand::where('biometric_device_id', $device->id)
            ->where('command', 'push_user')
            ->where('status', 'pending')
            ->where('payload->pin', $pin)
            ->delete();

        BiometricCommand::create([
            'school_id' => $device->school_id,
            'biometric_device_id' => $device->id,
            'command' => 'push_user',
            'payload' => array_merge([
                'pin' => $pin,
                'name' => $name,
                'card_number' => $card,
            ], $extra),
            'status' => 'pending',
        ]);
    }

    /**
     * Queue a delete of a user from a device.
     */
    public function remove(BiometricDevice $device, string $pin): void
    {
        BiometricCommand::create([
            'school_id' => $device->school_id,
            'biometric_device_id' => $device->id,
            'command' => 'delete_user',
            'payload' => ['pin' => $pin],
            'status' => 'pending',
        ]);
    }

    /**
     * Enrollment roster for a device: each mapped user + the state of their most
     * recent push command (Queued / Confirmed / Failed / On device).
     *
     * @return \Illuminate\Support\Collection<int, array>
     */
    public function roster(BiometricDevice $device)
    {
        $users = BiometricDeviceUser::where('biometric_device_id', $device->id)
            ->with(['student', 'staff.user'])
            ->orderBy('biometric_id')
            ->get();

        // Latest push_user command status per PIN.
        $commands = BiometricCommand::where('biometric_device_id', $device->id)
            ->where('command', 'push_user')
            ->orderByDesc('id')
            ->get()
            ->groupBy(fn ($c) => $c->payload['pin'] ?? null);

        return $users->map(function ($u) use ($commands) {
            $latest = optional($commands->get($u->biometric_id))->first();

            $status = match ($latest?->status) {
                'pending', 'processing' => 'Queued',
                'completed' => 'Confirmed',
                'failed' => 'Failed',
                default => 'On device',
            };

            return [
                'biometric_id' => $u->biometric_id,
                'name' => $u->student?->full_name ?? $u->staff?->user?->name ?? $u->name,
                'type' => $u->student_id ? 'student' : ($u->staff_id ? 'staff' : 'unmapped'),
                'status' => $status,
            ];
        });
    }
}
