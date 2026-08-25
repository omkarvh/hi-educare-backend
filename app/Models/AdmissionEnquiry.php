<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use App\Traits\BelongsToSchool;

class AdmissionEnquiry extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use \OwenIt\Auditing\Auditable;
    use BelongsToSchool;

    // 1. ALLOW SAVING NEW DATA (Fix for missing Transaction ID)
    protected $fillable = [
        'school_id',
        'student_name',
        'photo', // <--- Add this line
        'class_name',
        'parent_name',
        'phone',
        'email',
        'notes',
        'source',
        'enquiry_date',
        'follow_up_date',
        'status',
        'assigned_to',
        // Add these new fields:
        'custom_values',
        'admission_fee',
        'payment_status',
        'transaction_id',
        'payment_proof',
        // Lead Management (Phase 0) — this record IS the lead.
        'admission_source_id',
        'academic_session_id',
        'school_class_id',
        'pipeline_stage_id',
        'converted_student_id',
        'converted_at',
        'application_no',
        'expected_join_date',
        'lost_reason',
        'lead_score',
        'lead_temperature',
        'utm_source',
        'utm_medium',
        'utm_campaign',
    ];

    // 2. CONVERT DATA TYPES (Fix for "No additional data captured")
    protected $casts = [
        'custom_values' => 'array', // This is required to read the JSON fields
        'enquiry_date' => 'date',
        'follow_up_date' => 'date',
        'admission_fee' => 'decimal:2',
        'converted_at' => 'datetime',
        'expected_join_date' => 'date',
        'lead_score' => 'integer',
    ];

    public function assignedStaff()
    {
        return $this->belongsTo(Staff::class, 'assigned_to');
    }

    /**
     * Structured lead source (legacy `source` string column kept as a snapshot).
     * NOTE: named `leadSource` — NOT `source` — because a `source` column exists
     * and would shadow a `source()` relation (Eloquent returns the attribute).
     */
    public function leadSource()
    {
        return $this->belongsTo(\App\Models\Lead\LeadSource::class, 'admission_source_id');
    }

    /** Current position in the configurable admission pipeline. */
    public function pipelineStage()
    {
        return $this->belongsTo(\App\Models\Lead\LeadPipelineStage::class, 'pipeline_stage_id');
    }

    /** The student created when this lead was converted (the bridge). */
    public function convertedStudent()
    {
        return $this->belongsTo(\App\Models\Student::class, 'converted_student_id');
    }

    public function academicSession()
    {
        return $this->belongsTo(\App\Models\AcademicSession::class, 'academic_session_id');
    }

    public function schoolClass()
    {
        return $this->belongsTo(\App\Models\SchoolClass::class, 'school_class_id');
    }

    /** Whether this lead has already been converted into a real student. */
    public function isConverted(): bool
    {
        return $this->converted_student_id !== null;
    }

    /**
     * Get all follow-up entries for this enquiry, newest first.
     */
    public function followUps()
    {
        return $this->hasMany(EnquiryFollowUp::class, 'admission_enquiry_id')->latest('follow_up_date');
    }

    /** Unified activity timeline (Lead Management) — newest first. */
    public function activities()
    {
        return $this->hasMany(\App\Models\Lead\LeadActivity::class, 'admission_enquiry_id')->latest();
    }

    /** Open follow-up tasks (due date set, not yet completed). */
    public function openTasks()
    {
        return $this->hasMany(\App\Models\Lead\LeadActivity::class, 'admission_enquiry_id')
            ->whereNotNull('due_at')->whereNull('completed_at')->orderBy('due_at');
    }

    /** Uploaded application documents + their verification state. */
    public function documents()
    {
        return $this->hasMany(\App\Models\Lead\LeadDocument::class, 'admission_enquiry_id')->latest();
    }

    /** The lead's entrance test record (one per lead). */
    public function entranceTest()
    {
        return $this->hasOne(\App\Models\Lead\LeadEntranceTest::class, 'admission_enquiry_id');
    }

    /**
     * The admission application (one per lead) — the full student dataset
     * collected while the lead is worked, so conversion needs no re-typing.
     * Read its values through ApplicationMapper, not directly.
     */
    public function application()
    {
        return $this->hasOne(\App\Models\Lead\LeadApplication::class, 'admission_enquiry_id');
    }
    
    
    // Helper to get photo URL
    public function getPhotoUrlAttribute()
    {
        return $this->photo ? \App\Support\Media::url($this->photo) : asset('images/placeholder.jpg'); // Ensure you have a placeholder or handle null
    }

    
    
    
}