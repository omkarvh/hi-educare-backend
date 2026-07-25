<?php

namespace App\Http\Controllers\School\Reports;

use App\Http\Controllers\Controller;
use App\Models\Hostel;
use App\Models\HostelAllocation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Barryvdh\DomPDF\Facade\Pdf;

class HostelReportController extends Controller
{
    public function hostelOccupancyReport(Request $request)
    {
        $hostels = Hostel::all();
        $reportData = null;

        if ($request->has('hostel_id')) {
            $allocations = HostelAllocation::query()
                ->whereHas('hostelRoom', fn($q) => $q->where('hostel_id', $request->hostel_id))
                ->with(['student.currentSession.schoolClass', 'hostelRoom.roomType'])
                ->get();
            $reportData = ['allocations' => $allocations];
        }
        return view('school.reports.hostel.hostel_occupancy_report', compact('reportData', 'hostels'));
    }

    public function exportHostelOccupancyReport(Request $request)
    {
        try {
            $allocations = HostelAllocation::query()
                ->whereHas('hostelRoom', fn($q) => $q->where('hostel_id', $request->hostel_id))
                ->with(['student.currentSession.schoolClass', 'hostelRoom.roomType'])
                ->get();
            $hostel = Hostel::findOrFail($request->hostel_id);

            $dataForPdf = ['allocations' => $allocations, 'hostelName' => $hostel->name];
            $pdf = Pdf::loadView('school.reports.exports.hostel_occupancy_report_pdf', $dataForPdf);
            return $pdf->download('hostel-occupancy-report.pdf');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return back()->with('error', 'The selected hostel could not be found.');
        } catch (\Exception $e) {
            Log::error('Hostel: Failed to export occupancy report PDF.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the PDF report. Please try again.');
        }
    }
}