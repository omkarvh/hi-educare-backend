<?php

namespace App\Services\Student;

use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Bulk provisioning + export of student & parent portal credentials.
 *
 * WHY THIS EXISTS: after importing hundreds of students there was no way to hand
 * out logins in bulk — the only tools were per-student "Send Pass" / "Regenerate".
 *
 * KEY INSIGHT (performance): the importer (StudentAdmissionService) sets a
 * DETERMINISTIC default password at creation — student = admission_no + DOB(dmY),
 * parent = father_phone digits. Passwords are hashed, never stored in plaintext,
 * but because the default is a pure formula over fields already on the record we
 * can RE-DERIVE and print it without touching the hash. So a 1000-student export
 * is a read + render, not 2000 bcrypt operations.
 *
 * The stored hash and the derived value only diverge if someone reset/changed the
 * password AFTER import. That is exactly what the "never logged in" filter guards:
 * a user who never logged in still holds their import-time default. When a caller
 * needs certainty (drifted passwords) they pass forceReset=true, which re-hashes
 * the default — correct, but bcrypt-bound, so it must be used on smaller batches.
 */
class BulkCredentialService
{
    /**
     * Resolve the target students for a bulk credential action.
     *
     * @param  array{scope?:string, ids?:array, class_id?:int|string|null}  $params
     */
    public function resolveStudents(School $school, ?int $sessionId, array $params): Collection
    {
        $scope = $params['scope'] ?? 'selected';

        $query = Student::query()
            ->where('students.school_id', $school->id)
            ->with(['user', 'currentSession.schoolClass', 'currentSession.section']);

        if ($scope === 'selected') {
            $ids = array_filter((array) ($params['ids'] ?? []));
            if (empty($ids)) {
                return collect();
            }
            $query->whereIn('students.id', $ids);
        } else {
            // "class" and "all" both work off the current roster so we never leak
            // graduated/inactive rows into a credential run.
            if ($sessionId) {
                $query->onRoster($sessionId);
            }
            if ($scope === 'class' && ! empty($params['class_id'])) {
                $query->where(Student::ENROLLMENT_ALIAS . '.school_class_id', $params['class_id']);
            }
        }

        return $query->orderBy('students.admission_no')->get();
    }

    /**
     * Build printable/exportable credential rows for a set of students.
     *
     * @param  array{who?:string, only_new?:bool, force_reset?:bool}  $opts
     * @return array{rows: array<int, array>, stats: array<string, int>}
     */
    public function buildRows(School $school, Collection $students, array $opts): array
    {
        $who        = $opts['who'] ?? 'both';        // student|parent|both
        $onlyNew    = $opts['only_new'] ?? true;      // skip users who have logged in
        $forceReset = $opts['force_reset'] ?? false;  // re-hash the default even if it may have drifted

        $wantStudent = in_array($who, ['student', 'both'], true);
        $wantParent  = in_array($who, ['parent', 'both'], true);

        // One query for the "who has ever logged in" set — avoids an N+1 across rows.
        $userIds = $students->pluck('user_id')->filter()
            ->merge(
                User::where('school_id', $school->id)
                    ->where('user_type', 'parent')
                    ->whereIn('email', $students->pluck('guardian_email')->filter()->unique())
                    ->pluck('id')
            )->unique()->values();

        $loggedInUserIds = $userIds->isEmpty()
            ? collect()
            : DB::table('login_logs')->whereIn('user_id', $userIds->all())
                ->distinct()->pluck('user_id')->flip();

        // Pre-load parent users keyed by email (siblings share one parent account).
        $parentUsers = User::where('school_id', $school->id)
            ->where('user_type', 'parent')
            ->whereIn('email', $students->pluck('guardian_email')->filter()->unique()->values()->all())
            ->get()->keyBy('email');

        $rows = [];
        $stats = ['students' => 0, 'reset' => 0, 'skipped_logged_in' => 0, 'created' => 0, 'kept' => 0];

        foreach ($students as $student) {
            $row = [
                'admission_no' => $student->admission_no,
                'name'         => trim($student->first_name . ' ' . $student->last_name),
                'class'        => $student->currentSession?->schoolClass?->name
                                    ? $student->currentSession->schoolClass->name
                                        . ($student->currentSession->section?->name ? ' (' . $student->currentSession->section->name . ')' : '')
                                    : '—',
                'student'      => null,
                'parent'       => null,
            ];

            if ($wantStudent) {
                $row['student'] = $this->studentCredential($school, $student, $loggedInUserIds, $onlyNew, $forceReset, $stats);
            }

            if ($wantParent) {
                $row['parent'] = $this->parentCredential($school, $student, $parentUsers, $loggedInUserIds, $onlyNew, $forceReset, $stats);
            }

            // Skip rows that produced nothing to hand out.
            if ($row['student'] || $row['parent']) {
                $rows[] = $row;
                $stats['students']++;
            }
        }

        return ['rows' => $rows, 'stats' => $stats];
    }

    /**
     * Derive (and optionally re-provision) the student login.
     *
     * @return array{username:string, password:?string, note:?string}|null
     */
    protected function studentCredential(School $school, Student $student, $loggedInUserIds, bool $onlyNew, bool $forceReset, array &$stats): ?array
    {
        $username = ! empty($student->student_email) ? $student->student_email : 'S' . $student->admission_no;
        $password = $this->defaultStudentPassword($student);

        $user = $student->user; // relation loaded lazily; cheap (indexed by id)

        // No account yet (e.g. imported before user provisioning) — create it now.
        if (! $user) {
            $user = User::create([
                'school_id' => $school->id,
                'name'      => trim($student->first_name . ' ' . $student->last_name),
                'email'     => $username,
                'password'  => Hash::make($password),
                'user_type' => 'student',
            ]);
            $student->forceFill(['user_id' => $user->id])->saveQuietly();
            $stats['created']++;
            return ['username' => $username, 'password' => $password, 'note' => null];
        }

        $hasLoggedIn = $loggedInUserIds->has($user->id);

        if ($forceReset) {
            $user->forceFill(['password' => Hash::make($password)])->save();
            $stats['reset']++;
            return ['username' => $user->email, 'password' => $password, 'note' => null];
        }

        // Never logged in → the import-time default is still valid; print it.
        if (! $hasLoggedIn) {
            $stats['kept']++;
            return ['username' => $user->email, 'password' => $password, 'note' => null];
        }

        // Logged in and we are not force-resetting: we cannot know their password.
        if ($onlyNew) {
            $stats['skipped_logged_in']++;
            return null;
        }

        return ['username' => $user->email, 'password' => null, 'note' => 'Set by user'];
    }

    /**
     * Derive (and optionally re-provision) the parent login.
     *
     * @return array{username:string, password:?string, note:?string}|null
     */
    protected function parentCredential(School $school, Student $student, Collection $parentUsers, $loggedInUserIds, bool $onlyNew, bool $forceReset, array &$stats): ?array
    {
        $email = $student->guardian_email;
        if (empty($email)) {
            return null;
        }

        // A parent with no phone was given a RANDOM password at import that we cannot
        // re-derive. For those we must re-hash the freshly generated default, otherwise
        // the printed value would not match the stored hash.
        $digits = preg_replace('/[^0-9]/', '', (string) $student->father_phone);
        $mustReset = $forceReset || $digits === '';
        $password = $digits !== '' ? $digits : strtoupper(Str::random(6));

        $user = $parentUsers->get($email);

        if (! $user) {
            // Rare: guardian_email set but no account. Provision with the default.
            $user = User::create([
                'school_id' => $school->id,
                'name'      => $student->guardian_name ?? $student->father_name ?? 'Parent',
                'email'     => $email,
                'password'  => Hash::make($password),
                'user_type' => 'parent',
            ]);
            $parentUsers->put($email, $user);
            $stats['created']++;
            return ['username' => $email, 'password' => $password, 'note' => null];
        }

        $hasLoggedIn = $loggedInUserIds->has($user->id);

        // Explicit force-reset overrides everything.
        if ($forceReset) {
            $user->forceFill(['password' => Hash::make($password)])->save();
            $stats['reset']++;
            return ['username' => $user->email, 'password' => $password, 'note' => null];
        }

        // A parent who already logged in owns their password. We never silently
        // overwrite it — skip (only-new) or surface it as user-set.
        if ($hasLoggedIn) {
            if ($onlyNew) {
                $stats['skipped_logged_in']++;
                return null;
            }
            return ['username' => $user->email, 'password' => null, 'note' => 'Set by user'];
        }

        // Never logged in: the import-time default still holds.
        //  - phone-derived default → just print it (no hashing needed).
        //  - random import password (no phone) → re-hash a fresh known default so the
        //    printed value is actually valid.
        if ($mustReset) {
            $user->forceFill(['password' => Hash::make($password)])->save();
            $stats['reset']++;
        } else {
            $stats['kept']++;
        }

        return ['username' => $user->email, 'password' => $password, 'note' => null];
    }

    /**
     * Deterministic default student password — MUST mirror StudentAdmissionService.
     */
    public function defaultStudentPassword(Student $student): string
    {
        $dob = $student->date_of_birth ? Carbon::parse($student->date_of_birth)->format('dmY') : '';

        return $student->admission_no . $dob;
    }

    /**
     * Deterministic default parent password — MUST mirror StudentAdmissionService.
     * Falls back to a random string only when no phone digits exist (same as import).
     */
    public function defaultParentPassword(Student $student): string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $student->father_phone);

        return $digits !== '' ? $digits : strtoupper(Str::random(6));
    }
}
