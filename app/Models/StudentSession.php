<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable;

class StudentSession extends Model implements Auditable
{
    use HasFactory, \OwenIt\Auditing\Auditable;

    /** Canonical per-year enrollment statuses (see StudentLifecycleService). */
    public const STATUS_ACTIVE    = 'active';    // enrolled this year
    public const STATUS_PROMOTED  = 'promoted';  // moved on to the next year
    public const STATUS_GRADUATED = 'graduated'; // completed in this (final) year
    public const STATUS_LEFT      = 'left';      // withdrew during/at this year

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'student_session';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'student_id',
        'academic_session_id',
        'school_class_id',
        'section_id',
        'status',
    ];

    /**
     * How a year ended, in the words a school actually uses, plus the badge
     * class the list uses to render it. Keyed by `student_session.status`.
     *
     * This is display metadata about an OUTCOME — it must never be used to
     * decide whether an enrollment row is visible. See Student::onRegister().
     */
    public const OUTCOMES = [
        self::STATUS_ACTIVE    => ['label' => 'Studying',  'badge' => 'success'],
        self::STATUS_PROMOTED  => ['label' => 'Promoted',  'badge' => 'primary'],
        self::STATUS_GRADUATED => ['label' => 'Passed Out', 'badge' => 'info'],
        self::STATUS_LEFT      => ['label' => 'Left',      'badge' => 'secondary'],
    ];

    /** Human label for a raw enrollment status ('promoted' → 'Promoted'). */
    public static function outcomeLabel(?string $status): string
    {
        return self::OUTCOMES[$status]['label'] ?? ucfirst((string) $status);
    }

    /** Bootstrap badge suffix for a raw enrollment status ('promoted' → 'primary'). */
    public static function outcomeBadge(?string $status): string
    {
        return self::OUTCOMES[$status]['badge'] ?? 'light';
    }

    /**
     * Get the academic session for this enrollment.
     */
    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    /**
     * Get the student for this enrollment.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * Get the class for this enrollment.
     * We name it schoolClass to avoid conflicts with the 'class' keyword.
     */
    public function schoolClass(): BelongsTo
    {
        // Explicitly provide the foreign key 'school_class_id'
        return $this->belongsTo(SchoolClass::class, 'school_class_id');
    }

    /**
     * Get the section for this enrollment.
     */
    public function section(): BelongsTo
    {
        // The foreign key 'section_id' matches the relationship name,
        // but it's good practice to be explicit.
        return $this->belongsTo(Section::class, 'section_id');
    }
}