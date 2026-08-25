<?php

namespace App\Models\Lead;

use App\Models\AdmissionEnquiry;
use App\Models\User;
use App\Support\Lead\ApplicationSchema;
use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * The admission application attached to a lead — one row per lead.
 *
 * `data` is keyed by App\Support\Lead\ApplicationSchema field keys. Read it
 * through ApplicationMapper rather than directly: the mapper is what folds in
 * the values the lead record already holds (name, parent, phone, email).
 *
 * @see \App\Support\Lead\ApplicationMapper
 */
class LeadApplication extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    use BelongsToSchool;

    public const VIA_STAFF = 'staff';
    public const VIA_PUBLIC = 'public_apply';
    public const VIA_PARENT_LINK = 'parent_link';
    public const VIA_IMPORT = 'import';

    protected $fillable = [
        'school_id',
        'admission_enquiry_id',
        'data',
        'completeness_pct',
        'missing_required',
        'form_version',
        'submitted_via',
        'submitted_by',
        'submitted_at',
        'declaration_accepted_at',
        'signature_path',
    ];

    protected $casts = [
        'data' => 'array',
        'missing_required' => 'array',
        'completeness_pct' => 'integer',
        'form_version' => 'integer',
        'submitted_at' => 'datetime',
        'declaration_accepted_at' => 'datetime',
    ];

    /**
     * Applications carry PII (Aadhaar, income, medical history). Auditing every
     * keystroke of the whole blob would copy all of it into the audit table on
     * each partial save — the useful signal is that the application changed.
     *
     * @see docs memory: "$hidden ≠ audit-exclude"
     */
    protected $auditExclude = ['data', 'missing_required'];

    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(AdmissionEnquiry::class, 'admission_enquiry_id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    /** The catalogue version these answers were captured under. */
    public function isCurrentVersion(): bool
    {
        return $this->form_version === ApplicationSchema::VERSION;
    }
}
