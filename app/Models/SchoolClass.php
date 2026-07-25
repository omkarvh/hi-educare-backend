<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SchoolClass extends Model
{
    use HasFactory, BelongsToSchool;
    protected $fillable = ['name', 'sort_order', 'school_id', 'coordinator_id'];

    protected $casts = ['sort_order' => 'integer'];

    /**
     * NOTE FOR FUTURE EDITORS — do NOT add `protected static function booted()`
     * to this model. BelongsToSchool declares booted() itself (rather than the
     * bootBelongsToSchool() convention), so a booted() defined here would take
     * precedence over the trait's and silently discard BOTH the SchoolScope
     * global scope and the automatic school_id assignment — a cross-tenant data
     * leak with no error to warn you. Model-event logic for this model belongs
     * in an observer or the calling controller. This is why nextSortOrder()
     * below is a plain static helper called from the controller, and not a
     * creating() hook.
     */

    /**
     * The name-ranking expression used when a school has NOT set an explicit
     * order: Nursery → KG → Class I → XII. Understands Roman numerals and
     * pre-primary levels; anything unrecognised ranks 50 and then sorts by name.
     *
     * Kept as a constant so scopeOrderedByLevel() is the only place that reads
     * it and the SQL is not duplicated.
     */
    private const NAME_RANK_SQL = "
            CASE
                WHEN LOWER(name) LIKE '%nursery%' THEN 1
                WHEN LOWER(name) LIKE '%lkg%' OR LOWER(name) = 'lkg' THEN 2
                WHEN LOWER(name) LIKE '%ukg%' OR LOWER(name) = 'ukg' THEN 3
                WHEN LOWER(name) LIKE '%kg%' OR LOWER(name) LIKE '%kinder%' THEN 4
                WHEN LOWER(name) LIKE '%pp1%' OR LOWER(name) LIKE '%pre-primary 1%' THEN 2
                WHEN LOWER(name) LIKE '%pp2%' OR LOWER(name) LIKE '%pre-primary 2%' THEN 3
                WHEN name REGEXP '[IVXivx]+$' THEN
                    CASE
                        WHEN UPPER(TRIM(SUBSTRING_INDEX(name, ' ', -1))) = 'I'    THEN 10
                        WHEN UPPER(TRIM(SUBSTRING_INDEX(name, ' ', -1))) = 'II'   THEN 11
                        WHEN UPPER(TRIM(SUBSTRING_INDEX(name, ' ', -1))) = 'III'  THEN 12
                        WHEN UPPER(TRIM(SUBSTRING_INDEX(name, ' ', -1))) = 'IV'   THEN 13
                        WHEN UPPER(TRIM(SUBSTRING_INDEX(name, ' ', -1))) = 'V'    THEN 14
                        WHEN UPPER(TRIM(SUBSTRING_INDEX(name, ' ', -1))) = 'VI'   THEN 15
                        WHEN UPPER(TRIM(SUBSTRING_INDEX(name, ' ', -1))) = 'VII'  THEN 16
                        WHEN UPPER(TRIM(SUBSTRING_INDEX(name, ' ', -1))) = 'VIII' THEN 17
                        WHEN UPPER(TRIM(SUBSTRING_INDEX(name, ' ', -1))) = 'IX'   THEN 18
                        WHEN UPPER(TRIM(SUBSTRING_INDEX(name, ' ', -1))) = 'X'    THEN 19
                        WHEN UPPER(TRIM(SUBSTRING_INDEX(name, ' ', -1))) = 'XI'   THEN 20
                        WHEN UPPER(TRIM(SUBSTRING_INDEX(name, ' ', -1))) = 'XII'  THEN 21
                        ELSE 50
                    END
                ELSE 50
            END
        ";

    /**
     * Scope: order a school's classes for display.
     *
     * Precedence:
     *   1. sort_order       — the school's own explicit drag-order, when set.
     *   2. NAME_RANK_SQL    — the legacy name heuristic, when sort_order is NULL.
     *   3. name             — deterministic tiebreak.
     *
     * For any school that has never reordered, every sort_order is NULL, so
     * COALESCE collapses to exactly the expression this scope used before and
     * the result set is unchanged. The `name` tiebreak is new: previously rows
     * sharing a rank (notably everything landing in the ELSE 50 bucket) came
     * back in whatever order InnoDB happened to produce, which is arbitrary and
     * not stable across queries. Sorting those by name is what the old comment
     * already claimed the scope did ("falls back to alphabetical"), so this
     * makes the documented behaviour actually true and removes a real source of
     * flaky ordering.
     */
    public function scopeOrderedByLevel($query)
    {
        return $query
            ->orderByRaw('COALESCE(sort_order, ' . self::NAME_RANK_SQL . ')')
            ->orderBy('name');
    }

    /**
     * The next sort_order for a class being created in $schoolId, or NULL when
     * that school has never set an explicit order.
     *
     * Returning NULL is the important half: a school still on the name
     * heuristic must STAY on it when it adds a class, so that a newly created
     * "Class VI" slots into its correct place rather than being pinned to the
     * end. Only once a school has opted into explicit ordering does a new class
     * get appended.
     */
    public static function nextSortOrder(int $schoolId): ?int
    {
        $max = static::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->max('sort_order');

        return $max === null ? null : ((int) $max) + 1;
    }

    public function coordinator()
    {
        return $this->belongsTo(Staff::class, 'coordinator_id');
    }

    public function sections()
    {
        return $this->hasMany(Section::class);
    }

    public function studentSessions()
    {
        return $this->hasMany(StudentSession::class);
    }
    public function subjects()
    {
        return $this->belongsToMany(Subject::class, 'class_subject');
    }

    public function syllabuses()
    {
        return $this->hasMany(Syllabus::class);
    }

    public function examMarkDistributions()
    {
        return $this->hasMany(ExamMarkDistribution::class);
    }

    public function cocurricularAreas()
    {
        return $this->belongsToMany(CocurricularArea::class, 'cocurricular_area_class');
    }
}
