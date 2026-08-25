<?php

namespace App\Services\Student;

use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\Academic\AcademicYearService;
use App\Services\StudentNumberService;
use Illuminate\Support\Facades\DB;

/**
 * The single authority on "will this admission field be rejected?".
 *
 * BOTH the live inline check (StudentFieldCheckController) and the submit-time
 * validation (StoreStudentRequest) call these methods. That is deliberate and
 * load-bearing: the form promises that a green field will save, and a check
 * endpoint with its own hand-copied copy of the rules drifts from the validator
 * within a month, which turns the promise into a lie.
 *
 * Two things every method here has to respect:
 *
 * 1. `Student` and `User` both carry the SchoolScope global scope, so a bare
 *    `User::where('email', …)` is silently school-scoped. Platform-wide checks
 *    MUST use withoutGlobalScopes() — `users.email` and `students.admission_no`
 *    are globally unique indexes, so a same-school-only check passes validation
 *    and then dies as a raw SQL 1062.
 * 2. A cross-school hit must never leak the other tenant. Say "already in use on
 *    the platform" and stop — never the school, student or parent behind it.
 *
 * @see backend-web/docs/admission-form-live-validation-plan.md
 */
class AdmissionFieldChecker
{
    public function __construct(
        private readonly StudentNumberService $numbers,
    ) {
    }

    /**
     * Admission number: the school's own duplicates, the platform-wide unique
     * index, and the login that gets derived from it.
     *
     * $studentEmail matters — when the admin supplies one, the student's login is
     * that email and the derived `S{admission_no}` username is never created, so
     * checking it would raise a phantom error.
     */
    public function admissionNo(
        School $school,
        ?string $value,
        ?Student $ignore = null,
        ?string $studentEmail = null,
    ): FieldCheckResult {
        $value = trim((string) $value);
        if ($value === '') {
            return FieldCheckResult::ok();
        }

        $mine = Student::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('admission_no', $value)
            ->when($ignore, fn ($q) => $q->whereKeyNot($ignore->getKey()))
            ->first();

        if ($mine) {
            return FieldCheckResult::taken(
                "Admission No {$value} already belongs to {$this->describe($mine)}.",
                $this->suggestAdmissionNo($school),
            );
        }

        // students.admission_no is unique across the WHOLE platform, while the
        // form's rule is school-scoped — so this case used to pass validation and
        // crash on insert. Never name the other school.
        $elsewhere = Student::withoutGlobalScopes()
            ->where('admission_no', $value)
            ->when($ignore, fn ($q) => $q->whereKeyNot($ignore->getKey()))
            ->exists();

        if ($elsewhere) {
            return FieldCheckResult::taken(
                "This admission number is already in use on the platform. Give your school its own "
                . "Admission Prefix under Settings → System & Formats so your numbers stay unique.",
                $this->suggestAdmissionNo($school),
            );
        }

        // The student's login is derived from the admission number unless an
        // explicit student email is given, and users.email is globally unique.
        if (trim((string) $studentEmail) === '') {
            $login = 'S' . $value;
            if ($this->userEmailTaken($login, $ignore?->user_id)) {
                return FieldCheckResult::taken(
                    "This admission number would create the login \"{$login}\", which already exists on the "
                    . "platform. Use a different admission number, or give the student their own email address "
                    . "under Personal Info.",
                    $this->suggestAdmissionNo($school),
                );
            }
        }

        return FieldCheckResult::ok();
    }

    /**
     * Roll number — advisory only. Nothing in the schema forbids duplicates, so
     * this must never block a submit; it just stops the admin creating a second
     * "Roll 12" in the same section by accident.
     */
    public function rollNo(
        School $school,
        ?string $value,
        ?int $classId,
        ?int $sectionId,
        ?Student $ignore = null,
    ): FieldCheckResult {
        $value = trim((string) $value);
        if ($value === '' || !$classId) {
            return FieldCheckResult::ok();
        }

        $sessionId = app(AcademicYearService::class)->current()?->id;

        $clash = Student::withoutGlobalScopes()
            ->where('students.school_id', $school->id)
            ->where('students.roll_no', $value)
            ->where('students.status', 'active')
            ->when($ignore, fn ($q) => $q->whereKeyNot($ignore->getKey()))
            ->whereExists(function ($q) use ($classId, $sectionId, $sessionId) {
                $q->select(DB::raw(1))
                    ->from('student_session')
                    ->whereColumn('student_session.student_id', 'students.id')
                    ->where('student_session.school_class_id', $classId)
                    ->when($sectionId, fn ($qq) => $qq->where('student_session.section_id', $sectionId))
                    ->when($sessionId, fn ($qq) => $qq->where('student_session.academic_session_id', $sessionId));
            })
            ->first();

        if (!$clash) {
            return FieldCheckResult::ok();
        }

        $suggestion = null;
        try {
            $next = $this->numbers->generateRollNo($school, $classId, $sectionId);
            $suggestion = ['label' => "Use {$next}", 'value' => $next];
        } catch (\Throwable) {
            // A missing roll-number config must not break the check.
        }

        return FieldCheckResult::warn(
            "Roll No {$value} is already used by {$this->describe($clash)} in this class. "
            . "You can keep it, but the class will have two of the same roll number.",
            $suggestion,
        );
    }

    /** Biometric / device user ID — must be unique inside the school. */
    public function biometricId(School $school, ?string $value, ?Student $ignore = null): FieldCheckResult
    {
        $value = trim((string) $value);
        if ($value === '') {
            return FieldCheckResult::ok();
        }

        $holder = Student::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('biometric_id', $value)
            ->when($ignore, fn ($q) => $q->whereKeyNot($ignore->getKey()))
            ->first();

        return $holder
            ? FieldCheckResult::taken("Biometric ID {$value} is already assigned to {$this->describe($holder)}.")
            : FieldCheckResult::ok();
    }

    /** Student login email — users.email is unique across the platform. */
    public function studentEmail(School $school, ?string $value, ?Student $ignore = null): FieldCheckResult
    {
        $value = trim((string) $value);
        if ($value === '') {
            return FieldCheckResult::ok();
        }

        return $this->userEmailTaken($value, $ignore?->user_id)
            ? FieldCheckResult::taken('This email/username is already used by another account. Please enter a different one.')
            : FieldCheckResult::ok();
    }

    /**
     * Parent login email. A duplicate inside the school is not a dead end — it
     * is the sibling case, so hand back the parent so the form can offer to link.
     */
    public function parentEmail(School $school, ?string $value, string $parentType = 'new'): FieldCheckResult
    {
        $value = trim((string) $value);
        if ($value === '' || $parentType !== 'new') {
            return FieldCheckResult::ok();
        }

        $sameSchool = User::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('email', $value)
            ->first();

        if ($sameSchool) {
            return FieldCheckResult::taken(
                "{$sameSchool->name} already has an account with this email. Choose \"Link to Existing Parent "
                . "Account\" to admit this child under the same parent login.",
                null,
                $this->linkSiblingAction($sameSchool),
            );
        }

        // NOTE: the old inline rule checked this with a school-scoped query, so
        // the platform-wide branch could never be reached and the collision
        // surfaced as a 1062 instead.
        $elsewhere = User::withoutGlobalScopes()->where('email', $value)->exists();

        return $elsewhere
            ? FieldCheckResult::taken('This email is already registered on the platform. Please use a different one.')
            : FieldCheckResult::ok();
    }

    /**
     * Parent mobile number — the highest-value check on the form.
     *
     * The parent login defaults to `P{digits}`, so this both finds the sibling
     * case (an existing parent in this school, which the admin should link to
     * rather than duplicate) and catches the cross-school collision that used to
     * crash the admission with a database error.
     *
     * $derivesLogin is false for the mother's number: only the father's phone
     * becomes the parent login, so flagging a platform-wide clash on the mother's
     * number would be a phantom error.
     */
    public function parentPhone(
        School $school,
        ?string $value,
        ?string $parentEmail = null,
        bool $derivesLogin = true,
    ): FieldCheckResult {
        $digits = preg_replace('/[^0-9]/', '', (string) $value);
        if (strlen($digits) < 6) {
            return FieldCheckResult::ok();
        }

        $parent = $this->findParentByPhone($school, $digits);

        if ($parent) {
            $children = $this->childrenOf($school, $parent);

            $message = $children->isEmpty()
                ? "{$parent->name} already has a parent account with this mobile number."
                : "{$parent->name} already has a parent account with this mobile number — "
                    . $children->implode(', ') . '.';

            return FieldCheckResult::info(
                $message . ' Link this admission to that account instead of creating a second one.',
                $this->linkSiblingAction($parent),
                ['children' => $children->values()->all()],
            );
        }

        // No parent email typed => the login will be P{digits}, which is unique
        // platform-wide. A hit here is another school's parent: say nothing about
        // them, just give the admin the way out.
        if ($derivesLogin && trim((string) $parentEmail) === '' && $this->userEmailTaken('P' . $digits)) {
            return FieldCheckResult::taken(
                "A parent login already exists on the platform for this mobile number. Enter the parent's "
                . "email address in \"Parent Account Login Email\" below so a different login is used.",
            );
        }

        return FieldCheckResult::ok();
    }

    /** Has this child already been admitted? Name + date of birth is enough to ask. */
    public function duplicateStudent(
        School $school,
        ?string $firstName,
        ?string $lastName,
        ?string $dateOfBirth,
        ?Student $ignore = null,
    ): FieldCheckResult {
        $firstName = trim((string) $firstName);
        $dateOfBirth = trim((string) $dateOfBirth);

        if ($firstName === '' || $dateOfBirth === '') {
            return FieldCheckResult::ok();
        }

        try {
            $dob = \Carbon\Carbon::parse($dateOfBirth)->toDateString();
        } catch (\Throwable) {
            return FieldCheckResult::ok();
        }

        $match = Student::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('first_name', $firstName)
            ->when($lastName, fn ($q) => $q->where('last_name', trim($lastName)))
            ->whereDate('date_of_birth', $dob)
            ->when($ignore, fn ($q) => $q->whereKeyNot($ignore->getKey()))
            ->first();

        if (!$match) {
            return FieldCheckResult::ok();
        }

        return FieldCheckResult::warn(
            "{$this->describe($match)} is already admitted with the same name and date of birth "
            . "(Admission No {$match->admission_no}). Continue only if this is a different child.",
        );
    }

    // ─────────────────────────────────────────────────────────────────────────

    /**
     * SQL that strips spaces, dashes and a leading + from a phone column, so
     * "+91 98765-43210" and "9876543210" compare equal. One definition, shared
     * with the parent Select2 search.
     */
    public static function normalizedPhoneSql(string $column): string
    {
        return "REPLACE(REPLACE(REPLACE(COALESCE({$column}, ''), ' ', ''), '-', ''), '+', '')";
    }

    /** The phone columns a parent's number can be recorded in. */
    public const PHONE_COLUMNS = ['father_phone', 'mother_phone', 'guardian_phone'];

    /** users.email is globally unique — this check must ignore the school scope. */
    private function userEmailTaken(string $email, ?int $ignoreUserId = null): bool
    {
        return User::withoutGlobalScopes()
            ->where('email', $email)
            ->when($ignoreUserId, fn ($q) => $q->whereKeyNot($ignoreUserId))
            ->exists();
    }

    /**
     * The parent behind a mobile number: either the derived `P{digits}` login, or
     * a parent already recorded on a sibling's father/mother/guardian phone.
     */
    private function findParentByPhone(School $school, string $digits): ?User
    {
        $byLogin = User::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('user_type', 'parent')
            ->where('email', 'P' . $digits)
            ->first();

        if ($byLogin) {
            return $byLogin;
        }

        $sibling = Student::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->whereNotNull('guardian_email')
            ->where(function ($q) use ($digits) {
                foreach (self::PHONE_COLUMNS as $column) {
                    $q->orWhereRaw(self::normalizedPhoneSql($column) . ' = ?', [$digits]);
                }
            })
            ->first();

        if (!$sibling) {
            return null;
        }

        return User::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('user_type', 'parent')
            ->where('email', $sibling->guardian_email)
            ->first();
    }

    /** "Aarav Sharma (6-A)" for each child already linked to this parent. */
    private function childrenOf(School $school, User $parent): \Illuminate\Support\Collection
    {
        return Student::withoutGlobalScopes()
            ->with('currentSession.schoolClass', 'currentSession.section')
            ->where('school_id', $school->id)
            ->where('guardian_email', $parent->email)
            ->limit(6)
            ->get()
            ->map(fn (Student $child) => $this->describe($child));
    }

    private function linkSiblingAction(User $parent): array
    {
        return [
            'type'      => 'link_sibling',
            'parent_id' => $parent->id,
            'label'     => 'Link this admission as a sibling',
            'text'      => "{$parent->name} ({$parent->email})",
        ];
    }

    /** "Aarav Sharma (6-A)" — falls back gracefully when not enrolled. */
    private function describe(Student $student): string
    {
        $name = trim((string) ($student->full_name ?? "{$student->first_name} {$student->last_name}"));

        $class = $student->currentSession->schoolClass->name ?? null;
        $section = $student->currentSession->section->name ?? null;

        $where = $class ? trim($class . ($section ? '-' . $section : '')) : null;

        return $where ? "{$name} ({$where})" : $name;
    }

    /** Next free admission number, or null when even the suggestion would clash. */
    private function suggestAdmissionNo(School $school): ?array
    {
        try {
            $next = $this->numbers->generateAdmissionNo($school);
        } catch (\Throwable) {
            return null;
        }

        $stillClashes = Student::withoutGlobalScopes()->where('admission_no', $next)->exists()
            || $this->userEmailTaken('S' . $next);

        return $stillClashes ? null : ['label' => "Use {$next}", 'value' => $next];
    }
}
