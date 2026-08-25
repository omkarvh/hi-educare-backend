<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GeneratedDocument extends Model
{
    /**
     * The stable label written into `document_type` for exit documents.
     *
     * Every other row records the template's own name. This one value is
     * machine-checkable because the TC & Exit module keys its Pending Exit queue
     * on it. @see docs/student-exit-tc-plan.md §3
     */
    public const TYPE_TRANSFER_CERTIFICATE = 'Transfer Certificate';

    protected $fillable = [
        'school_id',
        'student_id',
        'certificate_id',
        'document_type',
        'html_content',
        'file_path',   // rendered image (engagement creatives) on `file_disk`
        'file_disk',
        'generated_by',
        'status',
    ];

    /**
     * Public/consumable URL for a rendered image row (engagement creatives).
     * Null for HTML-only certificate rows.
     */
    public function fileUrl(): ?string
    {
        if (!$this->file_path) {
            return null;
        }

        return \Illuminate\Support\Facades\Storage::disk($this->file_disk ?: 'public')->url($this->file_path);
    }

    /**
     * Archived rows that are a Transfer / Leaving Certificate.
     *
     * Deliberately a union of two truths, because they can disagree:
     *  - `document_type` is what the row was labelled WHEN IT WAS PRINTED;
     *  - the template's current `is_exit_document` is what the school says TODAY.
     *
     * A school that prints ten TCs and only then ticks the box would otherwise
     * see none of them in the Pending Exit queue — which is exactly when they
     * need it most.
     */
    public function scopeExitDocuments($query)
    {
        return $query->where(function ($q) {
            $q->where('document_type', self::TYPE_TRANSFER_CERTIFICATE)
              ->orWhereHas('certificate', fn ($c) => $c->where('is_exit_document', true));
        });
    }

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function certificate()
    {
        return $this->belongsTo(Certificate::class);
    }

    public function generatedBy()
    {
        return $this->belongsTo(User::class, 'generated_by');
    }
}
