<?php

declare(strict_types=1);

namespace App\Apps\Tools\QuestionPaperGenerator\Services;

use App\Apps\Tools\QuestionPaperGenerator\Models\QpOption;
use App\Apps\Tools\QuestionPaperGenerator\Models\QpQuestion;
use App\Models\QuestionBank;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * One-way copy from the Online Exam bank (question_banks) into the QPG bank
 * (apps_qp_questions).
 *
 * This is the deliberate stop-gap chosen for P3 of the convergence plan: the two
 * banks stay separate, but a teacher who already authored questions for online
 * exams can pull them into the printed-paper bank instead of retyping. It COPIES
 * a snapshot — later edits on either side do not sync. The truly-shared model was
 * weighed and deferred; see docs/question-bank-convergence-plan.md §6.
 *
 * Both banks reference the same Subject / SchoolClass tables, so class/subject map
 * across directly. Question HTML is preserved verbatim (Summernote markup, inline
 * images and all) into question_text_en; option text is flattened to plain text.
 */
class OnlineBankImportService
{
    /**
     * Online question_type → QPG enum. Types with no printable equivalent
     * (comprehension containers) are absent and get skipped.
     */
    private const TYPE_MAP = [
        'mcq_single'      => 'mcq',
        'mcq_multi'       => 'mcq',
        'true_false'      => 'true_false',
        'fill_blanks'     => 'fill_blank',
        'short_answer'    => 'short',
        'paragraph'       => 'long',
        'match_following' => 'match_column',
        'ordering'        => 'short',
    ];

    /**
     * Copy the given online-bank questions into the QPG bank.
     *
     * @param  array<int, int> $questionBankIds
     * @return array{imported:int, skipped:int}
     */
    public function import(array $questionBankIds): array
    {
        // BelongsToSchool scopes this to the current school, so ids from another
        // tenant silently fall out — no cross-school copy is possible.
        $source = QuestionBank::whereIn('id', $questionBankIds)
            ->where('question_type', '!=', 'comprehension')
            ->with('topic.parent')
            ->get();

        $imported = 0;
        $updated  = 0;
        $skipped  = 0;

        $schoolId = Auth::user()->school_id;

        DB::transaction(function () use ($source, $schoolId, &$imported, &$updated, &$skipped) {
            foreach ($source as $q) {
                $qpType = self::TYPE_MAP[$q->question_type] ?? null;

                // Unsupported type, or missing the class/subject the QPG bank
                // requires as NOT-NULL — cannot be placed, so it is skipped.
                if ($qpType === null || empty($q->school_class_id) || empty($q->subject_id)) {
                    $skipped++;
                    continue;
                }

                // De-dup: keyed on the source question, so re-importing the same
                // online question REFRESHES its QPG copy instead of duplicating.
                $row = QpQuestion::firstOrNew([
                    'school_id'               => $schoolId,
                    'source_question_bank_id' => $q->id,
                ]);
                $wasExisting = $row->exists;

                $row->fill([
                    'subject_id'       => $q->subject_id,
                    'class_id'         => $q->school_class_id,
                    'chapter'          => $this->chapterOf($q),
                    'question_type'    => $qpType,
                    'question_text_en' => $this->buildQuestionHtml($q),
                    'answer_key_text'  => $this->buildAnswerKey($q),
                    'marks'            => (float) ($q->marks ?? 1),
                    'difficulty'       => in_array($q->difficulty, ['easy', 'medium', 'hard'], true) ? $q->difficulty : 'medium',
                    'is_active'        => true,
                    'created_by'       => $row->created_by ?? Auth::id(),
                ])->save();

                // Rebuild options (content may have changed on the source).
                $row->options()->delete();
                $this->copyOptions($row, $q);

                $wasExisting ? $updated++ : $imported++;
            }
        });

        return ['imported' => $imported, 'updated' => $updated, 'skipped' => $skipped];
    }

    /**
     * A printable answer for the QPG answer key, built from the online
     * answer_key + content. Structured types (fill / match / ordering) can't
     * store their answer in apps_qp_options, so it lives in answer_key_text.
     * MCQ/True-False return null (their answer comes from the copied options).
     */
    private function buildAnswerKey(QuestionBank $q): ?string
    {
        $content = (array) $q->content;
        $key     = (array) $q->answer_key;

        if ($q->question_type === 'fill_blanks') {
            $blanks = (array) ($key['blanks'] ?? []);
            $parts = [];
            foreach ($blanks as $n => $accepted) {
                $parts[] = $n . '. ' . implode(' / ', array_map('strval', (array) $accepted));
            }
            return $parts === [] ? null : implode('   ', $parts);
        }

        if ($q->question_type === 'match_following') {
            $left  = collect((array) ($content['left'] ?? []))->keyBy('id');
            $right = collect((array) ($content['right'] ?? []))->keyBy('id');
            $pairs = (array) ($key['pairs'] ?? []);
            $parts = [];
            foreach ($pairs as $lId => $rId) {
                $parts[] = strip_tags((string) ($left[$lId]['html'] ?? $lId)) . ' → ' . strip_tags((string) ($right[$rId]['html'] ?? $rId));
            }
            return $parts === [] ? null : implode(', ', $parts);
        }

        if ($q->question_type === 'ordering') {
            $items = collect((array) ($content['items'] ?? []))->keyBy('id');
            $order = (array) ($key['order'] ?? []);
            $parts = array_map(fn ($id) => strip_tags((string) ($items[$id]['html'] ?? $id)), $order);
            return $parts === [] ? null : implode(', ', $parts);
        }

        // Descriptive: fall back to the model solution, if the author wrote one.
        $solution = trim(strip_tags((string) ($q->solution_html ?? '')));

        return $solution !== '' ? $solution : null;
    }

    /**
     * Build printable question text for the QPG bank.
     *
     * MCQ/TF/short/long keep their stem (HTML preserved). The three structured
     * types would otherwise import as a bare instruction ("Fill in the blanks.")
     * with the actual blanks/pairs/items stranded in the online `content` JSON —
     * which is exactly why they printed empty. Here we fold that structure into
     * the printable text so the paper is self-contained.
     */
    private function buildQuestionHtml(QuestionBank $q): string
    {
        $base = (string) $q->question;
        $content = (array) $q->content;

        if ($q->question_type === 'fill_blanks') {
            $tpl = (string) ($content['template'] ?? '');
            if ($tpl !== '') {
                // {{1}}, {{2}} → an underlined blank to write in.
                $tpl = preg_replace('/\{\{\s*\d+\s*\}\}/', '<u>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</u>', e($tpl));
                return '<div>' . e($base) . '</div><div style="margin-top:3px;">' . $tpl . '</div>';
            }
        }

        if ($q->question_type === 'match_following') {
            $left  = array_values((array) ($content['left'] ?? []));
            $right = array_values((array) ($content['right'] ?? []));
            if ($left !== [] && $right !== []) {
                shuffle($right); // scramble Column B on the printed paper
                $letters = range('a', 'z');
                $max = max(count($left), count($right));
                $rows = '';
                for ($i = 0; $i < $max; $i++) {
                    $l = strip_tags((string) ($left[$i]['html'] ?? ''));
                    $r = strip_tags((string) ($right[$i]['html'] ?? ''));
                    $rows .= '<tr>'
                        . '<td style="padding:2px 8px;">' . ($i + 1) . '. ' . e($l) . '</td>'
                        . '<td style="padding:2px 8px;">(&nbsp;&nbsp;&nbsp;)</td>'
                        . '<td style="padding:2px 8px;">' . ($letters[$i] ?? '-') . ') ' . e($r) . '</td>'
                        . '</tr>';
                }
                return '<div>' . e($base) . '</div>'
                    . '<table style="margin-top:4px; border-collapse:collapse;">'
                    . '<tr><td style="font-weight:bold; padding:2px 8px;">Column A</td><td></td><td style="font-weight:bold; padding:2px 8px;">Column B</td></tr>'
                    . $rows . '</table>';
            }
        }

        if ($q->question_type === 'ordering') {
            $items = array_values((array) ($content['items'] ?? []));
            if ($items !== []) {
                shuffle($items);
                $list = implode(', &nbsp;', array_map(fn ($it) => e(strip_tags((string) ($it['html'] ?? ''))), $items));
                return '<div>' . e($base) . '</div><div style="margin-top:3px;">Arrange in the correct order: ' . $list . '</div>';
            }
        }

        return $base;
    }

    /**
     * The QPG bank's flat `chapter` string, derived from the online topic tree:
     * a sub-topic's parent chapter, or the topic itself when it is a chapter.
     */
    private function chapterOf(QuestionBank $q): ?string
    {
        if (!$q->topic) {
            return null;
        }

        return $q->topic->parent?->name ?? $q->topic->name;
    }

    /**
     * Rebuild QPG options from the online type payload for the option-bearing
     * types. The online choice ids ('A','B',…) carry straight over as QPG option
     * keys, so a correct-answer mapping survives the copy.
     */
    private function copyOptions(QpQuestion $new, QuestionBank $q): void
    {
        $content   = (array) $q->content;
        $answerKey = (array) $q->answer_key;

        if (in_array($q->question_type, ['mcq_single', 'mcq_multi'], true)) {
            $choices = is_array($content['choices'] ?? null) ? $content['choices'] : [];

            $correct = $q->question_type === 'mcq_single'
                ? [(string) ($answerKey['choice'] ?? '')]
                : array_map('strval', (array) ($answerKey['choices'] ?? []));

            foreach (array_values($choices) as $i => $choice) {
                $id = (string) ($choice['id'] ?? chr(65 + $i));

                QpOption::create([
                    'question_id'    => $new->id,
                    'option_key'     => $id,
                    'option_text_en' => trim(strip_tags((string) ($choice['html'] ?? ''))),
                    'is_correct'     => in_array($id, $correct, true),
                    'sort_order'     => $i,
                ]);
            }

            return;
        }

        if ($q->question_type === 'true_false') {
            $value = $answerKey['value'] ?? null; // bool from TrueFalseType

            foreach ([['A', 'True', true], ['B', 'False', false]] as $i => [$key, $label, $boolVal]) {
                QpOption::create([
                    'question_id'    => $new->id,
                    'option_key'     => $key,
                    'option_text_en' => $label,
                    'is_correct'     => $value === $boolVal,
                    'sort_order'     => $i,
                ]);
            }
        }
    }
}
