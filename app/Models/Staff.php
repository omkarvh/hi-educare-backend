<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Collection;

class Staff extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use HasFactory, BelongsToSchool, Notifiable;
    use \OwenIt\Auditing\Auditable;

    /**
     * Employment statuses that revoke a staff member's ability to log in.
     * `active` and `on_leave` remain able to log in.
     */
    public const BLOCKED_LOGIN_STATUSES = ['suspended', 'resigned', 'terminated'];

    /**
     * Whether this staff member's employment status blocks login/system access.
     */
    public function isLoginBlocked(): bool
    {
        return in_array($this->status, self::BLOCKED_LOGIN_STATUSES, true);
    }

    protected $fillable = [
        'school_id',
        'user_id',
        'staff_id_card',
        'designation',
        'department',
        'phone',
        'gender',
        'date_of_birth',
        'date_of_joining',
        'address',
        'photo',
        'marital_status',
        'father_name',
        'mother_name',
        'qualification',
        'work_experience',
        'note',
        'bank_account_title',
        'bank_name',
        'bank_branch_name',
        'bank_account_number',
        'bank_ifsc_code',
        'facebook_url',
        'twitter_url',
        'linkedin_url',
        'instagram_url',
        'biometric_id',
        'attendance_lat',
        'attendance_lng',
        'attendance_radius',
        // Phase 1 — employment, statutory & lifecycle
        'employee_code',
        'employment_type',
        'confirmation_date',
        'reporting_manager_id',
        'emergency_contact_name',
        'emergency_contact_phone',
        'blood_group',
        'pan_number',
        'aadhaar_number',
        'pf_number',
        'esi_number',
        'uan_number',
        'tax_regime',
        'status',
        'exit_date',
        'exit_reason',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'date_of_joining' => 'date',
        'date_of_birth' => 'date',
        'confirmation_date' => 'date',
        'exit_date' => 'date',
    ];
    /**
     * Get the user record associated with this staff profile (for login, name, email).
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The staff member this employee reports to (self-referential).
     */
    public function reportingManager()
    {
        return $this->belongsTo(Staff::class, 'reporting_manager_id');
    }

    /**
     * Staff members who report to this employee.
     */
    public function reports(): HasMany
    {
        return $this->hasMany(Staff::class, 'reporting_manager_id');
    }

    /**
     * Get the salary record associated with this staff member.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function salary() // <-- ADD THIS METHOD
    {
        return $this->hasOne(StaffSalary::class);
    }


    public function assignedSubjects()
    {
        return $this->belongsToMany(Subject::class, 'section_subject_staff');
    }

    public function assignedSections()
    {
        return $this->belongsToMany(Section::class, 'section_subject_staff');
    }

    public function liveClasses()
    {
        return $this->hasMany(LiveClass::class);
    }

    public function reportedBehaviorRecords()
    {
        return $this->hasMany(StudentBehaviorRecord::class);
    }
    /**
     * Get all the custom field values for the staff member.
     */
    public function customFieldValues(): HasMany
    {
        // record_id is shared with students, so the type filter is not optional —
        // without it a staff member inherits the answers of the student with the
        // same id. Writers must pass record_type explicitly: a relation `where`
        // constrains the query but is not applied to models created through it.
        return $this->hasMany(CustomFieldValue::class, 'record_id')
            ->where('custom_field_values.record_type', CustomFieldValue::TYPE_STAFF);
    }

    // ADD THESE NEW RELATIONSHIPS
    public function payrolls(): HasMany
    {
        return $this->hasMany(PayrollItem::class);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(StaffAttendance::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(StaffDocument::class);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(StaffLoan::class);
    }

    public function employmentEvents(): HasMany
    {
        return $this->hasMany(StaffEmploymentEvent::class);
    }

    public function appraisals(): HasMany
    {
        return $this->hasMany(Appraisal::class);
    }


    /**
     * The sections that the staff member is assigned to teach.
     */
    public function sections()
    {
        return $this->belongsToMany(Section::class, 'section_subject_staff');
    }

    /**
     * The subjects that the staff member is assigned to teach.
     */
    public function subjects()
    {
        return $this->belongsToMany(Subject::class, 'section_subject_staff');
    }

    /**
     * ✅ THIS IS THE NEW RELATIONSHIP THAT FIXES THE ERROR.
     * It defines a direct relationship to the pivot table entries.
     */
    public function sectionSubjects(): HasMany
    {
        return $this->hasMany(SectionSubjectStaff::class);
    }

    public function getPhotoUrlAttribute()
    {
        return $this->photo ? \App\Support\Media::url($this->photo) : null;
    }



    /**
     * Get the unique Section IDs this staff member is assigned to in the timetable.
     * This is the most reliable way to know what a teacher is actively teaching.
     *
     * @return \Illuminate\Support\Collection
     */
    public function getAllottedSectionIds(): Collection
    {
        // 1. Get sections exactly assigned in timetables
        $timetabledSections = Timetable::where('staff_id', $this->id)
            ->pluck('section_id');

        // 2 + 3. Sections this staff member supervises as class coordinator or
        // section in-charge.
        return $timetabledSections
            ->merge($this->getSupervisedSectionIds())
            ->unique()
            ->values();
    }

    /**
     * Sections this staff member is *responsible for* rather than merely teaches
     * in: the ones they head as class coordinator (`school_classes.coordinator_id`)
     * or as section in-charge (`sections.coordinator_id`).
     *
     * Kept separate from `getAllottedSectionIds()` because supervision is a
     * stronger claim than a timetable period. Anything that scopes by "the
     * subject I teach" — marks entry, assessments — must widen to *every*
     * subject of a supervised section, otherwise a section in-charge with no
     * period of their own is filtered down to an empty dropdown. That was the
     * whole reason section in-charges appeared to have no authority: only this
     * signal identified them, and almost nothing read it.
     *
     * @return \Illuminate\Support\Collection<int, int>
     */
    public function getSupervisedSectionIds(): Collection
    {
        $coordinatedClasses = SchoolClass::where('coordinator_id', $this->id)
            ->pluck('id');

        $classCoordinatedSections = $coordinatedClasses->isEmpty()
            ? collect()
            : Section::whereIn('school_class_id', $coordinatedClasses)->pluck('id');

        $sectionCoordinatedSections = Section::where('coordinator_id', $this->id)
            ->pluck('id');

        return $classCoordinatedSections
            ->merge($sectionCoordinatedSections)
            ->unique()
            ->values();
    }

    /**
     * Class IDs this staff member supervises, derived from supervised sections.
     *
     * @return \Illuminate\Support\Collection<int, int>
     */
    public function getSupervisedClassIds(): Collection
    {
        $sectionIds = $this->getSupervisedSectionIds();

        if ($sectionIds->isEmpty()) {
            return collect();
        }

        return Section::whereIn('id', $sectionIds)
            ->pluck('school_class_id')
            ->unique()
            ->values();
    }

    /**
     * Every section this staff member is attached to by ANY route: a timetable
     * period, a `section_subject_staff` subject assignment, or a post held as
     * class coordinator / section in-charge.
     *
     * Note `getAllottedSectionIds()` deliberately does NOT include the subject
     * pivot — it means "actively teaching or responsible", which is the right
     * gate for taking attendance. Use this wider one where mere attachment is
     * enough (chat, CCTV, marks eligibility).
     *
     * @return \Illuminate\Support\Collection<int, int>
     */
    public function getRelatedSectionIds(): Collection
    {
        return \Illuminate\Support\Facades\DB::table('section_subject_staff')
            ->where('staff_id', $this->id)
            ->pluck('section_id')
            ->merge($this->getAllottedSectionIds())
            ->unique()
            ->values();
    }

    /**
     * Class IDs derived from {@see getRelatedSectionIds()}.
     *
     * @return \Illuminate\Support\Collection<int, int>
     */
    public function getRelatedClassIds(): Collection
    {
        $sectionIds = $this->getRelatedSectionIds();

        if ($sectionIds->isEmpty()) {
            return collect();
        }

        return Section::whereIn('id', $sectionIds)
            ->pluck('school_class_id')
            ->unique()
            ->values();
    }

    /**
     * Section IDs this staff member may enter marks / assessments for: the
     * sections they teach a subject in, are timetabled into, or supervise.
     *
     * @return \Illuminate\Support\Collection<int, int>
     */
    public function getGradableSectionIds(): Collection
    {
        return $this->getRelatedSectionIds();
    }

    /**
     * Subject IDs this staff member may enter marks for **in a given section**.
     *
     * A subject teacher gets their own subjects. A class coordinator or section
     * in-charge gets every subject taught in that section, because marks entry
     * for the section is part of the job. Returns null to mean "no restriction"
     * so callers can skip the filter entirely rather than build an IN () list.
     *
     * @return \Illuminate\Support\Collection<int, int>|null
     */
    public function getGradableSubjectIdsForSection(int $sectionId): ?Collection
    {
        if ($this->getSupervisedSectionIds()->contains($sectionId)) {
            return null; // supervises the section — every subject is in scope
        }

        return \Illuminate\Support\Facades\DB::table('section_subject_staff')
            ->where('staff_id', $this->id)
            ->where('section_id', $sectionId)
            ->pluck('subject_id')
            ->merge(
                Timetable::where('staff_id', $this->id)
                    ->where('section_id', $sectionId)
                    ->pluck('subject_id')
            )
            ->filter()
            ->unique()
            ->values();
    }

    /**
     * Get the unique School Class IDs this staff member is assigned to,
     * based on the sections they teach.
     *
     * @return \Illuminate\Support\Collection
     */
    public function getAllottedClassIds(): Collection
    {
        $sectionIds = $this->getAllottedSectionIds();

        if ($sectionIds->isEmpty()) {
            return collect(); // Return an empty collection if they teach no sections
        }

        // Find the parent class for each of the unique sections
        return Section::whereIn('id', $sectionIds)
            ->pluck('school_class_id')
            ->unique();
    }

    /**
     * Route notifications for the mail channel.
     */
    public function routeNotificationForMail($notifiable): ?string
    {
        $email = $this->user->email ?? null;

        if ($email && $this->isDeliverable($email)) {
            return $email;
        }

        return null;
    }

    /**
     * Helper to verify if the email is a real, deliverable address.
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

    /**
     * Route notifications for the SMS channel.
     */
    public function routeNotificationForSms($notifiable): ?string
    {
        return $this->phone;
    }
}
