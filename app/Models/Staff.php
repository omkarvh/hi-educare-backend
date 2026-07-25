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
        return $this->hasMany(CustomFieldValue::class, 'record_id');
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

        // 2. Get sections from classes where this staff is the class-level coordinator
        $coordinatedClasses = SchoolClass::where('coordinator_id', $this->id)
            ->pluck('id');

        $classCoordinatedSections = Section::whereIn('school_class_id', $coordinatedClasses)
            ->pluck('id');

        // 3. Get sections where this staff is the section-level coordinator / in-charge
        $sectionCoordinatedSections = Section::where('coordinator_id', $this->id)
            ->pluck('id');

        return $timetabledSections
            ->merge($classCoordinatedSections)
            ->merge($sectionCoordinatedSections)
            ->unique();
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
