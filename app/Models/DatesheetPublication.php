<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A released datesheet for an exam (school-wide when school_class_id is null).
 *
 * NOTE FOR FUTURE EDITORS — do NOT add `protected static function booted()` here.
 * BelongsToSchool declares booted() itself, so one defined on this model would
 * take precedence and silently discard BOTH the SchoolScope global scope and the
 * automatic school_id assignment — a cross-tenant leak with no error.
 */
class DatesheetPublication extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'exam_id',
        'school_class_id',
        'published_at',
        'published_by',
        'pdf_path',
        'notes',
        'revision',
        'notified_at',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'notified_at'  => 'datetime',
        'revision'     => 'integer',
    ];

    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function publisher()
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    /** A null class means one combined sheet covering every class in scope. */
    public function isCombined(): bool
    {
        return $this->school_class_id === null;
    }

    public function label(): string
    {
        return $this->isCombined()
            ? 'All ' . terms('class', lower: true)
            : ($this->schoolClass->name ?? 'Unknown');
    }

    /** Public URL of the rendered PDF, or null when it was never stored. */
    public function pdfUrl(): ?string
    {
        return $this->pdf_path ? \App\Support\Media::url($this->pdf_path) : null;
    }
}
