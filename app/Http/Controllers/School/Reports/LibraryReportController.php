<?php

namespace App\Http\Controllers\School\Reports;

use App\Http\Controllers\Controller;
use App\Models\LibraryIssue;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class LibraryReportController extends Controller
{
    public function bookIssueReport(Request $request)
    {
        $reportData = null;
        if ($request->has('filter')) {
            $issues = $this->getIssueData($request);
            $reportData = ['issues' => $issues];
        }
        return view('school.reports.library.book_issue_report', compact('reportData'));
    }

    public function exportBookIssueReport(Request $request)
    {
        $issues = $this->getIssueData($request);
        $dataForPdf = ['issues' => $issues, 'status' => $request->status];
        $pdf = Pdf::loadView('school.reports.exports.book_issue_report_pdf', $dataForPdf);
        return $pdf->download('book-issue-report.pdf');
    }

    private function getIssueData(Request $request)
    {
        return LibraryIssue::query()
            ->where('status', 'issued')
            ->when($request->status == 'overdue', function ($q) {
                $q->where('due_date', '<', today());
            })
            ->with(['libraryBook', 'member']) // member is a morphTo relationship
            ->get();
    }
}