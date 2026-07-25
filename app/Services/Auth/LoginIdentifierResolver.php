<?php

namespace App\Services\Auth;

use App\Models\Staff;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;

/**
 * Resolves a login identifier — email, student admission number, or staff ID card —
 * into the User attempting to sign in.
 *
 * Single source of truth for both the web guard (AuthenticatedSessionController via
 * LoginRequest) and the mobile API (Api\V1\AuthController). The two used to disagree,
 * and the web copy was unreachable: AuthenticatedSessionController never called
 * LoginRequest::authenticate(), so signing in with an admission number or staff ID —
 * which the login page explicitly invites — simply did not work on the web.
 *
 * On uniqueness: `students.admission_no` and `staff.staff_id_card` each carry a GLOBAL
 * unique index, so an identifier resolves to at most one row and no two schools can
 * issue the same one. resolve() still matches the password against every candidate and
 * refuses to pick when more than one answers, rather than taking `first()`. That guard
 * is unreachable under today's schema and is meant to stay that way — it exists so that
 * relaxing those indexes to per-school uniqueness (which is the more natural constraint
 * for a multi-tenant ERP, and would let two schools both issue "EMP001") degrades into
 * a refusal to guess instead of a silent cross-tenant login.
 */
class LoginIdentifierResolver
{
    public const AMBIGUOUS = 'ambiguous';

    /**
     * Every user the identifier could plausibly refer to.
     *
     * @param  int|null  $schoolId  Restrict ID-based lookups to one school. Pass the
     *                              current school on a school domain; null on the
     *                              central domain or from the API, where no school
     *                              context exists.
     * @return Collection<int, User>
     */
    public function candidates(string $identifier, ?int $schoolId = null): Collection
    {
        $identifier = trim($identifier);

        if ($identifier === '') {
            return collect();
        }

        // Email is unique on `users`, so this yields at most one candidate and is
        // never ambiguous — it is the identifier we steer users toward when an ID
        // turns out to collide across schools.
        $byEmail = User::where('email', $identifier)->get();

        if ($byEmail->isNotEmpty()) {
            return $byEmail;
        }

        $studentUserIds = Student::query()
            ->where('admission_no', $identifier)
            ->when($schoolId !== null, fn ($q) => $q->where('school_id', $schoolId))
            ->pluck('user_id')
            ->filter();

        $staffUserIds = Staff::query()
            ->where('staff_id_card', $identifier)
            ->when($schoolId !== null, fn ($q) => $q->where('school_id', $schoolId))
            ->pluck('user_id')
            ->filter();

        $userIds = $studentUserIds->merge($staffUserIds)->unique();

        if ($userIds->isEmpty()) {
            return collect();
        }

        return User::whereIn('id', $userIds)->get();
    }

    /**
     * Resolve an identifier + password to the single User it authenticates.
     *
     * Deliberately does NOT touch the session or the auth guard — it only answers
     * "are these credentials valid, and for whom?". The caller runs its own
     * authorization checks (revoked access, tenant, student records) against the
     * returned user and logs in once, at the end.
     *
     * @return array{user: User|null, reason: string|null}
     *         reason is self::AMBIGUOUS when the identifier + password matched more
     *         than one account across different schools; null otherwise.
     */
    public function resolve(string $identifier, string $password, ?int $schoolId = null): array
    {
        $matches = $this->candidates($identifier, $schoolId)
            ->filter(fn (User $user) => $user->password && Hash::check($password, $user->password))
            ->values();

        if ($matches->count() > 1) {
            return ['user' => null, 'reason' => self::AMBIGUOUS];
        }

        return ['user' => $matches->first(), 'reason' => null];
    }
}
