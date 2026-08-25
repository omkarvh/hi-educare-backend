<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A chapter, a topic inside one, or a sub-topic inside that. Three levels:
 * a null `parent_id` is a chapter, a chapter's child is a topic, a topic's
 * child is a sub-topic.
 *
 * Depth is capped by convention rather than a column, and capped at three
 * rather than left open, because the consumers pull in opposite directions: an
 * author tagging a question wants the finest grain the syllabus names, while
 * the mastery report and the topic heatmap need enough attempts per row to mean
 * anything. Three levels is where a real syllabus stops; past that the report
 * fragments into rows of three attempts each. Reporting therefore rolls
 * sub-topics up into their topic — see rollupId().
 */
class QuestionTopic extends Model
{
    use HasFactory, BelongsToSchool, SoftDeletes;

    /** Chapter → topic → sub-topic. Deeper is refused at the controller. */
    public const MAX_DEPTH = 3;

    protected $fillable = [
        'school_id', 'subject_id', 'parent_id', 'name', 'code', 'position',
    ];

    protected $casts = [
        'position' => 'integer',
    ];

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position')->orderBy('name');
    }

    public function questions()
    {
        return $this->hasMany(QuestionBank::class, 'question_topic_id');
    }

    public function isChapter(): bool
    {
        return $this->parent_id === null;
    }

    /**
     * "Algebra › Quadratics › Factorising", or just the name for a chapter.
     *
     * Only walks ancestors that are already loaded — a picker renders hundreds
     * of these and a lazy walk would be a query per row per level. Callers that
     * want the full path eager-load `parent.parent`; one that does not gets a
     * shorter label rather than a slow page.
     */
    public function fullName(): string
    {
        $parts = [$this->name];

        for ($node = $this; $node->parent_id && $node->relationLoaded('parent') && $node->parent;) {
            $node = $node->parent;
            array_unshift($parts, $node->name);
        }

        return implode(' › ', $parts);
    }

    /**
     * Depth in the tree: 1 for a chapter, 2 for a topic, 3 for a sub-topic.
     *
     * Walks parents by query when they are not loaded — only ever called on a
     * single row (the store() guard), never in a loop over a picker.
     */
    public function depth(): int
    {
        $depth = 1;

        for ($node = $this; $node->parent_id && $depth < self::MAX_DEPTH + 1;) {
            $node = $node->parent;

            if (!$node) {
                break;
            }

            $depth++;
        }

        return $depth;
    }

    /**
     * The topic this row's results are reported under: a sub-topic reports
     * against its parent topic, everything else against itself.
     *
     * The practice ladder still steps per sub-topic — this only governs how
     * mastery is grouped, so that tagging more finely sharpens practice without
     * shattering the report into rows too thin to read.
     *
     * Needs `parent` loaded to see a sub-topic as one; an unloaded row reports
     * as itself, which is the safe direction (a real row, never a wrong parent).
     */
    public function rollupId(): int
    {
        return $this->parent_id && $this->relationLoaded('parent') && $this->parent?->parent_id
            ? (int) $this->parent_id
            : (int) $this->id;
    }

    public function scopeChapters(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    public function scopeForSubject(Builder $query, ?int $subjectId): Builder
    {
        return $subjectId ? $query->where('subject_id', $subjectId) : $query;
    }

    /**
     * This topic and every descendant, for "all questions under Algebra".
     *
     * Sweeps level by level rather than one hop down. The single-hop version
     * this replaces could not see a chapter's sub-topics, which made the
     * delete guard in QuestionTopicController lie: a chapter whose sub-topics
     * still held tagged questions counted as empty, was deleted, and those
     * questions silently vanished from every mastery report.
     *
     * Bounded by MAX_DEPTH so a cycle (only reachable by a hand-edited row)
     * cannot spin here.
     *
     * @return array<int, int>
     */
    public function selfAndDescendantIds(): array
    {
        return static::expandIds([(int) $this->id]);
    }

    /**
     * The same sweep over several roots at once: the given ids plus everything
     * beneath them, in one query per level rather than per id.
     *
     * This is what makes a parent id usable as a filter. Anything that narrows
     * questions by topic has to expand first — questions are tagged to the leaf
     * an author picked, so an un-expanded parent id matches nothing and the
     * filter silently reports an empty bank.
     *
     * @param  array<int, int> $ids
     * @return array<int, int>
     */
    public static function expandIds(array $ids): array
    {
        $all = array_values(array_unique(array_map('intval', $ids)));
        $frontier = $all;

        for ($level = 1; $level < self::MAX_DEPTH && $frontier; $level++) {
            $frontier = static::query()
                ->whereIn('parent_id', $frontier)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $all = array_merge($all, $frontier);
        }

        return array_values(array_unique($all));
    }
}
