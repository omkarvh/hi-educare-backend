<?php

declare(strict_types=1);

namespace App\Apps\Tools\QuestionPaperGenerator\Services;

use App\Apps\Tools\QuestionPaperGenerator\Models\QpPaper;
use App\Apps\Tools\QuestionPaperGenerator\Models\QpPaperSection;
use App\Apps\Tools\QuestionPaperGenerator\Models\QpPaperQuestion;
use App\Apps\Tools\QuestionPaperGenerator\Models\QpQuestion;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PaperBuilderService
{
    public function createPaper(array $data): QpPaper
    {
        return QpPaper::create([
            'school_id'        => Auth::user()->school_id,
            'title'            => $data['title'],
            'subject_id'       => $data['subject_id'],
            'class_id'         => $data['class_id'],
            'exam_type'        => $data['exam_type'] ?? null,
            'total_marks'      => (int) $data['total_marks'],
            'duration_minutes' => isset($data['duration_minutes']) ? (int) $data['duration_minutes'] : null,
            'language_mode'    => $data['language_mode'] ?? 'en',
            'template_id'      => $data['template_id'] ?? null,
            'instructions_en'  => $data['instructions_en'] ?? null,
            'generated_by'     => Auth::id(),
        ]);
    }

    public function updatePaper(QpPaper $paper, array $data): QpPaper
    {
        $paper->update([
            'title'            => $data['title'],
            'subject_id'       => $data['subject_id'],
            'class_id'         => $data['class_id'],
            'exam_type'        => $data['exam_type'] ?? null,
            'total_marks'      => (int) $data['total_marks'],
            'duration_minutes' => isset($data['duration_minutes']) ? (int) $data['duration_minutes'] : null,
            'language_mode'    => $data['language_mode'] ?? $paper->language_mode ?? 'en',
            'template_id'      => $data['template_id'] ?? null,
            'instructions_en'  => $data['instructions_en'] ?? null,
        ]);

        return $paper;
    }

    public function saveSections(QpPaper $paper, array $sectionsData): void
    {
        DB::transaction(function () use ($paper, $sectionsData) {
            $paper->sections()->delete();
            foreach ($sectionsData as $i => $s) {
                QpPaperSection::create([
                    'paper_id'           => $paper->id,
                    'section_label'      => $s['section_label'] ?? chr(65 + $i),
                    'section_title_en'   => $s['section_title_en'] ?? null,
                    'question_type'      => $s['question_type'] ?? null,
                    'marks_per_question' => (float) ($s['marks_per_question'] ?? 0),
                    'question_count'     => (int) ($s['question_count'] ?? 0),
                    'instructions_en'    => $s['instructions_en'] ?? null,
                    'sort_order'         => $i,
                ]);
            }
        });
    }

    public function assignQuestions(QpPaper $paper, array $assignments): void
    {
        DB::transaction(function () use ($paper, $assignments) {
            $paper->paperQuestions()->delete();
            $num = 1;
            foreach ($assignments as $a) {
                foreach ($a['question_ids'] as $qId) {
                    if (!QpQuestion::find($qId)) continue;
                    QpPaperQuestion::create([
                        'paper_id'        => $paper->id,
                        'section_id'      => (int) $a['section_id'],
                        'question_id'     => $qId,
                        'question_number' => $num++,
                    ]);
                }
            }
        });
    }

    /**
     * Auto-pick questions for every section by its own type + count.
     *
     * The printed-paper twin of the online builder's auto-fill: instead of
     * ticking boxes, each section pulls `question_count` random questions of its
     * `question_type` from the QPG bank, optionally narrowed by a paper-wide
     * difficulty and/or chapter. Delegates the actual write to assignQuestions(),
     * so it inherits the same delete-then-recreate (replace) semantics the manual
     * submit already uses — an explicit "Auto-pick" is expected to replace.
     *
     * @return array<int, array{section: string, requested: int, picked: int}> per-section report
     */
    public function autoAssign(QpPaper $paper, ?string $difficulty = null, ?string $chapter = null): array
    {
        $paper->load('sections');

        $assignments = [];
        $summary = [];

        foreach ($paper->sections as $section) {
            $ids = QpQuestion::active()
                ->where('class_id', $paper->class_id)
                ->where('subject_id', $paper->subject_id)
                ->when($section->question_type, fn ($q) => $q->where('question_type', $section->question_type))
                ->when($difficulty, fn ($q) => $q->where('difficulty', $difficulty))
                ->when($chapter, fn ($q) => $q->where('chapter', $chapter))
                ->inRandomOrder()
                ->limit((int) $section->question_count)
                ->pluck('id')
                ->all();

            $assignments[] = ['section_id' => $section->id, 'question_ids' => $ids];

            $summary[] = [
                'section'   => $section->section_label,
                'requested' => (int) $section->question_count,
                'picked'    => count($ids),
            ];
        }

        $this->assignQuestions($paper, $assignments);

        return $summary;
    }

    /**
     * Rich per-section auto-fill: take N easy / M medium / K hard from the bank
     * and APPEND them to one section — the printed-paper twin of the online exam
     * builder's per-band blueprint pick.
     *
     * Distinct from autoAssign() (which does a quick type+count fill across ALL
     * sections and replaces): this targets one section, respects a difficulty
     * blueprint, never wipes what's already there, skips questions already on the
     * paper, and reports what each band came up short.
     *
     * @param  array{easy?:int,medium?:int,hard?:int} $bandCounts
     * @return array<string, array{requested:int, picked:int, short:int}> per-band report
     */
    public function autoFillSection(QpPaper $paper, QpPaperSection $section, array $bandCounts, ?string $chapter = null): array
    {
        $already = $paper->paperQuestions()->pluck('question_id')->all();
        $picked = [];
        $summary = [];

        foreach (['easy', 'medium', 'hard'] as $band) {
            $n = (int) ($bandCounts[$band] ?? 0);

            if ($n <= 0) {
                continue;
            }

            $ids = QpQuestion::active()
                ->where('class_id', $paper->class_id)
                ->where('subject_id', $paper->subject_id)
                ->when($section->question_type, fn ($q) => $q->where('question_type', $section->question_type))
                ->where('difficulty', $band)
                ->when($chapter, fn ($q) => $q->where('chapter', $chapter))
                ->whereNotIn('id', array_merge($already, $picked))
                ->inRandomOrder()
                ->limit($n)
                ->pluck('id')
                ->all();

            $picked = array_merge($picked, $ids);
            $summary[$band] = ['requested' => $n, 'picked' => count($ids), 'short' => max(0, $n - count($ids))];
        }

        if ($picked !== []) {
            DB::transaction(function () use ($paper, $section, $picked) {
                $num = (int) $paper->paperQuestions()->max('question_number');
                foreach ($picked as $qId) {
                    QpPaperQuestion::create([
                        'paper_id'        => $paper->id,
                        'section_id'      => $section->id,
                        'question_id'     => $qId,
                        'question_number' => ++$num,
                    ]);
                }
            });
        }

        return $summary;
    }

    /** Empty one section's questions without touching the rest of the paper. */
    public function clearPaperSection(QpPaper $paper, QpPaperSection $section): int
    {
        return $paper->paperQuestions()->where('section_id', $section->id)->delete();
    }

    public function validateMarks(QpPaper $paper): array
    {
        $paper->load('sections');
        $sTotal = $paper->calculateSectionMarks();
        $pTotal = $paper->total_marks;
        $valid = abs($sTotal - $pTotal) < 0.01;
        return [
            'valid' => $valid, 'section_total' => $sTotal, 'paper_total' => $pTotal,
            'message' => $valid ? 'Marks are valid.' : "Section total ({$sTotal}) ≠ paper total ({$pTotal}).",
        ];
    }

    public function getPaperForPreview(QpPaper $paper): QpPaper
    {
        return $paper->load(['subject', 'schoolClass', 'template', 'sections.paperQuestions.question.options']);
    }
}
