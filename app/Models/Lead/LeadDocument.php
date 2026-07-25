<?php

namespace App\Models\Lead;

use App\Models\AdmissionEnquiry;
use App\Models\User;
use App\Support\Media;
use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * An uploaded applicant document + its verification state.
 */
class LeadDocument extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    use BelongsToSchool;

    public const STATUS_PENDING = 'pending';
    public const STATUS_VERIFIED = 'verified';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'school_id',
        'admission_enquiry_id',
        'lead_document_requirement_id',
        'label',
        'file_path',
        'uploaded_by',
        'status',
        'reviewed_by',
        'reviewed_at',
        'review_note',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(AdmissionEnquiry::class, 'admission_enquiry_id');
    }

    public function requirement(): BelongsTo
    {
        return $this->belongsTo(LeadDocumentRequirement::class, 'lead_document_requirement_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** Signed, short-lived URL to the private file. */
    public function getFileUrlAttribute(): ?string
    {
        return $this->file_path ? Media::url($this->file_path) : null;
    }

    public function isVerified(): bool
    {
        return $this->status === self::STATUS_VERIFIED;
    }
}
