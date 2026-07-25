<?php

namespace App\Http\Controllers\School\Reports;

use App\Http\Controllers\Controller;
use App\Models\GeneratedDocument;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

class GeneratedDocumentReportController extends Controller
{
    /**
     * Display the generated documents ledger.
     */
    public function index(Request $request)
    {
        $query = GeneratedDocument::with(['student', 'certificate', 'generatedBy'])
            ->where('school_id', auth()->user()->school_id);

        // Filter by status (default to active)
        $status = $request->get('status', 'active');
        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('student', function ($sq) use ($search) {
                    $sq->where('first_name', 'like', "%{$search}%")
                      ->orWhere('last_name', 'like', "%{$search}%")
                      ->orWhere('roll_no', 'like', "%{$search}%")
                      ->orWhere('admission_no', 'like', "%{$search}%");
                })
                ->orWhereHas('certificate', function ($sq) use ($search) {
                    $sq->where('name', 'like', "%{$search}%");
                })
                ->orWhere('document_type', 'like', "%{$search}%");
            });
        }

        if ($request->has('start_date') && $request->start_date != '') {
            $query->whereDate('created_at', '>=', $request->start_date);
        }

        if ($request->has('end_date') && $request->end_date != '') {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        $logs = $query->latest()->paginate(20)->withQueryString();

        return view('school.reports.system.generated-documents', compact('logs'));
    }

    /**
     * Download the archived HTML snapshot as a PDF.
     */
    public function download($id)
    {
        $document = GeneratedDocument::where('school_id', auth()->user()->school_id)
            ->findOrFail($id);

        // Fetch the raw HTML that was archived
        $html = $document->html_content;

        // Wrap it in the same basic HTML structure the preview uses if needed
        $fullHtml = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
            <style>
                body { margin: 0; padding: 0; }
                .certificate-container { page-break-after: always; position: relative; }
                .certificate-container:last-child { page-break-after: auto; }
            </style>
        </head>
        <body>
            <div class="certificate-container">
                ' . $html . '
            </div>
        </body>
        </html>';

        $pdf = Pdf::loadHTML($fullHtml);
        
        // Try to guess paper orientation from the original generation mode (usually A4 portrait)
        $pdf->setPaper('a4', 'portrait');
        
        $filename = Str::slug($document->document_type . '-' . ($document->student->first_name ?? 'unknown')) . '-' . $document->created_at->format('Ymd') . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * Export the ledger to CSV.
     */
    public function export(Request $request)
    {
        $query = GeneratedDocument::with(['student', 'certificate', 'generatedBy'])
            ->where('school_id', auth()->user()->school_id);

        $status = $request->get('status', 'active');
        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('student', function ($sq) use ($search) {
                    $sq->where('first_name', 'like', "%{$search}%")
                      ->orWhere('last_name', 'like', "%{$search}%")
                      ->orWhere('roll_no', 'like', "%{$search}%")
                      ->orWhere('admission_no', 'like', "%{$search}%");
                })
                ->orWhereHas('certificate', function ($sq) use ($search) {
                    $sq->where('name', 'like', "%{$search}%");
                })
                ->orWhere('document_type', 'like', "%{$search}%");
            });
        }

        if ($request->has('start_date') && $request->start_date != '') {
            $query->whereDate('created_at', '>=', $request->start_date);
        }

        if ($request->has('end_date') && $request->end_date != '') {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        $logs = $query->latest()->get();

        $filename = "generated_documents_ledger_" . date('Y_m_d_H_i_s') . ".csv";
        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $columns = ['Date', 'Time', 'Student Name', 'Admission No', 'Roll No', 'Document Type', 'Template', 'Generated By', 'Status'];

        $callback = function () use ($logs, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            foreach ($logs as $log) {
                fputcsv($file, [
                    $log->created_at->format('Y-m-d'),
                    $log->created_at->format('H:i:s'),
                    $log->student ? ($log->student->first_name . ' ' . $log->student->last_name) : 'N/A',
                    $log->student->admission_no ?? 'N/A',
                    $log->student->roll_no ?? 'N/A',
                    $log->document_type,
                    $log->certificate->name ?? 'Unknown',
                    $log->generatedBy->name ?? 'System',
                    ucfirst($log->status),
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Cancel a generated document.
     */
    public function cancel($id)
    {
        $document = GeneratedDocument::where('school_id', auth()->user()->school_id)
            ->findOrFail($id);

        $document->update([
            'status' => 'cancelled'
        ]);

        return redirect()->back()->with('success', 'Document has been marked as cancelled.');
    }
}
