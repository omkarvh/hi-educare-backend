<?php

namespace App\Http\Controllers\School\Fees;

use App\Http\Controllers\Controller;
use App\Models\DueSlip;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Services\DueSlipService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class DueSlipController extends Controller
{
    private DueSlipService $service;

    public function __construct(DueSlipService $service)
    {
        $this->service = $service;
    }

    /**
     * Show the Generate Due Slip page with month picker.
     */
    public function index(Request $request)
    {
        $classSections = null;
        $selectedMonth = null;

        if ($request->filled('month')) {
            $selectedMonth = Carbon::createFromFormat('Y-m', $request->month)->startOfMonth();
            $classSections = $this->service->getClassSectionsForMonth($selectedMonth);
        }

        return view('school.fees.due-slips.index', compact('classSections', 'selectedMonth'));
    }

    /**
     * Generate and download bulk Due Slip PDF using DomPDF.
     */
    public function download(Request $request)
    {
        $request->validate([
            'class_id' => 'required|integer|exists:school_classes,id',
            'section_id' => 'required|integer|exists:sections,id',
            'month' => 'required|date_format:Y-m',
        ]);

        try {
            $month = Carbon::createFromFormat('Y-m', $request->month)->startOfMonth();
            $slipData = $this->service->generateSlipData(
                (int) $request->class_id,
                (int) $request->section_id,
                $month
            );

            if ($slipData->isEmpty()) {
                return redirect()->back()->with('info', 'No due fees found for the selected criteria.');
            }

            $school = Auth::user()->school;
            $className = SchoolClass::find($request->class_id)->name ?? '';
            $sectionName = Section::find($request->section_id)->name ?? '';

            // Eager-load sessions for the PDF template
            foreach ($slipData as &$data) {
                $data['student']->load(['sessions' => function ($q) {
                    $q->where('academic_session_id', app(\App\Services\Academic\AcademicYearService::class)->currentId())
                        ->with('schoolClass:id,name', 'section:id,name', 'academicSession:id,name');
                }]);
            }

            $pdf = Pdf::loadView('school.fees.due-slips.pdf', [
                'slipData' => $slipData,
                'school' => $school,
                'month' => $month,
                'className' => $className,
                'sectionName' => $sectionName,
            ])->setPaper('a4', 'portrait');

            $filename = "Due_Slips_{$className}_{$sectionName}_{$month->format('M_Y')}.pdf";

            return $pdf->download($filename);
        } catch (\Exception $e) {
            Log::error('DueSlip PDF generation failed: ' . $e->getMessage() . "\n" . $e->getTraceAsString());
            return redirect()->back()->with('error', 'PDF generation failed: ' . $e->getMessage());
        }
    }

    /**
     * Due Slip History page with DataTables.
     */
    public function history(Request $request)
    {
        $classes = SchoolClass::orderedByLevel()->get();
        return view('school.fees.due-slips.history', compact('classes'));
    }

    /**
     * AJAX: DataTables data for Due Slip History.
     */
    public function historyData(Request $request)
    {
        $query = DueSlip::with(['student' => function ($q) {
            $q->select('id', 'first_name', 'last_name', 'admission_no')
                ->with(['sessions' => function ($sq) {
                    $sq->where('academic_session_id', app(\App\Services\Academic\AcademicYearService::class)->currentId())
                        ->with('schoolClass:id,name', 'section:id,name');
                }]);
        }]);

        if ($request->filled('month')) {
            $month = Carbon::createFromFormat('Y-m', $request->month)->startOfMonth();
            $query->where('month', $month->toDateString());
        }

        $slips = $query->orderBy('created_at', 'desc')->get();

        // Post-filter by class/section if requested
        if ($request->filled('class_id') || $request->filled('section_id')) {
            $slips = $slips->filter(function ($slip) use ($request) {
                $session = $slip->student?->sessions?->first();
                if (!$session) {
                    return false;
                }
                if ($request->filled('class_id') && $session->school_class_id != $request->class_id) {
                    return false;
                }
                if ($request->filled('section_id') && $session->section_id != $request->section_id) {
                    return false;
                }
                return true;
            });
        }

        $currencySymbol = Auth::user()->school->currency_symbol ?? '₹';

        $data = $slips->map(function ($slip) use ($currencySymbol) {
            $session = $slip->student?->sessions?->first();
            return [
                'id' => $slip->id,
                'slip_code' => $slip->slip_code,
                'student_name' => $slip->student ? $slip->student->first_name . ' ' . $slip->student->last_name : 'N/A',
                'admission_no' => $slip->student?->admission_no ?? 'N/A',
                'class_section' => $session ? ($session->schoolClass?->name ?? '') . ' - ' . ($session->section?->name ?? '') : 'N/A',
                'month' => $slip->month->format('M Y'),
                'previous_due' => $currencySymbol . number_format($slip->previous_due, 2),
                'current_month_total' => $currencySymbol . number_format($slip->current_month_total, 2),
                'total_balance_due' => $currencySymbol . number_format($slip->total_balance_due, 2),
                'generated_on' => $slip->updated_at->format('d M Y H:i'),
            ];
        })->values();

        return response()->json(['data' => $data]);
    }

    /**
     * Send Due Slip notifications to parents for a class+section+month.
     */
    public function send(Request $request)
    {
        $request->validate([
            'class_id' => 'required|integer|exists:school_classes,id',
            'section_id' => 'required|integer|exists:sections,id',
            'month' => 'required|date_format:Y-m',
        ]);

        $month = Carbon::createFromFormat('Y-m', $request->month)->startOfMonth();
        $school = Auth::user()->school;

        // Get existing due slips for this combo
        $dueSlips = DueSlip::where('month', $month->toDateString())
            ->with('student')
            ->get();

        if ($dueSlips->isEmpty()) {
            return redirect()->back()->with('error', 'No due slips found. Please generate slips first.');
        }

        $sent = 0;
        foreach ($dueSlips as $slip) {
            if ($slip->student && $slip->total_balance_due > 0) {
                try {
                    $slip->student->notify(
                        new \App\Notifications\DueSlipNotification($slip->student, $slip, $school)
                    );
                    $sent++;
                } catch (\Exception $e) {
                    Log::error("DueSlip notification failed for student #{$slip->student_id}: " . $e->getMessage());
                }
            }
        }

        return redirect()->back()->with('success', "Due slip notifications sent to {$sent} parents.");
    }
}
