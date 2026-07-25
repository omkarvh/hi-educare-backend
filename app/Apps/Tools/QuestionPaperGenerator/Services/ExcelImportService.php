<?php

declare(strict_types=1);

namespace App\Apps\Tools\QuestionPaperGenerator\Services;

use App\Apps\Tools\QuestionPaperGenerator\Models\QpQuestion;
use App\Apps\Tools\QuestionPaperGenerator\Models\QpOption;
use App\Apps\Tools\QuestionPaperGenerator\Models\QpImport;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExcelImportService
{
    /** @var array<string> Valid question types for import */
    private const VALID_TYPES = [
        'MCQ', 'True_False', 'Fill_Blank', 'Match_Column',
        'Very_Short', 'Short', 'Long', 'Case_Study', 'Diagram', 'OR',
    ];

    /** @var array<string, string> Map import type names to DB enum values */
    private const TYPE_MAP = [
        'MCQ'          => 'mcq',
        'True_False'   => 'true_false',
        'Fill_Blank'   => 'fill_blank',
        'Match_Column' => 'match_column',
        'Very_Short'   => 'very_short',
        'Short'        => 'short',
        'Long'         => 'long',
        'Case_Study'   => 'case_study',
        'Diagram'      => 'diagram',
        'OR'           => 'or',
    ];

    /**
     * Import questions from an uploaded Excel file.
     *
     * @return array{imported: int, failed: int, errors: array<int, array<string, string>>, import_id: int}
     */
    public function importFromExcel(UploadedFile $file, int $classId, int $subjectId): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, true);

        // Remove header row
        $header = array_shift($rows);
        $headerMap = $this->mapHeaders($header);

        $errors = [];
        $importedCount = 0;
        $totalRows = count($rows);

        DB::beginTransaction();

        try {
            foreach ($rows as $rowIndex => $row) {
                $rowNum = $rowIndex + 2; // +2 because 1-indexed + header row
                $rowErrors = $this->validateRow($row, $headerMap, $rowNum);

                if (!empty($rowErrors)) {
                    $errors = array_merge($errors, $rowErrors);
                    continue;
                }

                $this->createQuestionFromRow($row, $headerMap, $classId, $subjectId);
                $importedCount++;
            }

            // Record import history
            $import = QpImport::create([
                'school_id'      => Auth::user()->school_id,
                'filename'       => $file->getClientOriginalName(),
                'total_rows'     => $totalRows,
                'imported_count' => $importedCount,
                'failed_count'   => count(array_unique(array_column($errors, 'row'))),
                'error_log'      => !empty($errors) ? $errors : null,
                'imported_by'    => Auth::id(),
            ]);

            DB::commit();

            return [
                'imported'  => $importedCount,
                'failed'    => $totalRows - $importedCount,
                'errors'    => $errors,
                'import_id' => $import->id,
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Generate and return a downloadable Excel import template.
     */
    public function generateTemplate(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('QUESTIONS');

        $headers = [
            'A' => 'Q_ID',
            'B' => 'Section',
            'C' => 'Type',
            'D' => 'Marks',
            'E' => 'Lang',
            'F' => 'Question_EN',
            'G' => 'Question_HI',
            'H' => 'Opt_A',
            'I' => 'Opt_B',
            'J' => 'Opt_C',
            'K' => 'Opt_D',
            'L' => 'Correct',
            'M' => 'Difficulty',
            'N' => 'Chapter',
            'O' => 'Bloom_Level',
        ];

        foreach ($headers as $col => $label) {
            $sheet->setCellValue("{$col}1", $label);
            $sheet->getStyle("{$col}1")->getFont()->setBold(true);
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Sample rows
        $sheet->fromArray([
            [1, 'A', 'MCQ', 1, 'EN', 'What is 2+2?', '', '2', '3', '4', '5', 'C', 'Easy', 'Ch1', 'Remember'],
            [2, 'B', 'Short', 3, 'EN', 'Explain photosynthesis in brief.', '', '', '', '', '', '', 'Medium', 'Ch2', 'Understand'],
            [3, 'C', 'Long', 5, 'EN', 'Describe the water cycle in detail.', '', '', '', '', '', '', 'Hard', 'Ch3', 'Analyze'],
        ], null, 'A2');

        return $spreadsheet;
    }

    /**
     * Export the question bank to an Excel spreadsheet.
     *
     * @param int $classId
     * @param int $subjectId
     */
    public function exportQuestionBank(int $classId, int $subjectId): Spreadsheet
    {
        $questions = QpQuestion::with('options')
            ->where('class_id', $classId)
            ->where('subject_id', $subjectId)
            ->active()
            ->orderBy('chapter')
            ->orderBy('question_type')
            ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('QUESTIONS');

        $headers = ['Q_ID', 'Type', 'Marks', 'Lang', 'Question_EN', 'Question_HI',
            'Opt_A', 'Opt_B', 'Opt_C', 'Opt_D', 'Correct', 'Difficulty', 'Chapter', 'Bloom_Level'];

        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:N1')->getFont()->setBold(true);

        $rowNum = 2;
        foreach ($questions as $q) {
            $opts = $q->options->keyBy('option_key');
            $correct = $q->options->where('is_correct', true)->pluck('option_key')->implode(',');
            $lang = !empty($q->question_text_hi) ? 'Both' : 'EN';

            $sheet->fromArray([
                $q->id,
                strtoupper(str_replace('_', ' ', $q->question_type)),
                $q->marks,
                $lang,
                $q->question_text_en,
                $q->question_text_hi ?? '',
                $opts->get('A')?->option_text_en ?? '',
                $opts->get('B')?->option_text_en ?? '',
                $opts->get('C')?->option_text_en ?? '',
                $opts->get('D')?->option_text_en ?? '',
                $correct,
                ucfirst($q->difficulty),
                $q->chapter ?? '',
                $q->bloom_level ? ucfirst($q->bloom_level) : '',
            ], null, "A{$rowNum}");

            $rowNum++;
        }

        foreach (range('A', 'N') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return $spreadsheet;
    }

    /* ── Private helpers ─────────────────────────────────────── */

    /**
     * Map header labels to column letters.
     *
     * @return array<string, string> label => column letter
     */
    private function mapHeaders(?array $header): array
    {
        if ($header === null) {
            return [];
        }

        $map = [];
        foreach ($header as $col => $label) {
            if ($label !== null) {
                $map[strtoupper(trim((string) $label))] = $col;
            }
        }
        return $map;
    }

    /**
     * Validate a single import row.
     *
     * @return array<int, array{row: int, field: string, error: string}>
     */
    private function validateRow(array $row, array $headerMap, int $rowNum): array
    {
        $errors = [];

        $get = fn(string $key) => isset($headerMap[$key]) ? trim((string) ($row[$headerMap[$key]] ?? '')) : '';

        // Q_ID required
        if ($get('Q_ID') === '') {
            $errors[] = ['row' => $rowNum, 'field' => 'Q_ID', 'error' => 'Q_ID is required.'];
        }

        // Type validation
        $type = $get('TYPE');
        if (!in_array($type, self::VALID_TYPES, true)) {
            $errors[] = ['row' => $rowNum, 'field' => 'Type', 'error' => "Invalid type '{$type}'. Valid: " . implode(', ', self::VALID_TYPES)];
        }

        // Marks must be positive
        $marks = $get('MARKS');
        if ($marks === '' || (float) $marks <= 0) {
            $errors[] = ['row' => $rowNum, 'field' => 'Marks', 'error' => 'Marks must be a positive number.'];
        }

        // Question text required
        if ($get('QUESTION_EN') === '' && $get('QUESTION_HI') === '') {
            $errors[] = ['row' => $rowNum, 'field' => 'Question_EN', 'error' => 'At least one language question text is required.'];
        }

        // MCQ validation: options and correct answer
        if ($type === 'MCQ') {
            foreach (['OPT_A', 'OPT_B', 'OPT_C', 'OPT_D'] as $optKey) {
                if ($get($optKey) === '') {
                    $errors[] = ['row' => $rowNum, 'field' => $optKey, 'error' => 'MCQ requires all 4 options.'];
                }
            }
            $correct = strtoupper($get('CORRECT'));
            if (!in_array($correct, ['A', 'B', 'C', 'D'], true)) {
                $errors[] = ['row' => $rowNum, 'field' => 'Correct', 'error' => 'Correct answer must be A, B, C, or D.'];
            }
        }

        // Bilingual validation
        $lang = strtoupper($get('LANG'));
        if ($lang === 'BOTH' && $get('QUESTION_HI') === '') {
            $errors[] = ['row' => $rowNum, 'field' => 'Question_HI', 'error' => 'Hindi text required when Lang=Both.'];
        }

        // Difficulty
        $diff = ucfirst(strtolower($get('DIFFICULTY')));
        if ($diff !== '' && !in_array($diff, ['Easy', 'Medium', 'Hard'], true)) {
            $errors[] = ['row' => $rowNum, 'field' => 'Difficulty', 'error' => "Invalid difficulty '{$diff}'."];
        }

        return $errors;
    }

    /**
     * Create a QpQuestion + options from a validated row.
     */
    private function createQuestionFromRow(array $row, array $headerMap, int $classId, int $subjectId): QpQuestion
    {
        $get = fn(string $key) => isset($headerMap[$key]) ? trim((string) ($row[$headerMap[$key]] ?? '')) : '';

        $type = self::TYPE_MAP[$get('TYPE')] ?? 'short';
        $diff = strtolower($get('DIFFICULTY') ?: 'medium');
        $bloom = strtolower($get('BLOOM_LEVEL') ?: '');

        $question = QpQuestion::create([
            'school_id'        => Auth::user()->school_id,
            'subject_id'       => $subjectId,
            'class_id'         => $classId,
            'chapter'          => $get('CHAPTER') ?: null,
            'question_type'    => $type,
            'question_text_en' => $get('QUESTION_EN') ?: null,
            'question_text_hi' => $get('QUESTION_HI') ?: null,
            'marks'            => (float) $get('MARKS'),
            'difficulty'       => in_array($diff, ['easy', 'medium', 'hard']) ? $diff : 'medium',
            'bloom_level'      => in_array($bloom, ['remember', 'understand', 'apply', 'analyze', 'evaluate', 'create']) ? $bloom : null,
            'is_active'        => true,
            'created_by'       => Auth::id(),
        ]);

        // Create options for MCQ/True-False
        if (in_array($type, ['mcq', 'true_false'])) {
            $correct = strtoupper($get('CORRECT'));
            foreach (['A', 'B', 'C', 'D'] as $index => $key) {
                $text = $get("OPT_{$key}");
                if ($text !== '') {
                    QpOption::create([
                        'question_id'    => $question->id,
                        'option_key'     => $key,
                        'option_text_en' => $text,
                        'is_correct'     => $key === $correct,
                        'sort_order'     => $index,
                    ]);
                }
            }
        }

        return $question;
    }
}
