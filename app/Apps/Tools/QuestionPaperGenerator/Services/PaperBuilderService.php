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
