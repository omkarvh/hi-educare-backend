<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Storage;
use OwenIt\Auditing\Contracts\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Support\AcademicContext;


use Illuminate\Notifications\Notifiable;

class Student extends Model implements Auditable
{
    use HasFactory, BelongsToSchool, Notifiable;
    use \OwenIt\Auditing\Auditable;

    /** Canonical lifecycle statuses for the person (see StudentLifecycleService). */
    public const STATUS_ACTIVE     = 'active';     // currently studying
    public const STATUS_INACTIVE   = 'inactive';   // temporarily suspended, expected back
    public const STATUS_LEFT       = 'left';       // withdrawn / TC issued (terminal)
    public const STATUS_PASSED_OUT = 'passed_out'; // completed the final year (graduate)

    /**
     * WHY a student left, as opposed to `status` (the resulting standing).
     *
     * `status` answers "are they on our roll"; `exit_type` answers "what
     * happened", which is what the TC register and the exit reports are for.
     * Only `passed_out` maps to a different status — the other three are all
     * `left`, because to every other part of the system they are identical.
     *
     * @see docs/student-exit-tc-plan.md
     */
    public const EXIT_TRANSFER_OUT = 'transfer_out'; // moving to another school (TC expected)
    public const EXIT_WITHDRAWN    = 'withdrawn';    // dropped out / relocated
    public const EXIT_PASSED_OUT   = 'passed_out';   // completed the final class
    public const EXIT_STRUCK_OFF   = 'struck_off';   // long absence, expulsion, fee default

    /** Exit type → label + the person status it produces. */
    public const EXIT_TYPES = [
        self::EXIT_TRANSFER_OUT => ['label' => 'Transfer Out', 'status' => self::STATUS_LEFT,       'badge' => 'primary'],
        self::EXIT_WITHDRAWN    => ['label' => 'Withdrawn',    'status' => self::STATUS_LEFT,       'badge' => 'secondary'],
        self::EXIT_PASSED_OUT   => ['label' => 'Passed Out',   'status' => self::STATUS_PASSED_OUT, 'badge' => 'info'],
        self::EXIT_STRUCK_OFF   => ['label' => 'Struck Off',   'status' => self::STATUS_LEFT,       'badge' => 'danger'],
    ];

    /** Human label for a raw exit type ('transfer_out' → 'Transfer Out'). */
    public static function exitTypeLabel(?string $type): string
    {
        return self::EXIT_TYPES[$type]['label'] ?? '—';
    }

    /** The person status a given exit type results in. */
    public static function statusForExitType(string $type): string
    {
        return self::EXIT_TYPES[$type]['status'] ?? self::STATUS_LEFT;
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'school_id',
        'user_id',
        'admission_no',
        'roll_no',
        'biometric_id',
        'first_name',
        'middle_name',
        'last_name',
        'gender',
        'date_of_birth',
        'place_of_birth',
        'nationality',
        'student_category_id',
        'student_house_id',
        'religion',
        'caste',
        'sub_caste',
        'is_bpl',
        'is_rte',
        'blood_group',
        'national_id_number',
        'pen_number',
        'apaar_id',
        'sr_number',
        'photo',
        'father_name',
        'father_middle_name',
        'father_phone',
        'father_occupation',
        'father_qualification',
        'father_annual_income',
        'father_aadhaar',
        'father_photo',
        'mother_name',
        'mother_middle_name',
        'mother_phone',
        'mother_occupation',
        'mother_qualification',
        'mother_aadhaar',
        'mother_photo',
        'guardian_is',
        'guardian_name',
        'guardian_relation',
        'guardian_phone',
        'guardian_occupation',
        'guardian_email',
        'guardian_address',
        'current_address',
        'permanent_address',
        'status',
        'reason_for_leaving',
        'exit_type',
        'leaving_date',
        'exit_class_id',
        'exit_session_id',
        'exited_by',
        'tc_number',
        'tc_issued_on',
        'tc_document_id',
        'student_phone',
        'student_email',
        'admission_date',
        'mother_tongue',
        'height',
        'weight',
        'medical_history',
        'bank_account_no',
        'bank_name',
        'ifsc_code',
        'emergency_contact_name',
        'emergency_contact_phone',
        'previous_school_details',
        'opening_due_balance',
        'parent_email',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'date_of_birth' => 'date',
        'admission_date' => 'date',
        'leaving_date' => 'date',
        'tc_issued_on' => 'date',
    ];

    // --- Relationships ---
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The class/session the student was in AT THE MOMENT THEY LEFT.
     *
     * A snapshot, not a live lookup — see the migration. Reading the current
     * enrollment instead would return null (the exit closed it) or, worse, the
     * wrong class after a later re-organisation.
     */
    public function exitClass()
    {
        return $this->belongsTo(SchoolClass::class, 'exit_class_id');
    }

    public function exitSession()
    {
        return $this->belongsTo(AcademicSession::class, 'exit_session_id');
    }

    public function exitedBy()
    {
        return $this->belongsTo(User::class, 'exited_by');
    }

    /** The archived copy of the TC that was handed over, when one was linked. */
    public function tcDocument()
    {
        return $this->belongsTo(GeneratedDocument::class, 'tc_document_id');
    }

    /**
     * Every document ever archived for this student.
     *
     * The TC & Exit module reconciles against this: a student with an archived
     * exit document who is still `active` has had a certificate printed that
     * nobody followed up on.
     */
    public function generatedDocuments()
    {
        return $this->hasMany(GeneratedDocument::class);
    }

    /** Has this student left for good (as opposed to being temporarily on hold)? */
    public function hasExited(): bool
    {
        return in_array($this->status, [self::STATUS_LEFT, self::STATUS_PASSED_OUT], true);
    }

    /** Students who have left — the TC register's population. */
    public function scopeExited(Builder $query): Builder
    {
        return $query->whereIn('students.status', [self::STATUS_LEFT, self::STATUS_PASSED_OUT]);
    }
    public function sessions()
    {
        return $this->hasMany(StudentSession::class);
    }
    public function currentSession()
    {
        $query = $this->hasOne(StudentSession::class);

        $contextSessionId = \App\Support\AcademicContext::getSessionId();

        if ($contextSessionId) {
            // CONTEXTUAL MODE: Resolve to the specific historical session
            return $query->where('academic_session_id', $contextSessionId);
        }

        // DEFAULT MODE: Resolve to the current active session (existing behavior)
        return $query->whereHas('academicSession', fn($q) => $q->where('is_current', true));
    }

    /**
     * Null-safe accessors for the student's class/section/session in the current
     * session. A student with no enrollment row for the active session (e.g. just
     * after a year switch, before promotion) returns null instead of letting a
     * `currentSession->school_class_id` chain blow up with a 500.
     */
    public function currentClassId(): ?int
    {
        return $this->currentSession?->school_class_id;
    }

    public function currentSectionId(): ?int
    {
        return $this->currentSession?->section_id;
    }

    public function currentSessionId(): ?int
    {
        return $this->currentSession?->academic_session_id;
    }

    // =========================================================================
    // ROSTER vs REGISTER — the two ways to ask "who belongs to this session?"
    //
    // There are two `status` columns and they answer different questions:
    //
    //   students.status         — is this PERSON on our roll TODAY?
    //                             (active / inactive / left / passed_out)
    //   student_session.status  — how did this person's YEAR X END?
    //                             (active / promoted / graduated / left)
    //
    // student_session.status is an OUTCOME, frozen forever — not a visibility
    // flag. Filtering a past session on `status = active` throws away everyone
    // who was promoted out of it, i.e. almost the whole year. That is the bug
    // these scopes exist to make impossible to write again.
    //
    // Pick by INTENT, never by whether a past session happens to be pinned:
    //
    //   onRoster()   — "who can I act on right now": issue a library book,
    //                  allocate a hostel bed, take today's attendance, promote.
    //                  Enrollment active AND person active.
    //
    //   onRegister() — "who was on the roll of this session": browse, report,
    //                  print an old marksheet or a TC. ANY enrollment status,
    //                  ANY person status. A closed register lists everyone who
    //                  was in the year — including the boy who left in December
    //                  and the batch that graduated in March. That is what a
    //                  register IS.
    //
    // Both honour the pinned session automatically via AcademicContext.
    // See docs/session-history-design.md.
    // =========================================================================

    /** Table alias the scopes join `student_session` under. */
    public const ENROLLMENT_ALIAS = 'enr';

    /**
     * Students actionable in the effective session: enrolled AND still on the roll.
     */
    public function scopeOnRoster(Builder $query, ?int $sessionId = null): Builder
    {
        $sessionId ??= AcademicContext::effectiveId();

        if (! $sessionId) {
            return $query->whereRaw('1 = 0');
        }

        return $this->joinEnrollment($query, $sessionId)
            ->where('students.status', self::STATUS_ACTIVE)
            ->where(self::ENROLLMENT_ALIAS . '.status', StudentSession::STATUS_ACTIVE);
    }

    /**
     * Everyone who was on the register of the effective session, whatever became
     * of them since. No status filtering — by design.
     */
    public function scopeOnRegister(Builder $query, ?int $sessionId = null): Builder
    {
        $sessionId ??= AcademicContext::effectiveId();

        if (! $sessionId) {
            return $query->whereRaw('1 = 0');
        }

        return $this->joinEnrollment($query, $sessionId);
    }

    /**
     * Drop the students who LEFT during the session being looked at.
     *
     * Layers on top of onRegister() for screens that are still a register —
     * marksheets, admit-card batches, class reports — but must not offer a child
     * whose TC has already been issued. The school's rule: once an exit is
     * recorded the student is gone from every screen; if someone genuinely needs
     * them back, Cancel Exit is the one deliberate way in.
     *
     * Keyed on the ENROLLMENT outcome, not the person's status, and that is the
     * whole subtlety:
     *
     *   - `left` (TC / withdrawn / struck off) — hidden, but only from the year
     *     they left. A child who left in 2024-25 is still on 2023-24's register,
     *     because in 2023-24 they were simply a pupil.
     *   - `graduated` — NOT hidden. A final-year marksheet is printed after the
     *     exams and often after the rollover has already passed them out; hiding
     *     graduates here would make every alumnus's last report card
     *     unprintable, which is a bug this codebase has already fixed once.
     *   - `promoted` — NOT hidden, for the same reason onRegister() exists.
     *
     * Requires the enrollment join, so it only composes with onRegister() /
     * onRoster(), never with a bare Student::query().
     */
    public function scopeWithoutExited(Builder $query): Builder
    {
        return $query->where(self::ENROLLMENT_ALIAS . '.status', '!=', StudentSession::STATUS_LEFT);
    }

    /**
     * Exit exclusion as a PREDICATE ONLY — no join, no select list.
     *
     * Same relationship to withoutExited() that whereOnRegister() has to
     * onRegister(): use this for COUNT / GROUP BY / DISTINCT / pluck, and
     * wherever the query already has its own whereHas('sessions') filter.
     */
    public function scopeWhereNotExited(Builder $query, ?int $sessionId = null): Builder
    {
        $sessionId ??= AcademicContext::effectiveId();

        if (! $sessionId) {
            return $query;
        }

        return $query->whereDoesntHave('sessions', fn (Builder $q) => $q
            ->where('academic_session_id', $sessionId)
            ->where('status', StudentSession::STATUS_LEFT));
    }

    /**
     * Register membership as a PREDICATE ONLY — no join, no select list.
     *
     * Use this for aggregates: COUNT/GROUP BY/DISTINCT/pluck. The joined scopes above
     * set `select students.*, enr.*`, and that column list poisons those queries —
     * `distinct()->pluck('religion')` silently returns one row per student rather than
     * one per religion, and a GROUP BY trips ONLY_FULL_GROUP_BY. Reach for onRegister()
     * only when you actually need that year's class/section to filter or sort by.
     */
    public function scopeWhereOnRegister(Builder $query, ?int $sessionId = null): Builder
    {
        $sessionId ??= AcademicContext::effectiveId();

        if (! $sessionId) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas(
            'sessions',
            fn (Builder $q) => $q->where('academic_session_id', $sessionId)
        );
    }

    /**
     * Roster membership as a predicate only. See scopeWhereOnRegister().
     */
    public function scopeWhereOnRoster(Builder $query, ?int $sessionId = null): Builder
    {
        $sessionId ??= AcademicContext::effectiveId();

        if (! $sessionId) {
            return $query->whereRaw('1 = 0');
        }

        return $query
            ->where('students.status', self::STATUS_ACTIVE)
            ->whereHas('sessions', fn (Builder $q) => $q
                ->where('academic_session_id', $sessionId)
                ->where('status', StudentSession::STATUS_ACTIVE));
    }

    /**
     * Join the enrollment row for a concrete session.
     *
     * The join cannot duplicate students: `student_session_unique` guarantees at
     * most one row per (student, session). Enrollment columns are exposed as
     * `enrollment_*` so callers can filter and sort on the session's class and
     * section without a second query.
     *
     * Callers resolve and guard the session id BEFORE calling this — a scope that
     * short-circuits here would leave its own `enr.*` predicates dangling against
     * a table that was never joined.
     */
    protected function joinEnrollment(Builder $query, int $sessionId): Builder
    {
        $alias = self::ENROLLMENT_ALIAS;

        return $query
            ->join("student_session as {$alias}", function ($join) use ($alias, $sessionId) {
                $join->on('students.id', '=', "{$alias}.student_id")
                     ->where("{$alias}.academic_session_id", '=', $sessionId);
            })
            ->select('students.*')
            ->addSelect([
                "{$alias}.status as enrollment_status",
                "{$alias}.school_class_id as enrollment_class_id",
                "{$alias}.section_id as enrollment_section_id",
            ]);
    }
    /**
     * A short human label for a non-active enrolment OUTCOME in the session being
     * viewed — "Promoted" / "Graduated" — or null when the student is active (or
     * the status was never loaded). Drives the badge shown on the exam screens so
     * a pupil who has been rolled up out of this class is never mistaken for a
     * current one. Reads the `enrollment_status` alias that onRegister()/onRoster()
     * already select, so it costs no extra query on those screens.
     */
    public function enrollmentStatusLabel(): ?string
    {
        return $this->labelForEnrollmentStatus($this->enrollment_status ?? null);
    }

    /**
     * Same label, but resolves the status for an explicit session when the model
     * was NOT loaded through the enrolment join (e.g. the marksheet output, which
     * fetches the student by id). Falls back to a single lookup only when needed.
     */
    public function enrollmentStatusFor(int $sessionId): ?string
    {
        $status = $this->enrollment_status
            ?? \Illuminate\Support\Facades\DB::table('student_session')
                ->where('student_id', $this->id)
                ->where('academic_session_id', $sessionId)
                ->value('status');

        return $this->labelForEnrollmentStatus($status);
    }

    /** Bootstrap badge colour matching the label (mirrors the student-list Outcome column). */
    public function enrollmentStatusBadgeColor(): string
    {
        return StudentSession::outcomeBadge($this->enrollment_status ?? null);
    }

    /**
     * Map a raw student_session.status to the SAME label the student list shows
     * ('promoted' → 'Promoted', 'graduated' → 'Passed Out'), or null when the
     * student is active/unknown so no badge is drawn.
     */
    private function labelForEnrollmentStatus(?string $status): ?string
    {
        if (!$status || $status === StudentSession::STATUS_ACTIVE) {
            return null;
        }

        return StudentSession::outcomeLabel($status);
    }

    /**
     * Narrow an already-joined register query to only the currently-studying
     * (active) enrolments — the "Currently studying" toggle on the exam screens.
     * Composes ONLY after onRegister()/onRoster(); a bare query has no `enr` join.
     */
    public function scopeCurrentlyStudyingOnly(Builder $query): Builder
    {
        return $query->where(self::ENROLLMENT_ALIAS . '.status', StudentSession::STATUS_ACTIVE);
    }

    public function studentFees()
    {
        return $this->hasMany(StudentFee::class);
    }
    public function category()
    {
        return $this->belongsTo(StudentCategory::class, 'student_category_id');
    }
    public function documents()
    {
        return $this->hasMany(StudentDocument::class);
    }
    public function uploadedMarksheets()
    {
        return $this->hasMany(StudentUploadedMarksheet::class);
    }
    public function customFieldValues()
    {
        // See Staff::customFieldValues() — record_id is shared between students
        // and staff, so the type filter is what keeps the two apart.
        return $this->hasMany(CustomFieldValue::class, 'record_id')
            ->where('custom_field_values.record_type', CustomFieldValue::TYPE_STUDENT);
    }
    public function login()
    {
        return $this->morphOne(Login::class, 'loginable');
    }
    public function homeworkSubmissions()
    {
        return $this->hasMany(HomeworkSubmission::class);
    }
    public function transportAssignment()
    {
        return $this->hasOne(StudentTransport::class);
    }
    public function hostelAllocation()
    {
        return $this->hasOne(HostelAllocation::class);
    }
    public function behaviorRecords()
    {
        return $this->hasMany(StudentBehaviorRecord::class);
    }
    public function feeItems()
    {
        return $this->hasManyThrough(StudentFeeItem::class, StudentFee::class);
    }
    public function examMarks(): HasMany
    {
        return $this->hasMany(ExamMark::class);
    }
    public function studentCategory(): BelongsTo
    {
        return $this->belongsTo(StudentCategory::class);
    }

    public function studentHouse(): BelongsTo
    {
        return $this->belongsTo(StudentHouse::class);
    }


    /**
     * Get the parent's name based on the designated guardian.
     * This creates the virtual 'parent_name' attribute.
     */
    /**
     * Get the Subjects specifically assigned to this student (Electives).
     */
    public function electiveSubjects()
    {
        return $this->belongsToMany(Subject::class, 'student_elective_subjects')
            ->withPivot(['academic_session_id', 'assigned_date'])
            ->withTimestamps();
    }

    // Fallback to father's name logic...
    public function getParentNameAttribute()
    {
        if ($this->guardian_is === 'father') {
            return $this->father_name;
        } elseif ($this->guardian_is === 'mother') {
            return $this->mother_name;
        } elseif ($this->guardian_is === 'other') {
            return $this->guardian_name;
        }

        // As a reliable fallback, return the father's name if no guardian is specified
        return $this->father_name;
    }

    /**
     * The designated guardian's phone number — same guardian_is logic as
     * parent_name above, so "Parent Name" and "Parent Phone" always refer to
     * the same person. Falls back through the other numbers on file rather
     * than returning null, since callers (e.g. the WhatsApp button) need a
     * best-effort number rather than the strictly "correct" one.
     */
    public function getParentPhoneAttribute()
    {
        $primary = match ($this->guardian_is) {
            'mother' => $this->mother_phone,
            'other'  => $this->guardian_phone,
            default  => $this->father_phone,
        };

        return $primary
            ?? $this->father_phone
            ?? $this->guardian_phone
            ?? $this->mother_phone
            ?? $this->student_phone;
    }

    // --- Accessors ---
    // Note: fullName is defined as an Attribute cast below (line ~221)

    // --- Methods ---

    /**
     * Get an array of all available placeholders and their corresponding values for this student.
     * This method acts as a central data provider for all template engines in the application.
     *
     * @return array
     */
    /**
     * "2015-03-21" → "Twenty First March Two Thousand Fifteen".
     *
     * Indian TCs and birth-date certificates print the date in words next to the
     * numeric one, and boards reject the numeric form alone. Extracted from the
     * DOB block so the leaving date can use the identical wording.
     */
    private function dateInWords($date): string
    {
        if (! $date) {
            return '';
        }

        $carbon = \Carbon\Carbon::parse($date);

        $ordinalDays = [
            1 => 'First', 2 => 'Second', 3 => 'Third', 4 => 'Fourth', 5 => 'Fifth',
            6 => 'Sixth', 7 => 'Seventh', 8 => 'Eighth', 9 => 'Ninth', 10 => 'Tenth',
            11 => 'Eleventh', 12 => 'Twelfth', 13 => 'Thirteenth', 14 => 'Fourteenth', 15 => 'Fifteenth',
            16 => 'Sixteenth', 17 => 'Seventeenth', 18 => 'Eighteenth', 19 => 'Nineteenth', 20 => 'Twentieth',
            21 => 'Twenty First', 22 => 'Twenty Second', 23 => 'Twenty Third', 24 => 'Twenty Fourth', 25 => 'Twenty Fifth',
            26 => 'Twenty Sixth', 27 => 'Twenty Seventh', 28 => 'Twenty Eighth', 29 => 'Twenty Ninth', 30 => 'Thirtieth',
            31 => 'Thirty First'
        ];

        $dayWord = $ordinalDays[$carbon->day] ?? $carbon->day;
        $yearWord = class_exists('NumberFormatter')
            ? ucwords((new \NumberFormatter('en_IN', \NumberFormatter::SPELLOUT))->format($carbon->year))
            : $carbon->year;

        return $dayWord . ' ' . $carbon->format('F') . ' ' . $yearWord;
    }

    public function getPlaceholderData()
    {
        $this->loadMissing([
            'school',
            'currentSession.schoolClass',
            'currentSession.section',
            'currentSession.academicSession',
            'category',
            'studentHouse',
            'transportAssignment.route',
            'transportAssignment.stop',
            'hostelAllocation.hostelRoom.hostel',
            'customFieldValues.customField',
            'exitClass',
            'exitSession',
        ]);

        $dobWords = $this->dateInWords($this->date_of_birth);

        $placeholders = [
            // Student Basic Details
            '[student_name]' => $this->full_name,
            '[first_name]' => $this->first_name,
            '[middle_name]' => $this->middle_name,
            '[last_name]' => $this->last_name,
            '[dob]' => optional($this->date_of_birth)->format('d F, Y'),
            '[dob_words]' => $dobWords,
            '[gender]' => $this->gender,
            '[admission_no]' => $this->admission_no,
            '[admission_date]' => optional($this->admission_date)->format('d F, Y'),
            '[mother_tongue]' => $this->mother_tongue,
            '[place_of_birth]' => $this->place_of_birth,
            '[nationality]' => $this->nationality,
            '[student_photo_url]' => $this->photo ? \App\Support\Media::url($this->photo) : '',

            // Student Contact & Other Details
            '[student_phone]' => $this->student_phone,
            '[student_email]' => $this->student_email,
            '[category]' => optional($this->category)->name,
            '[house]' => optional($this->studentHouse)->name,
            '[religion]' => $this->religion,
            '[caste]' => $this->caste,
            '[sub_caste]' => $this->sub_caste,
            '[blood_group]' => $this->blood_group,
            '[national_id]' => $this->national_id_number,
            '[pen_number]' => $this->pen_number,
            '[is_bpl]' => $this->is_bpl ? 'Yes' : 'No',
            '[is_rte]' => $this->is_rte ? 'Yes' : 'No',

            // Parent & Guardian Details
            '[father_name]' => $this->father_name,
            '[father_middle_name]' => $this->father_middle_name,
            '[father_phone]' => $this->father_phone,
            '[father_email]' => $this->parent_email,
            '[father_occupation]' => $this->father_occupation,
            '[father_qualification]' => $this->father_qualification,
            '[father_annual_income]' => $this->father_annual_income,
            '[father_aadhaar]' => $this->father_aadhaar,
            '[father_photo_url]' => $this->father_photo ? \App\Support\Media::url($this->father_photo) : '',
            '[mother_name]' => $this->mother_name,
            '[mother_middle_name]' => $this->mother_middle_name,
            '[mother_phone]' => $this->mother_phone,
            '[mother_occupation]' => $this->mother_occupation,
            '[mother_qualification]' => $this->mother_qualification,
            '[mother_aadhaar]' => $this->mother_aadhaar,
            '[mother_photo_url]' => $this->mother_photo ? \App\Support\Media::url($this->mother_photo) : '',
            '[guardian_name]' => $this->guardian_name,
            '[guardian_phone]' => $this->guardian_phone,
            '[guardian_email]' => $this->guardian_email,
            '[guardian_relation]' => $this->guardian_relation,
            '[emergency_contact]' => $this->emergency_contact_phone,

            // Bank Details
            '[bank_name]' => $this->bank_name,
            '[account_no]' => $this->bank_account_no,
            '[ifsc]' => $this->ifsc_code,

            // Health Details
            '[height]' => $this->height,
            '[weight]' => $this->weight,
            '[medical_history]' => $this->medical_history,

            // Academic Details
            '[roll_no]' => $this->roll_no,
            '[registration_no]' => $this->roll_no,
            '[class]' => $this->currentSession?->schoolClass?->name,
            '[class_name]' => $this->currentSession?->schoolClass?->name,
            '[section]' => $this->currentSession?->section?->name,
            '[section_name]' => $this->currentSession?->section?->name,
            '[class_section]' => $this->currentSession?->schoolClass?->name ? ($this->currentSession->schoolClass->name . ' (' . $this->currentSession?->section?->name . ')') : '',
            '[academic_session]' => $this->currentSession?->academicSession?->name,
            '[academic_year]' => $this->currentSession?->academicSession?->name,

            // Exit / Transfer Certificate details.
            //
            // Purely additive: these are blank for a student still on the roll, and
            // `[input:Label]` fields keep working exactly as before, so a school
            // that prefers typing the TC number by hand loses nothing. The value is
            // that a TC reprinted years later still shows the class they actually
            // left from, because exit_class_id is a snapshot rather than a lookup.
            '[tc_number]' => $this->tc_number,
            '[tc_issue_date]' => optional($this->tc_issued_on)->format('d F, Y'),
            '[leaving_date]' => optional($this->leaving_date)->format('d F, Y'),
            '[leaving_date_words]' => $this->dateInWords($this->leaving_date),
            '[reason_for_leaving]' => $this->reason_for_leaving,
            '[exit_type_label]' => $this->exit_type ? self::exitTypeLabel($this->exit_type) : '',
            '[last_class]' => $this->exitClass?->name ?? $this->currentSession?->schoolClass?->name,
            '[last_session]' => $this->exitSession?->name ?? $this->currentSession?->academicSession?->name,

            // Contact Aliases (for DPS-style receipt templates)
            '[mobile_no]' => $this->father_phone ?? $this->student_phone,

            // Performance (Simple Month Attendance as default)
            '[attendance_percentage]' => $this->attendance_percentage . '%',

            // Address Details
            '[current_address]' => $this->current_address,
            '[permanent_address]' => $this->permanent_address,

            // School Details
            '[school_name]' => optional($this->school)->name,
            '[school_phone]' => optional($this->school)->phone,
            '[school_email]' => optional($this->school)->email,
            '[school_address]' => optional($this->school)->address,
            '[school_logo_url]' => optional($this->school)->logo ? \App\Support\Media::url($this->school->logo) : '',
            '[school_icon_url]' => optional($this->school)->favicon ? \App\Support\Media::url($this->school->favicon) : '',
            '[principal_signature_url]' => optional($this->school)->signature ? \App\Support\Media::url($this->school->signature) : '',

            // Transport & Hostel Details (gracefully handles nulls)
            '[transport_route]' => optional(optional($this->transportAssignment)->route)->name,
            '[transport_stop]' => optional(optional($this->transportAssignment)->stop)->name,
            '[hostel_name]' => optional(optional(optional($this->hostelAllocation)->hostelRoom)->hostel)->name,
            '[room_number]' => optional(optional($this->hostelAllocation)->hostelRoom)->room_number,

            // Dynamic Placeholders
            '[current_date]' => now()->format('d F, Y'),
            // Admission-number QR — rendered locally as an SVG data URI (no remote
            // api.qrserver.com dependency: that stalled headless-Chrome renders and
            // tainted the client-side card canvas, breaking image export).
            '[qr_code_url]' => $this->admissionQrDataUri(),
            // Admission-number Code128 barcode, rendered locally as a PNG data URI.
            // Designers should use this instead of a remote barcode service
            // (barcode.tec-it.com etc.) — remote images hang the render and taint
            // the client-side image export.
            '[barcode_url]' => $this->admissionBarcodeDataUri(),
            // Secure, signed, school-scoped QR for QR-attendance scanning (locally rendered SVG).
            '[secure_attendance_qr]' => $this->secureAttendanceQrDataUri(),
        ];

        // Add custom fields to the array
        if ($this->relationLoaded('customFieldValues')) {
            foreach ($this->customFieldValues as $customValue) {
                if ($customValue->customField) {
                    $placeholderKey = '[cf_' . Str::slug($customValue->customField->name, '_') . ']';
                    $placeholders[$placeholderKey] = $customValue->value;
                }
            }
        }

        return $placeholders;
    }

    /**
     * Render the student's signed attendance token as a base64 SVG data-URI QR.
     * Used by the [secure_attendance_qr] ID-card placeholder. Locally rendered
     * (no external API, no Imagick) and safe to embed in PDF/print templates.
     */
    private function secureAttendanceQrDataUri(): string
    {
        try {
            $token = app(\App\Services\Attendance\QrTokenService::class)->makeForStudent($this);
            $svg = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(150)->margin(0)->generate($token);
            return 'data:image/svg+xml;base64,' . base64_encode($svg);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Secure attendance QR (student) error: ' . $e->getMessage());
            return '';
        }
    }

    /**
     * Plain admission-number QR as a local SVG data URI. Replaces the old
     * api.qrserver.com URL so cards render with no network round-trip (same
     * approach as the staff card and secureAttendanceQrDataUri()).
     */
    private function admissionQrDataUri(): string
    {
        try {
            $svg = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(150)->margin(0)
                ->generate('AdmNo:' . $this->admission_no);
            return 'data:image/svg+xml;base64,' . base64_encode($svg);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Admission QR (student) error: ' . $e->getMessage());
            return '';
        }
    }

    /**
     * Admission-number Code128 barcode as a local PNG data URI (Milon\Barcode),
     * the same library the staff card uses. Local so it never triggers a network
     * fetch during render or a canvas taint during client-side image export.
     */
    private function admissionBarcodeDataUri(): string
    {
        try {
            $png = (new \Milon\Barcode\DNS1D())->getBarcodePNG((string) ($this->admission_no ?? $this->id), 'C128', 2, 40);
            return 'data:image/png;base64,' . $png;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Admission barcode (student) error: ' . $e->getMessage());
            return '';
        }
    }

    // 👇 ADD THIS METHOD TO THE CLASS 👇
    /**
     * Get the student's full name.
     */
    protected function fullName(): Attribute
    {
        return Attribute::make(
            get: fn() => trim(implode(' ', array_filter([
                $this->first_name,
                $this->middle_name,
                $this->last_name,
            ]))),
        );
    }


    /**
     * M-1 FIX: Defines the relationship to find the parent's User account.
     * Uses a school-scoped query to prevent cross-school data leaks.
     */
    public function parent(): HasOne
    {
        return $this->hasOne(User::class, 'email', 'guardian_email')
            ->where('school_id', $this->school_id)
            ->where('user_type', 'parent');
    }


    /**
     * ✅ ADD THIS NEW RELATIONSHIP
     * Defines the relationship to find all homework submissions for this student.
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(HomeworkSubmission::class);
    }

    /**
     * ✅ ADD THIS NEW RELATIONSHIP
     * Defines the relationship to find all attendance records for this student.
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(StudentAttendance::class);
    }

    // =========================================================================
    // HEALTH MODULE RELATIONSHIPS
    // =========================================================================

    public function healthProfile(): HasOne
    {
        return $this->hasOne(StudentHealthProfile::class);
    }

    public function healthCheckups(): HasMany
    {
        return $this->hasMany(StudentHealthCheckup::class)->orderBy('checkup_date', 'desc');
    }

    public function vaccinations(): HasMany
    {
        return $this->hasMany(StudentVaccination::class)->orderBy('administered_date', 'desc');
    }


    /**
     * ✅ 2. THIS ENTIRE METHOD IS REWRITTEN
     * Calculates the student's attendance percentage for the CURRENT MONTH.
     */
    public function attendancePercentage(): Attribute
    {
        return Attribute::make(
            get: function () {
                $currentSession = $this->currentSession; // Access as property to use loaded relation
                if (!$currentSession) {
                    return 0;
                }

                // Optimization: Use loaded 'attendances' relationship if available
                if ($this->relationLoaded('attendances')) {
                    $startOfMonth = Carbon::now()->startOfMonth();
                    $endOfMonth = Carbon::now()->endOfMonth();

                    $monthAttendances = $this->attendances->filter(function ($attendance) use ($startOfMonth, $endOfMonth, $currentSession) {
                        return $attendance->attendance_date >= $startOfMonth
                            && $attendance->attendance_date <= $endOfMonth
                            && $attendance->school_class_id == $currentSession->school_class_id
                            && $attendance->section_id == $currentSession->section_id;
                    });

                    $totalDays = $monthAttendances->count();
                    if ($totalDays === 0) return 0;

                    $presentDays = $monthAttendances->where('status', 'Present')->count();
                    return round(($presentDays / $totalDays) * 100);
                }

                // Fallback: Query Database (Original Logic)
                $startOfMonth = Carbon::now()->startOfMonth();
                $endOfMonth = Carbon::now()->endOfMonth();

                $query = StudentAttendance::where('student_id', $this->id)
                    ->where('school_class_id', $currentSession->school_class_id)
                    ->where('section_id', $currentSession->section_id)
                    ->whereBetween('attendance_date', [$startOfMonth, $endOfMonth]);

                $totalDays = $query->clone()->count();

                if ($totalDays === 0) {
                    return 0;
                }

                $presentDays = $query->where('status', 'Present')->count();

                return round(($presentDays / $totalDays) * 100);
            }
        );
    }

    protected function photoUrl(): Attribute
    {
        return Attribute::make(
            get: function ($value, $attributes) {
                // Check if the 'photo' attribute in the database is not empty
                // and if the file actually exists in our storage.
                if (!empty($attributes['photo']) && Storage::disk('public')->exists($attributes['photo'])) {
                    // If it exists, return the full public URL to the file.
                    return \App\Support\Media::url($attributes['photo']);
                }

                // If no photo is set or the file is missing,
                // return a dynamic avatar with the student's initial.
                $initial = strtoupper(substr($attributes['first_name'] ?? 'S', 0, 1));
                return "https://ui-avatars.com/api/?name={$initial}&background=EBF2FA&color=7F92B4&size=128&bold=true&format=svg";
            }
        );
    }

    /**
     * M-2 FIX: Added school_id scope to prevent cross-school user lookup.
     */
    public function getParentAttribute()
    {
        if ($this->guardian_email) {
            $parentUser = User::where('email', $this->guardian_email)
                ->where('school_id', $this->school_id)
                ->first();
            if ($parentUser) {
                return $parentUser;
            }
        }

        return $this->user;
    }



    /**
     * Wallet Relationship
     */
    public function walletTransactions()
    {
        return $this->hasMany(WalletTransaction::class)->latest();
    }

    /**
     * Credit amount to student wallet
     */
    public function creditWallet($amount, $description = "Deposit", $depositId = null)
    {
        $this->walletTransactions()->create([
            'school_id' => $this->school_id,
            'amount' => $amount,
            'type' => 'credit',
            'description' => $description,
            'fee_deposit_id' => $depositId
        ]);

        $this->increment('wallet_balance', $amount);
    }

    /**
     * Debit amount from student wallet
     */
    public function debitWallet($amount, $description = "Payment", $depositId = null)
    {
        if ($this->wallet_balance < $amount) {
            throw new \Exception("Insufficient wallet balance");
        }

        $this->walletTransactions()->create([
            'school_id' => $this->school_id,
            'amount' => $amount,
            'type' => 'debit',
            'description' => $description,
            'fee_deposit_id' => $depositId
        ]);

        $this->decrement('wallet_balance', $amount);
    }

    /**
     * Centralized Email Resolver (Wise Fallback)
     * Returns the best available email for the specified recipient type.
     */
    public function getEmail(string $type = 'any'): ?string
    {
        $emails = [];

        if ($type === 'student') {
            $emails = [
                $this->student_email,
                $this->guardian_email,
                $this->parent_email,
                $this->user->email ?? null
            ];
        } elseif ($type === 'parent' || $type === 'guardian') {
            $emails = [
                $this->guardian_email,
                $this->parent_email,
                $this->user->email ?? null, // Parent-type User account
                $this->student_email
            ];
        } else {
            // Priority for ANY communication
            $emails = [
                $this->student_email,
                $this->guardian_email,
                $this->parent_email,
                $this->user->email ?? null
            ];
        }

        foreach ($emails as $email) {
            if ($this->isDeliverable($email)) {
                return $email;
            }
        }

        return null;
    }
    public function routeNotificationForSms($notification): ?string
    {
        return $this->father_phone
            ?? $this->guardian_phone
            ?? $this->mother_phone
            ?? $this->student_phone;
    }

    /**
     * Route notifications for the mail channel.
     * Implementing Enterprise-Grade Reliable Routing:
     * 1. Hierarchy: Student -> Guardian -> Parent -> User Account
     * 2. DNS/MX Verification: Protects SMTP reputation from bounces.
     */
    public function routeNotificationForMail($notification)
    {
        // Use 'any' type to ensure highest probability of delivery
        return $this->getEmail('any');
    }

    /**
     * Helper to verify if the student's email is a real, deliverable address.
     */
    public function isDeliverable($email): bool
    {
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->logDeliverabilityFailure($email, 'Invalid Format');
            return false;
        }

        if (!str_contains($email, '.')) {
            $this->logDeliverabilityFailure($email, 'Invalid Domain Structure');
            return false;
        }

        $domain = substr(strrchr($email, "@"), 1);
        $isDnsValid = checkdnsrr($domain, "MX") || checkdnsrr($domain, "A");

        if (!$isDnsValid) {
            $this->logDeliverabilityFailure($email, 'DNS/MX Record Missing');
        }

        return $isDnsValid;
    }

    /**
     * Log deliverability failures for reporting.
     */
    protected function logDeliverabilityFailure($email, $reason)
    {
        try {
            $schoolId = $this->school_id ?? ($this->school->id ?? null);

            if (!$schoolId) {
                // If school_id is missing, try to get from current session if available or skip
                // This is a safety measure to prevent foreign key errors
                return;
            }

            $notificationClass = null;
            $backtrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 15);
            foreach ($backtrace as $frame) {
                if (isset($frame['class'])) {
                    // Check if the class is a subclass of Notification but NOT a Channel class
                    if (is_subclass_of($frame['class'], \Illuminate\Notifications\Notification::class) && !str_contains($frame['class'], 'Channel')) {
                        $notificationClass = $frame['class'];
                        break;
                    }
                }
            }

            \App\Models\NotificationDeliverabilityLog::create([
                'school_id' => $schoolId,
                'notifiable_type' => get_class($this),
                'notifiable_id' => $this->id,
                'recipient_email' => $email,
                'status' => 'skipped',
                'reason' => $reason,
                'notification_class' => $notificationClass,
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Failed to log deliverability failure: " . $e->getMessage());
        }
    }

    // =========================================================================
    // CBC MODULE RELATIONSHIPS
    // =========================================================================

    /**
     * Get the student's CBC track assignment.
     */
    public function cbcTrack(): HasOne
    {
        return $this->hasOne(StudentCbcTrack::class);
    }

    /**
     * Determine if the student takes a specific subject via their CBC track.
     * Returns true if:
     *  - The student has no CBC track (legacy/non-CBC students take all subjects)
     *  - The subject is compulsory in their track
     *  - The subject is in their chosen electives
     */
    public function takesSubject(int $subjectId): bool
    {
        $studentTrack = $this->cbcTrack;

        // No CBC track assigned → student takes all subjects (non-CBC student)
        if (!$studentTrack) {
            return true;
        }

        // Check if subject is compulsory in the track
        $isCompulsory = CbcTrackSubject::where('cbc_track_id', $studentTrack->cbc_track_id)
            ->where('subject_id', $subjectId)
            ->where('is_compulsory', true)
            ->exists();

        if ($isCompulsory) {
            return true;
        }

        // Check if subject is in the student's chosen electives
        $electives = $studentTrack->elective_subject_ids ?? [];

        return in_array($subjectId, $electives);
    }

    /**
     * The elective subject IDs this student is actually enrolled in for a given
     * session, drawn from BOTH elective systems the app supports:
     *
     *   • "Assign Electives" screen  → student_elective_subjects pivot (session-scoped)
     *   • CBC tracks                 → StudentCbcTrack::elective_subject_ids
     *
     * An EMPTY array is meaningful: it means "no elective choice has been
     * recorded for this student", and callers MUST treat that as "takes every
     * subject" so classes that never used the feature are untouched.
     */
    public function enrolledElectiveSubjectIds(int $sessionId): array
    {
        // System A — the general-purpose Assign Electives screen.
        $assigned = \Illuminate\Support\Facades\DB::table('student_elective_subjects')
            ->where('student_id', $this->id)
            ->where('academic_session_id', $sessionId)
            ->pluck('subject_id')
            ->all();

        if (!empty($assigned)) {
            return array_map('intval', $assigned);
        }

        // System B — CBC track electives (only present for CBC schools).
        $track = $this->cbcTrack;
        if ($track && !empty($track->elective_subject_ids)) {
            return array_map('intval', (array) $track->elective_subject_ids);
        }

        return [];
    }

    /**
     * Should this subject appear on this student's exam outputs — marksheet,
     * admit card, marks-entry grid — for the given session?
     *
     * Rule (deliberately fail-open so legacy data never breaks):
     *   • Compulsory / untyped subjects always show.
     *   • An elective shows only if the student chose it …
     *   • … UNLESS the student has no elective choice recorded at all, in which
     *     case everything shows (an un-assigned class behaves exactly as before).
     */
    public function takesExamSubject(Subject $subject, int $sessionId): bool
    {
        // Only elective-type subjects are ever filtered. Compulsory stays.
        if (($subject->type ?? null) !== 'elective') {
            return true;
        }

        $chosen = $this->enrolledElectiveSubjectIds($sessionId);

        // No elective choices recorded anywhere → don't filter (show all).
        if (empty($chosen)) {
            return true;
        }

        return in_array((int) $subject->id, $chosen, true);
    }

    /**
     * Sibling Relationship: Matches other active students with exactly the same guardian_email in the same school.
     */
    public function siblings()
    {
        return $this->hasMany(Student::class, 'guardian_email', 'guardian_email')
                    ->where('status', 'active')
                    ->whereNotNull('guardian_email')
                    ->where('guardian_email', '!=', '');
    }
}
