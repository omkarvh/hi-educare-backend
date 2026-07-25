<?php

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\FeeGroup;
use App\Models\FeeDeposit;
use App\Models\DepositItem;
use App\Models\AcademicSession;
use Illuminate\Support\Facades\Log;

class FinanceReportController extends Controller
{
    /**
     * Get options for the finance report filters
     */
    public function getOptions(Request $request)
    {
        $feeGroups = FeeGroup::where('school_id', auth()->user()->school_id)->get(['id', 'name']);
        
        return response()->json([
            'fee_groups' => $feeGroups,
        ]);
    }

    /**
     * Export Finance Report as PDF
     */
    public function exportPdf(Request $request)
    {
        try {
            $reportType = $request->input('report_type', 'daily');
            
            if ($reportType === 'fee_type') {
                return $this->exportFeeTypeCollection($request);
            }
            
            // Otherwise handle 'daily' or 'date_range' (which functions similarly to 'daily_collection' in web)
            return $this->exportDailyCollection($request, $reportType);
            
        } catch (\Exception $e) {
            Log::error('API Report: Failed to export finance report PDF.', ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Failed to generate the PDF report: ' . $e->getMessage()], 500);
        }
    }
    
    private function exportDailyCollection(Request $request, $reportType)
    {
        $reportTitle = 'Fee Collection Report';
        $collections = collect();

        switch ($reportType) {
            case 'date_range':
                $request->validate(['date_range' => 'required|string']);
                $dates = explode(' - ', $request->date_range);
                $startDate = Carbon::createFromFormat('m/d/Y', $dates[0])->startOfDay();
                $endDate = Carbon::createFromFormat('m/d/Y', $dates[1])->endOfDay();
                $collections = $this->getCollectionQuery()->whereBetween('payment_date', [$startDate, $endDate])->get();
                $reportTitle = "Collection from {$dates[0]} to {$dates[1]}";
                break;
                
            case 'daily':
            default:
                $request->validate(['date' => 'required|date_format:m/d/Y']);
                $date = Carbon::createFromFormat('m/d/Y', $request->input('date'));
                $collections = $this->getCollectionQuery()->whereDate('payment_date', $date->format('Y-m-d'))->get();
                $reportTitle = "Collection for {$date->format('d F, Y')}";
                break;
        }

        $reportData = [
            'collections' => $collections,
            'total_collection' => $collections->sum('amount'),
            'title' => $reportTitle,
        ];

        $pdf = Pdf::loadView('school.reports.exports.collection_pdf', compact('reportData'))
                  ->setPaper('a4', 'landscape');
                  
        // Return raw PDF bytes with correct headers
        return response($pdf->output(), 200)
            ->header('Content-Type', 'application/pdf');
    }
    
    private function exportFeeTypeCollection(Request $request)
    {
        $request->validate(['date_range' => 'required|string']);
        $dates = explode(' - ', $request->date_range);
        $startDate = Carbon::createFromFormat('m/d/Y', $dates[0]);
        $endDate = Carbon::createFromFormat('m/d/Y', $dates[1]);

        $collections = DepositItem::query()
            ->with('studentFeeItem.feeType')
            ->whereHas('feeDeposit', function ($query) use ($startDate, $endDate) {
                $query->where('school_id', auth()->user()->school_id)
                    ->whereBetween('payment_date', [$startDate->startOfDay(), $endDate->endOfDay()]);
            })
            ->get()
            ->filter(fn($item) => $item->studentFeeItem !== null && $item->studentFeeItem->feeType !== null)
            ->map(fn($item) => (object)['feeType' => $item->studentFeeItem->feeType, 'amount' => $item->amount])
            ->groupBy('feeType.id')
            ->map(fn($group) => (object)['feeType' => $group->first()->feeType, 'total_amount' => $group->sum('amount')]);

        $reportData = [
            'collections' => $collections,
            'total_collection' => $collections->sum('total_amount'),
            'date_range' => $request->date_range,
        ];

        $pdf = Pdf::loadView('school.reports.exports.fee_type_collection_pdf', compact('reportData'))
                  ->setPaper('a4', 'portrait');
                  
        return response($pdf->output(), 200)
            ->header('Content-Type', 'application/pdf');
    }

    private function getCollectionQuery()
    {
        return FeeDeposit::query()
            ->where('school_id', auth()->user()->school_id)
            ->with([
                'studentFee.student.sessions' => function ($query) {
                    $currentSessionId = AcademicSession::where('is_current', true)->value('id');
                    $query->where('academic_session_id', $currentSessionId);
                },
                'studentFee.student.sessions.schoolClass',
                'studentFee.student.sessions.section',
                'studentFee.feeGroup',
                'collectedBy',
            ]);
    }
}
