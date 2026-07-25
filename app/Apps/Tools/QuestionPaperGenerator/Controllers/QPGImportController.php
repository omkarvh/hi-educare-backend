<?php

declare(strict_types=1);

namespace App\Apps\Tools\QuestionPaperGenerator\Controllers;

use App\Apps\Tools\QuestionPaperGenerator\Services\ExcelImportService;
use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Subject;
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
        $classes = SchoolClass::orderBy('name')->get();
        $subjects = Subject::orderBy('name')->get();
        return view('apps.tools.question-paper-generator.questions.import', compact('classes', 'subjects'));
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
