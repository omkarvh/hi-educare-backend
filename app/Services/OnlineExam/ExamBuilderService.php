<?php

declare(strict_types=1);

namespace App\Services\OnlineExam;

use App\Models\AcademicSession;
use App\Models\OnlineExam;
use App\Models\OnlineExamSchedule;
use App\Models\OnlineExamSection;
use App\Models\QuestionBank;
use App\Models\QuestionTopic;
use App\Models\Student;
use App\Notifications\OnlineExamPublishedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * The write half of the exam builder, shared by the web panel and the staff app.
 *
 * Extracted when the staff app gained authoring. The alternative was a second
 * copy of every rule in a second controller — and the audit that started this
 * whole upgrade listed "eligibility logic is copy-pasted 3×, grading 2×" as the
 * reason the module was in trouble. A paper built on a phone and a paper built
 * in a browser must be the same paper.
 *
 * Validation stays in the controllers (the two surfaces take different request
 * shapes); everything that DECIDES anything lives here.
 */
class ExamBuilderService
{
    public function __construct(
        private readonly ExamGradingService $grading,
        private readonly ExamAssemblyService $assembly,
    ) {
    }

    /**
     * Recompute and store the paper's total.
     *
     * Must run after anything that changes what a question is worth — settings
     * (auto marks derive from difficulty weight), section marks, and any
     * attach/detach. Skipping it leaves the stored total lying to every list.
     */
    public function refreshTotalMarks(OnlineExam $exam): void
    {
        $rows = $this->grading->paperRows($exam->fresh());

        $exam->update(['total_marks' => $this->assembly->totalMarks($exam, $rows)]);
    }

    /**
     * Normalise a section's difficulty blueprint.
     *
     * An empty blueprint must be null, never [] — `isRandomised()` tests for
     * emptiness and an empty array reads as "randomise across no bands", which
     * silently produces a paper with no questions.
     *
     * @param  array<string, mixed> $blueprint
     * @return array<string, int>|null
     */
    public function normaliseBlueprint(array $blueprint): ?array
    {
        $clean = array_filter(
            array_map('intval', $blueprint),
            fn ($n) => $n > 0
        );

        return $clean === [] ? null : $clean;
    }

    /**
     * Delete a section, moving its questions to the first survivor.
     *
     * The author removed a grouping, not the content — deleting the questions
     * with it is never what they meant. Returns the section they landed in, or
     * null when the delete was refused because it was the last one.
     */
    public function deleteSection(OnlineExam $exam, OnlineExamSection $section): ?OnlineExamSection
    {
        if ($exam->sections()->count() <= 1) {
            return null;
        }

        $fallback = $exam->sections()->where('id', '!=', $section->id)->orderBy('position')->first();

        DB::transaction(function () use ($section, $fallback) {
            $section->examQuestions()->update(['online_exam_section_id' => $fallback->id]);
            $section->delete();
        });

        return $fallback;
    }

    /**
     * Put questions on a paper.
     *
     * `firstOrCreate` because the (exam, question) pair is uniquely indexed —
     * re-adding one already on the paper is a no-op, not a 500.
     *
     * @param  array<int, int> $questionIds
     * @return int             how many were actually new
     */
    public function attachQuestions(OnlineExam $exam, OnlineExamSection $section, array $questionIds): int
    {
        $added = 0;

        DB::transaction(function () use ($exam, $section, $questionIds, &$added) {
            $position = (int) $exam->examQuestions()->max('position');

            foreach ($questionIds as $questionId) {
                $row = $exam->examQuestions()->firstOrCreate(
                    ['question_bank_id' => $questionId],
                    [
                        'school_id'              => $exam->school_id,
                        'online_exam_section_id' => $section->id,
                        'position'               => ++$position,
                    ]
                );

                if ($row->wasRecentlyCreated) {
                    QuestionBank::whereKey($questionId)->increment('usage_count');
                    $added++;
                }
            }
        });

        $this->refreshTotalMarks($exam);

        return $added;
    }

    /**
     * The bank questions a builder picker/auto-fill may draw from.
     *
     * One definition, shared by the manual picker (questionPool) and auto-fill,
     * so the two can never drift on what "assignable" or "already on the paper"
     * means. Always excludes rows already attached to THIS exam.
     *
     * @param  array<string, mixed> $filters class/subject/type/difficulty/topic
     * @return \Illuminate\Support\Collection<int, QuestionBank>
     */
    public function candidatePool(OnlineExam $exam, array $filters, ?int $limit = null): \Illuminate\Support\Collection
    {
        $already = $exam->examQuestions()->pluck('question_bank_id');

        $query = QuestionBank::assignable()
            ->whereNotIn('id', $already)
            ->when(!empty($filters['school_class_id']), fn ($q) => $q->where('school_class_id', $filters['school_class_id']))
            ->when(!empty($filters['subject_id']), fn ($q) => $q->where('subject_id', $filters['subject_id']))
            ->when(!empty($filters['question_type']), fn ($q) => $q->where('question_type', $filters['question_type']))
            ->when(!empty($filters['difficulty']), fn ($q) => $q->where('difficulty', $filters['difficulty']))
            // Sub-tree, not a literal id — a blueprint row that says "Algebra"
            // means the chapter and everything filed beneath it. Matching the
            // chapter id alone returns nothing and the builder reports a
            // shortfall against a bank that is actually full.
            ->when(!empty($filters['question_topic_id']), fn ($q) => $q->whereIn(
                'question_topic_id',
                QuestionTopic::expandIds([(int) $filters['question_topic_id']])
            ));

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query->get();
    }

    /**
     * Auto-fill a section from the bank, honouring its blueprint if it has one.
     *
     * APPEND semantics — never wipes what a teacher already picked by hand. The
     * counterpart is clearSection(). When the section carries a difficulty
     * blueprint the per-band counts govern (and any incoming `difficulty` filter
     * is ignored, since the two would contradict); otherwise a flat `$count` is
     * taken off the filtered pool.
     *
     * @param  array<string, mixed> $filters
     * @return array{added:int, picked:int, requested:int, short:int}
     */
    public function autoFill(OnlineExam $exam, OnlineExamSection $section, array $filters, ?int $count): array
    {
        $blueprint = $section->difficulty_blueprint;

        if (!empty($blueprint)) {
            // The blueprint decides the band split — a stray difficulty filter
            // would fight it and silently starve every other band.
            unset($filters['difficulty']);
        }

        $candidates = $this->candidatePool($exam, $filters);

        $ids = $this->assembly->autoPickBankIds($candidates, $blueprint, $count, $exam->school_id);

        $requested = !empty($blueprint)
            ? (int) array_sum(array_map('intval', $blueprint))
            : max(0, (int) $count);

        $added = $ids === [] ? 0 : $this->attachQuestions($exam, $section, $ids);

        return [
            'added'     => $added,
            'picked'    => count($ids),
            'requested' => $requested,
            'short'     => max(0, $requested - count($ids)),
        ];
    }

    /**
     * Remove every question from a section (but keep the section).
     *
     * Mirrors detachQuestion's bookkeeping: each removed question's usage_count
     * is decremented, then the total is refreshed. The section itself survives —
     * this is "empty it", not deleteSection().
     */
    public function clearSection(OnlineExam $exam, OnlineExamSection $section): int
    {
        $removed = 0;

        DB::transaction(function () use ($section, &$removed) {
            $rows = $section->examQuestions()->get();

            foreach ($rows as $row) {
                QuestionBank::whereKey($row->question_bank_id)
                    ->where('usage_count', '>', 0)
                    ->decrement('usage_count');
            }

            $removed = $section->examQuestions()->delete();
        });

        $this->refreshTotalMarks($exam);

        return $removed;
    }

    /**
     * Replace a schedule's targets.
     *
     * Targets arrive as "classId" or "classId:sectionId" — a bare class id
     * means the WHOLE class, which stays correct when a new section is added to
     * that class later. Duplicates are collapsed.
     *
     * @param array<int, string> $targets
     */
    public function syncTargets(OnlineExamSchedule $schedule, array $targets): void
    {
        $seen = [];

        foreach ($targets as $target) {
            [$classId, $sectionId] = array_pad(explode(':', (string) $target), 2, null);

            $classId = (int) $classId;
            $sectionId = $sectionId !== null && $sectionId !== '' ? (int) $sectionId : null;

            if ($classId <= 0) {
                continue;
            }

            $key = $classId . ':' . ($sectionId ?? '*');

            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;

            $schedule->targets()->create([
                'school_id'       => $schedule->school_id,
                'school_class_id' => $classId,
                'section_id'      => $sectionId,
            ]);
        }
    }

    /**
     * Why this paper cannot be published yet, or null when it can.
     *
     * Both surfaces must refuse the same paper — a phone publishing something
     * the web would reject is how a class ends up sitting an empty exam.
     */
    public function publishBlocker(OnlineExam $exam): ?string
    {
        if ($exam->examQuestions()->count() === 0) {
            return 'Add at least one question before publishing.';
        }

        if ($exam->schedules()->active()->count() === 0) {
            return 'Add at least one active schedule before publishing.';
        }

        return null;
    }

    /**
     * A schedule students have already sat must not vanish under them.
     */
    public function canDeleteSchedule(OnlineExamSchedule $schedule): bool
    {
        return !$schedule->attempts()->exists();
    }

    /**
     * Move a paper between draft and published, notifying on the transition.
     *
     * Papers are created as drafts. Before P2, creating an exam notified every
     * parent in the class immediately, so there was no way to prepare a paper
     * quietly — you built it in public and hoped nobody looked. The notification
     * fires here instead, ONCE, on the transition into published. Both surfaces
     * must go through this or a paper published from a phone would notify nobody.
     *
     * Assumes publishBlocker() has already been consulted.
     */
    public function setPublishState(OnlineExam $exam, string $target): void
    {
        $wasPublished = $exam->isPublished();

        $exam->update(['publish_state' => $target]);
        $this->refreshTotalMarks($exam);

        if ($target === 'published' && !$wasPublished) {
            $this->notifyPublished($exam);
        }
    }

    private function notifyPublished(OnlineExam $exam): void
    {
        try {
            $session = AcademicSession::where('school_id', $exam->school_id)
                ->where('is_current', true)
                ->first();

            if (!$session) {
                return;
            }

            // Everyone any ACTIVE schedule targets, not just the exam's own
            // class/section — that is the whole point of schedules.
            $targets = $exam->schedules()->active()->with('targets')->get()
                ->flatMap(fn ($s) => $s->targets)
                ->unique(fn ($t) => $t->school_class_id . ':' . $t->section_id);

            foreach ($targets as $target) {
                $students = Student::where('status', 'active')
                    ->whereHas('sessions', function ($q) use ($target, $session) {
                        $q->where('school_class_id', $target->school_class_id)
                            ->where('academic_session_id', $session->id)
                            ->when($target->section_id, fn ($inner) => $inner->where('section_id', $target->section_id));
                    })
                    ->with(['parent.user', 'user'])
                    ->get();

                foreach ($students as $student) {
                    $notifiable = $student->parent?->user ?? $student->user;
                    $notifiable?->notify(new OnlineExamPublishedNotification($exam, $student));
                }
            }
        } catch (\Throwable $e) {
            // A notification failure must never block a publish.
            Log::error('[OnlineExam] publish notification failed: ' . $e->getMessage());
        }
    }
}
