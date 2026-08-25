<?php

declare(strict_types=1);

namespace App\Apps\Tools\QuestionPaperGenerator\Controllers;

use App\Apps\Tools\QuestionPaperGenerator\Services\ExcelImportService;
use App\Apps\Tools\QuestionPaperGenerator\Services\OnlineBankImportService;
use App\Http\Controllers\Controller;
use App\Models\QuestionBank;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Services\OnlineExam\QuestionTypeRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QPGImportController extends Controller
{
    public function __construct(private readonly ExcelImportService $service) {}

    public function showForm(): View
    {
        // Import files questions under the chosen class + subject, so the Subject
        // dropdown narrows to the class's subjects (class_subject pivot).
        $classes = SchoolClass::orderedByLevel()
            ->with(['subjects' => fn ($q) => $q->orderBy('name')])
            ->get();

        $classSubjects = $classes->mapWithKeys(fn ($c) => [
            $c->id => $c->subjects->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->values(),
        ]);

        return view('apps.tools.question-paper-generator.questions.import', compact('classes', 'classSubjects'));
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file'       => 'required|file|mimes:xlsx,xls|max:5120',
            'class_id'   => 'required|integer|exists:school_classes,id',
            'subject_id' => 'required|integer|exists:subjects,id',
        ]);

        try {
            $result = $this->service->importFromExcel(
                $request->file('file'),
                (int) $request->class_id,
                (int) $request->subject_id
            );

            $msg = "Imported {$result['imported']} questions.";
            if ($result['failed'] > 0) {
                $msg .= " {$result['failed']} rows had errors.";
            }

            return redirect()->route('school.apps.qpg.questions.index')
                ->with($result['failed'] > 0 ? 'warning' : 'success', $msg)
                ->with('import_errors', $result['errors']);
        } catch (\Throwable $e) {
            return back()->with('error', 'Import failed: ' . $e->getMessage());
        }
    }

    /**
     * Browse the Online Exam bank and pick questions to copy into the QPG bank.
     * A GET with filters lists candidates; no filters = an empty prompt.
     */
    public function onlineBankForm(Request $request, QuestionTypeRegistry $types): View
    {
        $classes = SchoolClass::orderedByLevel()
            ->with(['subjects' => fn ($q) => $q->orderBy('name')])
            ->get();

        // Class-scoped subject filter (keeps an "Any" default). Same map shape the
        // dependent-dropdown partial expects.
        $classSubjects = $classes->mapWithKeys(fn ($c) => [
            $c->id => $c->subjects->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->values(),
        ]);

        $typeOptions = $types->options();

        $questions = collect();

        if ($request->filled('class_id') || $request->filled('subject_id')) {
            $questions = QuestionBank::assignable()
                ->when($request->filled('class_id'), fn ($q) => $q->where('school_class_id', $request->class_id))
                ->when($request->filled('subject_id'), fn ($q) => $q->where('subject_id', $request->subject_id))
                ->when($request->filled('question_type'), fn ($q) => $q->where('question_type', $request->question_type))
                ->when($request->filled('difficulty'), fn ($q) => $q->where('difficulty', $request->difficulty))
                ->orderBy('id', 'desc')
                ->limit(300)
                ->get(['id', 'question', 'question_type', 'difficulty', 'marks', 'school_class_id', 'subject_id']);
        }

        return view('apps.tools.question-paper-generator.questions.online-bank', compact(
            'classes', 'classSubjects', 'typeOptions', 'questions'
        ));
    }

    /** Copy the selected online-bank questions into the QPG bank. */
    public function importOnlineBank(Request $request, OnlineBankImportService $service): RedirectResponse
    {
        $data = $request->validate([
            'question_ids'   => 'required|array|min:1',
            'question_ids.*' => 'integer',
        ]);

        try {
            $result = $service->import($data['question_ids']);
        } catch (\Throwable $e) {
            return back()->with('error', 'Import failed: ' . $e->getMessage());
        }

        $msg = "Imported {$result['imported']} new " . str('question')->plural($result['imported']) . ' from the Online Exam bank.';
        if (($result['updated'] ?? 0) > 0) {
            $msg .= " {$result['updated']} already-imported " . str('question')->plural($result['updated']) . ' refreshed (not duplicated).';
        }
        if ($result['skipped'] > 0) {
            $msg .= " {$result['skipped']} skipped (unsupported type, or missing class/subject).";
        }

        return redirect()->route('school.apps.qpg.questions.index')
            ->with($result['skipped'] > 0 ? 'warning' : 'success', $msg);
    }

    public function downloadTemplate(): StreamedResponse
    {
        $spreadsheet = $this->service->generateTemplate();
        return $this->streamExcel($spreadsheet, 'question_import_template.xlsx');
    }

    public function export(Request $request): StreamedResponse|RedirectResponse
    {
        $request->validate([
            'class_id'   => 'required|integer|exists:school_classes,id',
            'subject_id' => 'required|integer|exists:subjects,id',
        ]);

        try {
            $spreadsheet = $this->service->exportQuestionBank(
                (int) $request->class_id,
                (int) $request->subject_id
            );
            return $this->streamExcel($spreadsheet, 'question_bank_export.xlsx');
        } catch (\Throwable $e) {
            return back()->with('error', 'Export failed: ' . $e->getMessage());
        }
    }

    private function streamExcel(\PhpOffice\PhpSpreadsheet\Spreadsheet $spreadsheet, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
