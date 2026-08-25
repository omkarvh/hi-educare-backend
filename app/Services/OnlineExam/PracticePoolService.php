<?php

declare(strict_types=1);

namespace App\Services\OnlineExam;

use App\Models\OnlineExam;
use App\Models\QuestionBank;
use App\Models\QuestionTopic;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

/**
 * What a student is allowed to see in SELF-DIRECTED practice.
 *
 * The bank is shared: the same questions feed real papers and practice. That
 * was safe while every practice set was hand-picked by a teacher, because a
 * human decided the exposure. Ad-hoc "practise my weak topics" draws from the
 * bank itself, and practice mode shows instant feedback plus `solution_html` —
 * so an unguarded pool would hand a student next week's question together with
 * its worked answer.
 *
 * This class is the ONLY place that decides. Nothing else may assemble a
 * practice pool — same discipline as AttemptService::isActionable. Re-deriving
 * the rule at a call site is how the two surfaces drift apart, and here the
 * drift leaks a paper.
 *
 * The rule, in one sentence: a question is withheld while it is committed to a
 * paper this student has not yet finished sitting, and it comes back the moment
 * that paper's window closes.
 *
 *   withheld  ── question is on an exam or quiz that TARGETS this student AND
 *                is NOT FINISHED (still a draft, or its window is still open or
 *                yet to open)
 *   withheld  ── question is flagged `practice_excluded` by a teacher
 *   released  ── the paper's window has passed: drilling what you were just
 *                tested on is the point of practice, not a leak
 *
 * Teacher-built practice sets deliberately do NOT go through here. A teacher
 * choosing to put a question in a practice paper is an informed decision about
 * their own bank; this guards the case where no human is in the loop.
 */
class PracticePoolService
{
    public function __construct(
        private readonly QuestionTypeRegistry $types,
    ) {
    }

    /**
     * Questions this student may be served in ad-hoc practice right now.
     *
     * @param  int|null            $subjectId  narrow to one subject (an ad-hoc set is single-subject:
     *                                         `online_exams.subject_id` is NOT NULL)
     * @param  array<int, int>|null $topicIds  narrow to specific topics (the weak ones)
     * @return Collection<int, QuestionBank>
     */
    public function poolFor(Student $student, ?int $subjectId = null, ?array $topicIds = null): Collection
    {
        $enrolment = $student->currentSession;

        if (!$enrolment) {
            return new Collection();
        }

        $classId = (int) $enrolment->school_class_id;
        $sectionId = (int) $enrolment->section_id;

        $query = QuestionBank::query()
            ->where('is_active', true)
            // The teacher's hard lock — never served in self-practice whatever
            // the schedule says.
            ->where(function (Builder $q) {
                $q->where('practice_excluded', false)->orWhereNull('practice_excluded');
            })
            // A student practises at their own level; the bank spans the school.
            ->where('school_class_id', $classId)
            // Only what a machine can mark. A paragraph answer in a self-practice
            // set would sit in `pending_review` forever — nobody is coming to
            // grade a set the student invented for themselves.
            ->whereIn('question_type', $this->types->autoGradableKeys())
            // Comprehension containers are not answerable; their children are.
            ->whereNotIn('question_type', ['comprehension']);

        if ($subjectId !== null) {
            $query->where('subject_id', $subjectId);
        }

        if ($topicIds !== null) {
            // Expanded, because the ids arriving here are reporting-level
            // topics (topicMastery rolls sub-topics up into their parent) while
            // questions are tagged to the leaf the author picked. Matching the
            // parent id literally would find nothing, and generate()'s
            // empty-pool fallback would quietly widen the set to the whole
            // subject — the student would get "practise my weak topics" and be
            // served anything at all.
            $query->whereIn('question_topic_id', QuestionTopic::expandIds($topicIds));
        }

        $withheld = $this->committedQuestionIds($student, $classId, $sectionId);

        if ($withheld->isNotEmpty()) {
            $query->whereNotIn('id', $withheld->all());
        }

        return $query->get();
    }

    /**
     * Question ids withheld because they are committed to a paper this student
     * has not finished sitting.
     *
     * Returned rather than applied as a subquery so callers (and the teacher's
     * "why can't they practise this?" answer) can inspect the set.
     *
     * @return Collection<int, int>
     */
    public function committedQuestionIds(Student $student, ?int $classId = null, ?int $sectionId = null): Collection
    {
        if ($classId === null || $sectionId === null) {
            $enrolment = $student->currentSession;

            if (!$enrolment) {
                return new Collection();
            }

            $classId ??= (int) $enrolment->school_class_id;
            $sectionId ??= (int) $enrolment->section_id;
        }

        $examIds = OnlineExam::query()
            ->whereIn('type', [OnlineExam::TYPE_EXAM, OnlineExam::TYPE_QUIZ])
            // Ad-hoc sets are practice, and a student's own scratch paper can
            // never be the thing we are protecting.
            ->catalogue()
            ->where(fn (Builder $q) => $this->whereTargetsStudent($q, $classId, $sectionId))
            ->where(fn (Builder $q) => $this->whereNotFinished($q, $classId, $sectionId))
            ->pluck('id');

        if ($examIds->isEmpty()) {
            return new Collection();
        }

        // Straight at the pivot: the exams are already school-scoped by the
        // query above, and this avoids a whereHas round-trip for what is a
        // plain id lookup.
        return DB::table('online_exam_questions')
            ->whereIn('online_exam_id', $examIds)
            ->distinct()
            ->pluck('question_bank_id')
            ->map(fn ($id) => (int) $id);
    }

    /**
     * Is this one question withheld from the student right now? The teacher-
     * facing explanation of the rule, and cheap enough for a single row.
     */
    public function isWithheld(QuestionBank $question, Student $student): bool
    {
        if ($question->practice_excluded) {
            return true;
        }

        return $this->committedQuestionIds($student)->contains($question->id);
    }

    // ── internals ─────────────────────────────────────────────────────────────

    /**
     * Papers aimed at this student — through a schedule target, or through the
     * exam's own class/section columns when it predates schedules entirely.
     *
     * Mirrors AttemptService::resolveSchedule: a paper with schedule rows is
     * governed by them, and only a paper without any falls back to its columns.
     */
    private function whereTargetsStudent(Builder $query, int $classId, int $sectionId): Builder
    {
        return $query->where(function (Builder $q) use ($classId, $sectionId) {
            $q->whereHas(
                'schedules',
                fn (Builder $s) => $s->active()->forStudent($classId, $sectionId)
            )->orWhere(function (Builder $legacy) use ($classId, $sectionId) {
                $legacy->doesntHave('schedules')
                    ->where('school_class_id', $classId)
                    ->where('section_id', $sectionId);
            });
        });
    }

    /**
     * Papers the student has not finished sitting.
     *
     * A draft counts even though it has no window and may have no schedule yet:
     * a draft is precisely tomorrow's paper, and it is the case a teacher would
     * never think to protect.
     */
    private function whereNotFinished(Builder $query, int $classId, int $sectionId): Builder
    {
        $now = Carbon::now();

        return $query->where(function (Builder $q) use ($classId, $sectionId, $now) {
            $q->where('publish_state', 'draft')
                ->orWhereHas(
                    'schedules',
                    fn (Builder $s) => $s->active()
                        ->forStudent($classId, $sectionId)
                        ->where('ends_at', '>=', $now)
                )
                ->orWhere(function (Builder $legacy) use ($now) {
                    $legacy->doesntHave('schedules')
                        ->where(function (Builder $w) use ($now) {
                            // No end at all is an open-ended paper, not a closed one.
                            $w->whereNull('end_time')->orWhere('end_time', '>=', $now);
                        });
                });
        });
    }
}
