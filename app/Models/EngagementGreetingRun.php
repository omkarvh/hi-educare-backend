<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Audit + idempotency ledger for auto-greetings (birthday / festival). The
 * unique key (school_id, kind, subject_type, subject_id, run_date) guarantees a
 * greeting is sent at most once per subject per day even if the scheduler
 * double-fires. Written by the send commands.
 *
 * No booted() — BelongsToSchool owns it. The send commands run without an auth
 * context (SchoolScope is a no-op there), so they always pass school_id
 * explicitly.
 */
class EngagementGreetingRun extends Model
{
    use HasFactory, BelongsToSchool;

    public const KIND_BIRTHDAY = 'birthday';
    public const KIND_FESTIVAL = 'festival';

    protected $fillable = [
        'school_id', 'kind', 'subject_type', 'subject_id', 'run_date',
        'generated_document_id', 'channels_sent', 'status', 'error',
    ];

    protected $casts = [
        'run_date'      => 'date',
        'channels_sent' => 'array',
    ];

    public function generatedDocument(): BelongsTo
    {
        return $this->belongsTo(GeneratedDocument::class);
    }
}
