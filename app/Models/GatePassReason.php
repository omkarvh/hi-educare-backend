<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * Per-school reason catalogue for gate passes ("Sick", "Parent pickup", "Official duty").
 *
 * The reason drives policy: whether the exit needs approval, whether the parent must
 * consent, and what it does to the day's attendance. Defaults are installed per school by
 * GatePassDefaultsService.
 *
 * Must not declare booted() — BelongsToSchool owns it.
 */
class GatePassReason extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;
    use BelongsToSchool;

    public const APPLIES_STUDENT = 'student';
    public const APPLIES_STAFF = 'staff';
    public const APPLIES_BOTH = 'both';

    protected $fillable = [
        'school_id',
        'name',
        'applies_to',
        'default_attendance_effect',
        'requires_approval',
        'requires_parent_consent',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'requires_approval' => 'boolean',
        'requires_parent_consent' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function passes()
    {
        return $this->hasMany(GatePass::class, 'reason_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Reasons offered for a given subject kind, including the "both" ones. */
    public function scopeFor(Builder $query, string $appliesTo): Builder
    {
        return $query->whereIn('applies_to', [$appliesTo, self::APPLIES_BOTH]);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }
}
