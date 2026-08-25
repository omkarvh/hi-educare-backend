<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SchoolClass extends Model
{
    use HasFactory, BelongsToSchool;
    protected $fillable = ['name', 'sort_order', 'school_id', 'coordinator_id', 'period_set_id'];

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
     * `{t}` is a placeholder for the table (or alias) the columns belong to —
     * see levelOrderSql(). The columns MUST stay qualified: the moment a caller
     * joins `sections`, `subjects` or `students`, all of which also have a
     * `name` column, a bare `name` here is an ambiguous-column fatal.
     *
     * Kept as a constant so levelOrderSql() is the only place that reads it and
     * the SQL is not duplicated. MySQL-specific (REGEXP, SUBSTRING_INDEX) —
     * anything exercising it must run on the MySQL connection, not sqlite.
     */
    private const NAME_RANK_TEMPLATE = "
            CASE
                WHEN LOWER({t}.name) LIKE '%nursery%' THEN 1
                WHEN LOWER({t}.name) LIKE '%lkg%' OR LOWER({t}.name) = 'lkg' THEN 2
                WHEN LOWER({t}.name) LIKE '%ukg%' OR LOWER({t}.name) = 'ukg' THEN 3
                WHEN LOWER({t}.name) LIKE '%kg%' OR LOWER({t}.name) LIKE '%kinder%' THEN 4
                WHEN LOWER({t}.name) LIKE '%pp1%' OR LOWER({t}.name) LIKE '%pre-primary 1%' THEN 2
                WHEN LOWER({t}.name) LIKE '%pp2%' OR LOWER({t}.name) LIKE '%pre-primary 2%' THEN 3
                WHEN {t}.name REGEXP '[IVXivx]+$' THEN
                    CASE
                        WHEN UPPER(TRIM(SUBSTRING_INDEX({t}.name, ' ', -1))) = 'I'    THEN 10
                        WHEN UPPER(TRIM(SUBSTRING_INDEX({t}.name, ' ', -1))) = 'II'   THEN 11
                        WHEN UPPER(TRIM(SUBSTRING_INDEX({t}.name, ' ', -1))) = 'III'  THEN 12
                        WHEN UPPER(TRIM(SUBSTRING_INDEX({t}.name, ' ', -1))) = 'IV'   THEN 13
                        WHEN UPPER(TRIM(SUBSTRING_INDEX({t}.name, ' ', -1))) = 'V'    THEN 14
                        WHEN UPPER(TRIM(SUBSTRING_INDEX({t}.name, ' ', -1))) = 'VI'   THEN 15
                        WHEN UPPER(TRIM(SUBSTRING_INDEX({t}.name, ' ', -1))) = 'VII'  THEN 16
                        WHEN UPPER(TRIM(SUBSTRING_INDEX({t}.name, ' ', -1))) = 'VIII' THEN 17
                        WHEN UPPER(TRIM(SUBSTRING_INDEX({t}.name, ' ', -1))) = 'IX'   THEN 18
                        WHEN UPPER(TRIM(SUBSTRING_INDEX({t}.name, ' ', -1))) = 'X'    THEN 19
                        WHEN UPPER(TRIM(SUBSTRING_INDEX({t}.name, ' ', -1))) = 'XI'   THEN 20
                        WHEN UPPER(TRIM(SUBSTRING_INDEX({t}.name, ' ', -1))) = 'XII'  THEN 21
                        ELSE 50
                    END
                ELSE 50
            END
        ";

    /**
     * The level-order SQL expression: explicit sort_order when the school has
     * set one, otherwise the name heuristic above.
     *
     * This exists for the query-builder aggregates that scopeOrderedByLevel()
     * cannot reach — the class-wise dashboard cards and reports that join
     * `school_classes` and would otherwise fall back to ORDER BY name. Pass the
     * table or alias those columns live under.
     *
     * On a GROUP BY query, wrap the result in MIN(): `strict` is on for both
     * MySQL connections, so ONLY_FULL_GROUP_BY rejects a bare `sort_order`
     * reference that is neither grouped nor aggregated (error 1055).
     *
     *   ->orderByRaw('MIN(' . SchoolClass::levelOrderSql() . ')')
     *
     * @param  string  $table  table or alias owning `name` and `sort_order`
     */
    public static function levelOrderSql(string $table = 'school_classes'): string
    {
        // Never interpolate a caller-supplied identifier raw.
        $t = preg_replace('/[^A-Za-z0-9_]/', '', $table);

        return 'COALESCE(' . $t . '.sort_order, '
            . str_replace('{t}', $t, self::NAME_RANK_TEMPLATE) . ')';
    }

    /**
     * Scope: order a school's classes for display.
     *
     * Precedence:
     *   1. sort_order          — the school's own explicit drag-order, when set.
     *   2. NAME_RANK_TEMPLATE  — the legacy name heuristic, when sort_order is NULL.
     *   3. name                — deterministic tiebreak.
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
     *
     * ANY query returning more than one class for display must call this.
     * `orderBy('name')` on classes is always a bug — MySQL byte-compares, so it
     * puts Class IX between Class IV and Class V and drops Nursery/KG after
     * Class XII. See docs/class-ordering-consistency-plan.md.
     */
    public function scopeOrderedByLevel($query)
    {
        $table = $this->getTable();

        return $query
            ->orderByRaw(static::levelOrderSql($table))
            ->orderBy($table . '.name');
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

    /**
     * The period set (shift) this class follows. NULL period_set_id means the class
     * uses the school's default set — resolve via PeriodSet::forSection().
     */
    public function periodSet()
    {
        return $this->belongsTo(PeriodSet::class);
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
