<?php

namespace App\Http\Controllers\School\Reports;

use App\Http\Controllers\Controller;
use App\Models\TransportRoute;
use App\Models\StudentTransport;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log;

class TransportReportController extends Controller
{
    public function studentTransportReport(Request $request)
    {
        $routes = TransportRoute::all();
        $reportData = null;

        if ($request->has('filter')) {
            $reportData = $this->getTransportReportData($request);
        }
        return view('school.reports.transport.student_transport_report', compact('reportData', 'routes'));
    }

    public function exportStudentTransportReport(Request $request)
    {
        try {
            $reportData = $this->getTransportReportData($request);
            $pdf = Pdf::loadView('school.reports.exports.student_transport_report_pdf', compact('reportData'))->setPaper('a4', 'landscape');
            return $pdf->download('student-transport-report-' . now()->format('Y-m-d') . '.pdf');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export student transport report PDF.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the PDF report. Please try again.');
        }
    }

    public function exportStudentTransportReportExcel(Request $request)
    {
        $reportData = $this->getTransportReportData($request);

        $filename = "student_transport_report_" . date('Y_m_d_H_i_s') . ".csv";
        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $columns = ['Adm No.', 'Student Name', 'Class (Section)', 'Father Name', 'Route No', 'Stop', 'Contact No'];

        $callback = function () use ($reportData, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            foreach ($reportData['assignments'] as $item) {
                $student = $item->student;
                if(!$student) continue;

                $className = $student->sessions->first()?->schoolClass?->name ?? 'N/A';
                $sectionName = $student->sessions->first()?->section?->name ?? 'N/A';

                fputcsv($file, [
                    $student->admission_no ?? 'N/A',
                    $student->first_name . ' ' . $student->last_name,
                    "$className ($sectionName)",
                    $student->father_name ?? 'N/A',
                    $item->route->name ?? 'N/A',
                    $item->routeStop->name ?? 'N/A',
                    $student->father_phone ?? $student->guardian_phone ?? $student->student_phone ?? 'N/A'
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function getTransportReportData(Request $request)
    {
        $schoolId = auth()->user()->school_id;

        $query = StudentTransport::whereHas('student', function($q) use ($schoolId) {
            $q->where('school_id', $schoolId)->where('status', 'active');
        })->with(['student.sessions' => function($q) {
            $q->where('academic_session_id', app(\App\Services\Academic\AcademicYearService::class)->currentId())
              ->with(['schoolClass', 'section']);
        }, 'route', 'routeStop']);

        if ($request->filled('route_id')) {
            $query->where('transport_route_id', $request->route_id);
        }

        $assignments = $query->get();

        $routeName = 'All Routes';
        if ($request->filled('route_id')) {
            $routeName = TransportRoute::find($request->route_id)?->name ?? 'All Routes';
        }

        return [
            'assignments' => $assignments,
            'routeName' => $routeName
        ];
    }
}