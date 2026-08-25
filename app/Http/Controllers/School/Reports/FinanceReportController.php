<?php

namespace App\Http\Controllers\School\Reports;

use App\Http\Controllers\Controller;
use App\Models\FeeDeposit;
use App\Models\DepositItem;
use App\Models\AcademicSession;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;
use Rap2hpoutre\FastExcel\FastExcel;
use App\Models\FeeGroup;
use App\Models\FeeType;
use App\Models\SchoolClass;
use Illuminate\Support\Facades\Log;

class FinanceReportController extends Controller
{

    // THIS METHOD IS SLIGHTLY MODIFIED
    public function dailyCollection(Request $request)
    {
        $reportData = null;
        $reportType = $request->input('report_type', 'daily');
        $feeGroups = FeeGroup::where('school_id', auth()->user()->school_id)->get();

        // This variable will hold the title for the report results
        $reportTitle = 'Report Results';

        if ($request->has('filter')) {
            switch ($reportType) {
                case 'date_range':
                    $request->validate(['date_range' => 'required|string']);
                    $dates = explode(' - ', $request->date_range);
                    $startDate = Carbon::createFromFormat('m/d/Y', $dates[0])->startOfDay();
                    $endDate = Carbon::createFromFormat('m/d/Y', $dates[1])->endOfDay();
                    $collections = $this->getCollectionQuery()->whereBetween('payment_date', [$startDate, $endDate])->get();
                    $reportTitle = "Collection from {$dates[0]} to {$dates[1]}";
                    break;

                case 'fee_group':
                    $request->validate(['date_range' => 'required|string', 'fee_group_id' => 'required|exists:fee_groups,id']);
                    $dates = explode(' - ', $request->date_range);
                    $startDate = Carbon::createFromFormat('m/d/Y', $dates[0])->startOfDay();
                    $endDate = Carbon::createFromFormat('m/d/Y', $dates[1])->endOfDay();
                    $selectedGroup = FeeGroup::find($request->fee_group_id);
                    $collections = $this->getCollectionQuery()
                        ->whereBetween('payment_date', [$startDate, $endDate])
                        ->whereHas('studentFee', fn($q) => $q->where('fee_group_id', $request->fee_group_id))
                        ->get();
                    $reportTitle = "Collection for '" . ($selectedGroup?->name ?? 'Unknown') . "' from {$dates[0]} to {$dates[1]}";
                    break;

                case 'daily':
                default:
                    $request->validate(['date' => 'required|date_format:m/d/Y']);
                    $date = Carbon::createFromFormat('m/d/Y', $request->input('date'));
                    $collections = $this->getCollectionQuery()->whereDate('payment_date', $date->format('Y-m-d'))->get();
                    $reportTitle = "Collection for {$date->format('d F, Y')}";
                    break;
            }

            // Apply Bank Account Filter if selected (Works across all report types)
            if ($request->filled('bank_account_id')) {
                $targetAccount = \App\Models\SchoolBankAccount::find($request->bank_account_id);
                $collections = $collections->where('school_bank_account_id', $request->bank_account_id);
                $reportTitle .= " (" . ($targetAccount?->account_name ?? 'Unknown Account') . ")";
            }

            $reportData = [
                'collections' => $collections,
                'total_collection' => $collections->sum('amount'),
            ];
        }

        $bankAccounts = \App\Models\SchoolBankAccount::where('school_id', auth()->user()->school_id)->get();

        return view('school.reports.finance.daily_collection', compact('reportData', 'reportType', 'feeGroups', 'reportTitle', 'bankAccounts'));
    }

    // =========================================================================
    // THIS IS THE NEW EXPORT METHOD
    // =========================================================================
    public function exportDailyCollection(Request $request)
    {
        try {
            $reportType = $request->input('report_type', 'daily');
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
                case 'fee_group':
                    $request->validate(['date_range' => 'required|string', 'fee_group_id' => 'required|exists:fee_groups,id']);
                    $dates = explode(' - ', $request->date_range);
                    $startDate = Carbon::createFromFormat('m/d/Y', $dates[0])->startOfDay();
                    $endDate = Carbon::createFromFormat('m/d/Y', $dates[1])->endOfDay();
                    $selectedGroup = FeeGroup::find($request->fee_group_id);
                    $collections = $this->getCollectionQuery()
                        ->whereBetween('payment_date', [$startDate, $endDate])
                        ->whereHas('studentFee', fn($q) => $q->where('fee_group_id', $request->fee_group_id))
                        ->get();
                    $reportTitle = "Collection for '" . ($selectedGroup->name ?? 'Unknown') . "'";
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

            $pdf = Pdf::loadView('school.reports.exports.collection_pdf', compact('reportData'));
            return $pdf->download('fee-collection-report-' . now()->format('Y-m-d') . '.pdf');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export daily collection PDF.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the PDF report. Please try again.');
        }
    }

    /**
     * Export Daily Collection Report to Excel
     */
    public function exportDailyCollectionExcel(Request $request)
    {
        try {
            $reportType = $request->input('report_type', 'daily');
            $collections = collect();

            switch ($reportType) {
                case 'date_range':
                    $dates = explode(' - ', $request->date_range);
                    $startDate = Carbon::createFromFormat('m/d/Y', $dates[0])->startOfDay();
                    $endDate = Carbon::createFromFormat('m/d/Y', $dates[1])->endOfDay();
                    $collections = $this->getCollectionQuery()->whereBetween('payment_date', [$startDate, $endDate])->get();
                    break;
                case 'fee_group':
                    $dates = explode(' - ', $request->date_range);
                    $startDate = Carbon::createFromFormat('m/d/Y', $dates[0])->startOfDay();
                    $endDate = Carbon::createFromFormat('m/d/Y', $dates[1])->endOfDay();
                    $collections = $this->getCollectionQuery()
                        ->whereBetween('payment_date', [$startDate, $endDate])
                        ->whereHas('studentFee', fn($q) => $q->where('fee_group_id', $request->fee_group_id))
                        ->get();
                    break;
                case 'daily':
                default:
                    $date = Carbon::createFromFormat('m/d/Y', $request->input('date'));
                    $collections = $this->getCollectionQuery()->whereDate('payment_date', $date->format('Y-m-d'))->get();
                    break;
            }

            if ($request->filled('bank_account_id')) {
                $collections = $collections->where('school_bank_account_id', $request->bank_account_id);
            }

            $dataForExcel = $collections->map(function ($item) {
                $student = $item->studentFee?->student;
                $session = $student?->sessions?->first();
                return [
                    'Date' => $item->payment_date->format('Y-m-d'),
                    'Receipt No' => $item->receipt_no,
                    'Admission No' => $student?->admission_no ?? 'N/A',
                    'Student Name' => $student?->fullName ?? 'Unknown',
                    term('class') => trim(($session?->schoolClass?->name ?? '') . ' ' . ($session?->section?->name ?? '')),
                    'Fee Group' => $item->studentFee?->feeGroup?->name ?? 'N/A',
                    'Bank Account' => $item->schoolBankAccount?->account_name ?? 'Cash',
                    'Amount' => $item->amount,
                    'Collected By' => $item->collectedBy?->name ?? 'N/A',
                ];
            });

            return (new FastExcel($dataForExcel))->download('fee-collection-report-' . now()->format('Y-m-d') . '.xlsx');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export daily collection Excel.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the Excel report. Please try again.');
        }
    }

    // =========================================================================
    // NATIVE TALLY XML EXPORT METHOD
    // =========================================================================
    public function exportTallyDailyCollection(Request $request)
    {
        try {
            $reportType = $request->input('report_type', 'daily');
            $collections = collect();

            switch ($reportType) {
                case 'date_range':
                    $request->validate(['date_range' => 'required|string']);
                    $dates = explode(' - ', $request->date_range);
                    $startDate = Carbon::createFromFormat('m/d/Y', $dates[0])->startOfDay();
                    $endDate = Carbon::createFromFormat('m/d/Y', $dates[1])->endOfDay();
                    $collections = $this->getCollectionQuery()->whereBetween('payment_date', [$startDate, $endDate])->get();
                    break;
                case 'fee_group':
                    $request->validate(['date_range' => 'required|string', 'fee_group_id' => 'required|exists:fee_groups,id']);
                    $dates = explode(' - ', $request->date_range);
                    $startDate = Carbon::createFromFormat('m/d/Y', $dates[0])->startOfDay();
                    $endDate = Carbon::createFromFormat('m/d/Y', $dates[1])->endOfDay();
                    $collections = $this->getCollectionQuery()
                        ->whereBetween('payment_date', [$startDate, $endDate])
                        ->whereHas('studentFee', fn($q) => $q->where('fee_group_id', $request->fee_group_id))
                        ->get();
                    break;
                case 'daily':
                default:
                    $request->validate(['date' => 'required|date_format:m/d/Y']);
                    $date = Carbon::createFromFormat('m/d/Y', $request->input('date'));
                    $collections = $this->getCollectionQuery()->whereDate('payment_date', $date->format('Y-m-d'))->get();
                    break;
            }

            // Optional bank account filtering (so we only export XML for specific bank deposits if needed)
            if ($request->filled('bank_account_id')) {
                $collections = $collections->where('school_bank_account_id', $request->bank_account_id);
            }

            if ($collections->isEmpty()) {
                return back()->with('error', 'No collections found for the selected criteria to export to Tally.');
            }

            // Build Tally XML
            $xmlString = '<ENVELOPE>' . "\n";
            $xmlString .= '  <HEADER>' . "\n";
            $xmlString .= '    <TALLYREQUEST>Import Data</TALLYREQUEST>' . "\n";
            $xmlString .= '  </HEADER>' . "\n";
            $xmlString .= '  <BODY>' . "\n";
            $xmlString .= '    <IMPORTDATA>' . "\n";
            $xmlString .= '      <REQUESTDESC>' . "\n";
            $xmlString .= '        <REPORTNAME>Vouchers</REPORTNAME>' . "\n";
            $xmlString .= '        <STATICVARIABLES>' . "\n";
            $xmlString .= '          <SVCURRENTCOMPANY>System Company</SVCURRENTCOMPANY>' . "\n";
            $xmlString .= '        </STATICVARIABLES>' . "\n";
            $xmlString .= '      </REQUESTDESC>' . "\n";
            $xmlString .= '      <REQUESTDATA>' . "\n";

            foreach ($collections as $collection) {
                // Formatting data for Tally
                $dateYMD = $collection->payment_date->format('Ymd');
                $receiptNo = htmlspecialchars($collection->receipt_no, ENT_XML1, 'UTF-8');

                // Debit Ledger (Asset): Bank Account or Cash
                $debitLedger = $collection->schoolBankAccount ? $collection->schoolBankAccount->account_name : 'Cash';
                $debitLedger = htmlspecialchars($debitLedger, ENT_XML1, 'UTF-8');

                // Credit Ledger (Income): We default to Fee Collection. Or could use grouping
                $creditLedger = htmlspecialchars('Fee Collection', ENT_XML1, 'UTF-8');

                // Narration details
                $studentName = $collection->studentFee?->student?->fullName ?? 'Unknown Student';
                $adminNo = $collection->studentFee?->student?->admission_no ?? 'N/A';
                $narration = "Fee received towards Receipt No: $receiptNo from Student: $studentName (Admn No: $adminNo)";
                $narration = htmlspecialchars($narration, ENT_XML1, 'UTF-8');

                $amount = number_format($collection->amount, 2, '.', ''); // Ensure 2 decimal places

                // Note: In Tally XML, Debits are represented by negative amounts, Credits by positive amounts.
                $xmlString .= '        <TALLYMESSAGE xmlns:UDF="TallyUDF">' . "\n";
                $xmlString .= '          <VOUCHER VCHTYPE="Receipt" ACTION="Create" OBJVIEW="Accounting Voucher View">' . "\n";
                $xmlString .= '            <DATE>' . $dateYMD . '</DATE>' . "\n";
                $xmlString .= '            <VOUCHERTYPENAME>Receipt</VOUCHERTYPENAME>' . "\n";
                $xmlString .= '            <VOUCHERNUMBER>' . $receiptNo . '</VOUCHERNUMBER>' . "\n";
                $xmlString .= '            <PARTYLEDGERNAME>' . $debitLedger . '</PARTYLEDGERNAME>' . "\n";
                $xmlString .= '            <NARRATION>' . $narration . '</NARRATION>' . "\n";

                // Credit Entry (Income -> Positive Amount)
                $xmlString .= '            <ALLLEDGERENTRIES.LIST>' . "\n";
                $xmlString .= '              <LEDGERNAME>' . $creditLedger . '</LEDGERNAME>' . "\n";
                $xmlString .= '              <ISDEEMEDPOSITIVE>No</ISDEEMEDPOSITIVE>' . "\n"; // Credit
                $xmlString .= '              <AMOUNT>' . $amount . '</AMOUNT>' . "\n";
                $xmlString .= '            </ALLLEDGERENTRIES.LIST>' . "\n";

                // Debit Entry (Bank/Cash -> Negative Amount)
                $xmlString .= '            <ALLLEDGERENTRIES.LIST>' . "\n";
                $xmlString .= '              <LEDGERNAME>' . $debitLedger . '</LEDGERNAME>' . "\n";
                $xmlString .= '              <ISDEEMEDPOSITIVE>Yes</ISDEEMEDPOSITIVE>' . "\n"; // Debit
                $xmlString .= '              <AMOUNT>-' . $amount . '</AMOUNT>' . "\n";
                $xmlString .= '            </ALLLEDGERENTRIES.LIST>' . "\n";

                $xmlString .= '          </VOUCHER>' . "\n";
                $xmlString .= '        </TALLYMESSAGE>' . "\n";
            }

            $xmlString .= '      </REQUESTDATA>' . "\n";
            $xmlString .= '    </IMPORTDATA>' . "\n";
            $xmlString .= '  </BODY>' . "\n";
            $xmlString .= '</ENVELOPE>';

            return response($xmlString, 200, [
                'Content-Type' => 'application/xml',
                'Content-Disposition' => 'attachment; filename="fee-receipts-tally-' . now()->format('Y-m-d') . '.xml"',
            ]);
        } catch (\Exception $e) {
            Log::error('Report: Failed to export Tally collection XML.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the Tally XML export. Please try again.');
        }
    }

    /**
     * Private helper to get the base query for fee collections
     */
    private function getCollectionQuery()
    {
        return FeeDeposit::query()
            ->where('school_id', auth()->user()->school_id)
            ->with([
                'studentFee.student.sessions' => function ($query) {
                    $currentSessionId = app(\App\Services\Academic\AcademicYearService::class)->currentId();
                    $query->where('academic_session_id', $currentSessionId);
                },
                'studentFee.student.sessions.schoolClass',
                'studentFee.student.sessions.section',
                'studentFee.feeGroup', // Eager load the fee group for display
                'collectedBy', // Eager load the collector user
            ]);
    }


    // ... feeTypeCollection() method remains exactly the same ...
    public function feeTypeCollection(Request $request)
    {
        $reportData = null;
        if ($request->has('filter')) {
            // ... (existing logic is perfect)
            $request->validate(['date_range' => 'required|string']);
            $dates = explode(' - ', $request->date_range);
            $startDate = Carbon::createFromFormat('m/d/Y', $dates[0])->startOfDay();
            $endDate = Carbon::createFromFormat('m/d/Y', $dates[1])->endOfDay();
            $collections = DepositItem::query()
                ->with('studentFeeItem.feeType')
                ->whereHas('feeDeposit', function ($query) use ($startDate, $endDate) {
                    $query->where('school_id', auth()->user()->school_id)
                        ->whereBetween('payment_date', [$startDate, $endDate]);
                })
                ->get()
                ->filter(fn ($item) => $item->studentFeeItem !== null && $item->studentFeeItem->feeType !== null)
                ->map(function ($item) {
                    return (object)[
                        'feeType' => $item->studentFeeItem->feeType,
                        'amount' => $item->amount,
                    ];
                })
                ->groupBy('feeType.id')
                ->map(function ($group) {
                    return (object)[
                        'feeType' => $group->first()->feeType,
                        'total_amount' => $group->sum('amount')
                    ];
                });
            $reportData = [
                'collections' => $collections,
                'total_collection' => $collections->sum('total_amount'),
            ];
        }
        return view('school.reports.finance.fee_type_collection', compact('reportData'));
    }

    // --- 👇 NEW EXPORT METHODS ADDED BELOW 👇 ---

    /**
     * Export Daily Collection Report to PDF
     */
    public function exportDaily1Collection(Request $request)
    {
        try {
            $request->validate(['date' => 'required|date_format:m/d/Y']);
            $date = Carbon::createFromFormat('m/d/Y', $request->input('date'))->format('Y-m-d');

            $collections = FeeDeposit::query()
                ->where('school_id', auth()->user()->school_id)
                ->whereDate('payment_date', $date)
                ->with(['studentFee.student.sessions.schoolClass', 'studentFee.student.sessions.section'])
                ->get();

            $reportData = [
                'collections' => $collections,
                'total_collection' => $collections->sum('amount'),
                'date' => $date,
            ];

            $pdf = Pdf::loadView('school.reports.exports.daily_collection_pdf', compact('reportData'));
            return $pdf->download('daily-collection-report-' . $date . '.pdf');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export daily1 collection PDF.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the PDF report. Please try again.');
        }
    }

    /**
     * Export Fee Type Wise Collection Report to PDF
     */
    public function exportFeeTypeCollection(Request $request)
    {
        try {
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

            $pdf = Pdf::loadView('school.reports.exports.fee_type_collection_pdf', compact('reportData'));
            return $pdf->download('fee-type-collection-report-' . now()->format('Y-m-d') . '.pdf');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export fee type collection PDF.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the PDF report. Please try again.');
        }
    }

    /**
     * Fee Dues Report
     */
    public function feeDues(Request $request)
    {
        $classes = \App\Models\SchoolClass::orderedByLevel()->get();
        $reportData = null;

        if ($request->has('filter')) {
            $request->validate([
                'class_id' => 'required|array',
                'class_id.*' => 'exists:school_classes,id',
                'section_id' => 'required|array',
                'section_id.*' => 'exists:sections,id',
            ]);

            $dues = $this->getFeeDuesData($request);

            $reportData = [
                'dues' => $dues,
                'total_due' => $dues->sum('due_amount'),
            ];
        }

        return view('school.reports.finance.fee_dues', compact('reportData', 'classes'));
    }

    /**
     * Export Fee Dues Report to PDF
     */
    public function exportFeeDues(Request $request)
    {
        try {
            $dues = $this->getFeeDuesData($request);
            $className = \App\Models\SchoolClass::whereIn('id', (array)$request->class_id)->pluck('name')->implode(', ') ?: 'N/A';
            $sectionName = \App\Models\Section::whereIn('id', (array)$request->section_id)->pluck('name')->implode(', ') ?: 'N/A';

            $reportData = [
                'dues' => $dues,
                'total_due' => $dues->sum('due_amount'),
                'className' => $className,
                'sectionName' => $sectionName,
            ];

            $pdf = Pdf::loadView('school.reports.exports.fee_dues_pdf', compact('reportData'));
            return $pdf->download('fee-dues-report-' . now()->format('Y-m-d') . '.pdf');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export fee dues PDF.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the PDF report. Please try again.');
        }
    }

    /**
     * Export Fee Dues Report to Excel
     */
    public function exportFeeDuesExcel(Request $request)
    {
        try {
            $dues = $this->getFeeDuesData($request);

            $dataForExcel = $dues->map(function ($item) {
                return [
                    'Admission No' => $item->student->admission_no ?? 'N/A',
                    'Student Name' => $item->student->fullName ?? 'Unknown',
                    'Fee Group' => $item->feeGroup->name ?? 'N/A',
                    'Total Assigned Amount' => $item->total_amount,
                    'Discount Amount' => $item->discount_amount,
                    'Paid Amount' => $item->paid_amount,
                    'Due Amount' => $item->due_amount,
                ];
            });

            return (new FastExcel($dataForExcel))->download('fee-dues-report-' . now()->format('Y-m-d') . '.xlsx');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export fee dues Excel.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the Excel report. Please try again.');
        }
    }

    /**
     * Private helper to get fee dues data to avoid repetition
     */
    private function getFeeDuesData(Request $request)
    {
        $currentSessionId = app(\App\Services\Academic\AcademicYearService::class)->currentId();

        $query = \App\Models\StudentFee::query()
            ->where('due_amount', '>', 0)
            ->whereHas('student.sessions', function ($query) use ($request, $currentSessionId) {
                $query->whereIn('school_class_id', (array)$request->input('class_id'))
                    ->whereIn('section_id', (array)$request->input('section_id'))
                    ->where('academic_session_id', $currentSessionId);
            })
            ->with(['student', 'feeGroup']);

        if ($request->filled('date_range')) {
            $dates = explode(' - ', $request->date_range);
            if (count($dates) == 2) {
                $startDate = Carbon::createFromFormat('m/d/Y', trim($dates[0]))->startOfDay();
                $endDate = Carbon::createFromFormat('m/d/Y', trim($dates[1]))->endOfDay();

                // Filter to only include fees where at least one item was due within this range
                $query->whereHas('items', function ($q) use ($startDate, $endDate) {
                    $q->whereBetween('due_date', [$startDate, $endDate])
                      ->where('due_amount', '>', 0);
                });
            }
        }

        return $query->get();
    }

    public function incomeReport(Request $request)
    {
        $heads = \App\Models\IncomeHead::all();
        $reportData = null;

        if ($request->has('filter')) {
            $data = $this->getIncomeData($request);
            $reportData = [
                'income' => $data,
                'total_income' => $data->sum('amount'),
            ];
        }
        $bankAccounts = \App\Models\SchoolBankAccount::where('school_id', auth()->user()->school_id)->get();
        return view('school.reports.finance.income_report', compact('reportData', 'heads', 'bankAccounts'));
    }

    public function exportIncomeReport(Request $request)
    {
        try {
            $data = $this->getIncomeData($request);
            $reportData = [
                'income' => $data,
                'total_income' => $data->sum('amount'),
                'date_range' => $request->date_range,
            ];
            $pdf = Pdf::loadView('school.reports.exports.income_report_pdf', compact('reportData'));
            return $pdf->download('income-report-' . now()->format('Y-m-d') . '.pdf');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export income report PDF.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the PDF report. Please try again.');
        }
    }

    public function expenseReport(Request $request)
    {
        $heads = \App\Models\ExpenseHead::all();
        $reportData = null;

        if ($request->has('filter')) {
            $data = $this->getExpenseData($request);
            $reportData = [
                'expenses' => $data,
                'total_expense' => $data->sum('amount'),
            ];
        }
        $bankAccounts = \App\Models\SchoolBankAccount::where('school_id', auth()->user()->school_id)->get();
        return view('school.reports.finance.expense_report', compact('reportData', 'heads', 'bankAccounts'));
    }

    public function exportExpenseReport(Request $request)
    {
        try {
            $data = $this->getExpenseData($request);
            $reportData = [
                'expenses' => $data,
                'total_expense' => $data->sum('amount'),
                'date_range' => $request->date_range,
            ];
            $pdf = Pdf::loadView('school.reports.exports.expense_report_pdf', compact('reportData'));
            return $pdf->download('expense-report-' . now()->format('Y-m-d') . '.pdf');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export expense report PDF.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the PDF report. Please try again.');
        }
    }

    private function getIncomeData(Request $request)
    {
        $dates = explode(' - ', $request->date_range);
        $startDate = Carbon::createFromFormat('m/d/Y', $dates[0])->startOfDay();
        $endDate = Carbon::createFromFormat('m/d/Y', $dates[1])->endOfDay();

        // Query "Other Income"
        $otherIncome = \App\Models\Income::query()
            ->whereBetween('date', [$startDate, $endDate])
            ->when($request->filled('income_head_id'), function ($q) use ($request) {
                $q->where('income_head_id', $request->income_head_id);
            })
            ->when($request->filled('bank_account_id'), function ($q) use ($request) {
                $q->where('school_bank_account_id', $request->bank_account_id);
            })

            ->with(['incomeHead', 'schoolBankAccount'])
            ->get()
            ->map(fn($item) => (object)[
                'date' => $item->date->format('Y-m-d'),
                'head' => $item->incomeHead?->name ?? 'Unknown Head',
                'account' => $item->schoolBankAccount?->display_name ?? $item->schoolBankAccount?->account_name ?? 'Cash',
                'details' => $item->name,
                'amount' => $item->amount
            ]);

        // Query Fee Collections if no specific head is selected
        $feeCollections = collect();
        if (!$request->filled('income_head_id')) {
            $feeCollections = FeeDeposit::query()
                ->whereBetween('payment_date', [$startDate, $endDate])
                ->when($request->filled('bank_account_id'), function ($q) use ($request) {
                    $q->where('school_bank_account_id', $request->bank_account_id);
                })

                ->with(['studentFee.student', 'schoolBankAccount'])
                ->get()
                ->map(fn($item) => (object)[
                    'date' => $item->payment_date->format('Y-m-d'),
                    'head' => 'Fee Collection',
                    'account' => $item->schoolBankAccount?->display_name ?? $item->schoolBankAccount?->account_name ?? 'Cash',
                    'details' => 'Receipt #' . $item->receipt_no . ' (' . ($item->studentFee?->student?->fullName ?? 'Unknown') . ')',
                    'amount' => $item->amount
                ]);
        }

        return $otherIncome->concat($feeCollections)->sortBy('date');
    }

    private function getExpenseData(Request $request)
    {
        $dates = explode(' - ', $request->date_range);
        $startDate = Carbon::createFromFormat('m/d/Y', $dates[0])->startOfDay();
        $endDate = Carbon::createFromFormat('m/d/Y', $dates[1])->endOfDay();

        return \App\Models\Expense::query()
            ->whereBetween('date', [$startDate, $endDate])
            ->when($request->filled('expense_head_id'), function ($q) use ($request) {
                $q->where('expense_head_id', $request->expense_head_id);
            })
            ->when($request->filled('bank_account_id'), function ($q) use ($request) {
                $q->where('school_bank_account_id', $request->bank_account_id);
            })

            ->with(['expenseHead', 'schoolBankAccount'])
            ->get();
    }

    /**
     * Income vs. Expense Report
     */
    public function incomeVsExpense(Request $request)
    {
        $reportData = null;

        if ($request->has('filter')) {
            $request->validate(['date_range' => 'required|string']);

            $incomeData = $this->getIncomeData($request);
            $expenseData = $this->getExpenseData($request);

            $totalIncome = $incomeData->sum('amount');
            $totalExpense = $expenseData->sum('amount');
            $profitOrLoss = $totalIncome - $totalExpense;

            $reportData = [
                'total_income' => $totalIncome,
                'total_expense' => $totalExpense,
                'profit_or_loss' => $profitOrLoss,
            ];
        }


        $bankAccounts = \App\Models\SchoolBankAccount::where('school_id', auth()->user()->school_id)->get();
        return view('school.reports.finance.income_vs_expense', compact('reportData', 'bankAccounts'));
    }

    /**
     * Export Income vs. Expense Report to PDF
     */
    public function exportIncomeVsExpense(Request $request)
    {
        try {
            $request->validate(['date_range' => 'required|string']);

            $incomeData = $this->getIncomeData($request);
            $expenseData = $this->getExpenseData($request);

            $totalIncome = $incomeData->sum('amount');
            $totalExpense = $expenseData->sum('amount');
            $profitOrLoss = $totalIncome - $totalExpense;

            $reportData = [
                'total_income' => $totalIncome,
                'total_expense' => $totalExpense,
                'profit_or_loss' => $profitOrLoss,
                'date_range' => $request->date_range,
            ];

            $pdf = Pdf::loadView('school.reports.exports.income_vs_expense_pdf', compact('reportData'));
            return $pdf->download('income-vs-expense-report-' . now()->format('Y-m-d') . '.pdf');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export income vs expense PDF.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the PDF report. Please try again.');
        }
    }

    /**
     * Student Fee Ledger Report
     */
    public function studentFeeLedger(Request $request)
    {
        $reportData = null;
        $selectedStudent = null; // 👈 Add this variable

        if ($request->has('student_id')) {
            $request->validate(['student_id' => 'required|exists:students,id']);
            $reportData = $this->getStudentLedgerData($request->student_id);
            $selectedStudent = $reportData['student']; // 👈 Assign the student here
        }

        // 👇 Pass the new variable to the view
        return view('school.reports.finance.student_fee_ledger', compact('reportData', 'selectedStudent'));
    }

    /**
     * Export Student Fee Ledger to PDF
     */
    public function exportStudentFeeLedger(Request $request)
    {
        try {
            $request->validate(['student_id' => 'required|exists:students,id']);
            $reportData = $this->getStudentLedgerData($request->student_id);

            $pdf = Pdf::loadView('school.reports.exports.student_fee_ledger_pdf', compact('reportData'));
            return $pdf->download('fee-ledger-' . $reportData['student']->admission_no . '.pdf');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export student fee ledger PDF.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the PDF report. Please try again.');
        }
    }

    /**
     * Export Student Fee Ledger to Excel
     */
    public function exportStudentFeeLedgerExcel(Request $request)
    {
        try {
            $request->validate(['student_id' => 'required|exists:students,id']);
            $reportData = $this->getStudentLedgerData($request->student_id);
            $student = $reportData['student'];
            $session = $student->sessions->first();

            // Header rows with student details
            $headerRows = collect([
                ['Student Fee Ledger - ' . auth()->user()->school->name, '', '', '', '', '', ''],
                ['Student: ' . $student->fullName, '', 'Admission No: ' . $student->admission_no, '', '', '', ''],
                ['Class: ' . ($session->schoolClass->name ?? '') . ' (' . ($session->section->name ?? '') . ')', '', 'Father: ' . ($student->father_name ?? '-'), '', 'Phone: ' . ($student->father_phone ?? '-'), '', ''],
                ['', '', '', '', '', '', ''],
            ])->map(fn($row) => ['Date' => $row[0], 'Type' => $row[1], 'Particulars' => $row[2], 'Mode' => $row[3], 'Charge' => $row[4], 'Payment' => $row[5], 'Balance' => $row[6]]);

            // Ledger data rows
            $dataRows = $reportData['ledger']->map(function ($item) {
                return [
                    'Date' => Carbon::parse($item->date)->format('Y-m-d'),
                    'Type' => ucfirst($item->type),
                    'Particulars' => $item->particulars,
                    'Mode' => $item->payment_mode ?? '',
                    'Charge' => $item->charge,
                    'Payment' => $item->payment,
                    'Balance' => $item->balance,
                ];
            });

            // Total row
            $totalRow = collect([[
                'Date' => '',
                'Type' => '',
                'Particulars' => 'TOTAL',
                'Mode' => '',
                'Charge' => $reportData['ledger']->sum('charge'),
                'Payment' => $reportData['ledger']->sum('payment'),
                'Balance' => $reportData['ledger']->last()->balance ?? 0,
            ]]);

            $dataForExcel = $headerRows->concat($dataRows)->concat($totalRow);

            return (new FastExcel($dataForExcel))->download('fee-ledger-' . $student->admission_no . '.xlsx');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export student fee ledger Excel.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the Excel report. Please try again.');
        }
    }

    private function getStudentLedgerData($studentId)
    {
        $student = Student::with(['sessions.schoolClass', 'sessions.section'])->findOrFail($studentId);

        $feesAssigned = \App\Models\StudentFeeItem::whereHas('studentFee', fn($q) => $q->where('student_id', $studentId))
            ->with('feeType')
            ->get()->map(fn($item) => (object)[
                'date' => $item->created_at,
                'type' => 'assigned',
                'particulars' => ($item->feeType?->name ?? 'Unknown') . ' Assigned',
                'charge' => $item->amount,
                'payment' => 0,
                'payment_mode' => '',
            ]);

        $paymentsMade = FeeDeposit::whereHas('studentFee', fn($q) => $q->where('student_id', $studentId))
            ->with('items')
            ->get()->flatMap(function ($deposit) {
                $totalFine = $deposit->items->sum('fine_amount');
                $totalDiscount = $deposit->items->sum('discount_amount');
                $feePortion = $deposit->amount - $totalFine;

                $entries = collect();

                // Entry 1: Fee payment (only the fee principal, reduces balance)
                if ($feePortion > 0) {
                    $entries->push((object)[
                        'date' => $deposit->payment_date,
                        'type' => 'paid',
                        'particulars' => 'Payment Received (Receipt #' . $deposit->receipt_no . ')',
                        'charge' => 0,
                        'payment' => $feePortion,
                        'payment_mode' => ucfirst($deposit->payment_mode ?? ''),
                    ]);
                }

                // Entry 2: Discount applied during this payment (reduces balance)
                if ($totalDiscount > 0) {
                    $entries->push((object)[
                        'date' => $deposit->payment_date,
                        'type' => 'discount',
                        'particulars' => 'Discount Applied (Receipt #' . $deposit->receipt_no . ')',
                        'charge' => 0,
                        'payment' => $totalDiscount,
                        'payment_mode' => '',
                    ]);
                }

                // Entry 3: Fine (charge + payment in same entry = net zero on balance)
                if ($totalFine > 0) {
                    $entries->push((object)[
                        'date' => $deposit->payment_date,
                        'type' => 'fine',
                        'particulars' => 'Late Fine Collected (Receipt #' . $deposit->receipt_no . ')',
                        'charge' => $totalFine,
                        'payment' => $totalFine,
                        'payment_mode' => ucfirst($deposit->payment_mode ?? ''),
                    ]);
                }

                return $entries;
            });

        $ledgerItems = $feesAssigned->merge($paymentsMade)->sortBy('date');

        $balance = 0;
        $ledgerWithBalance = $ledgerItems->map(function ($item) use (&$balance) {
            $balance += $item->charge;
            $balance -= $item->payment;
            $item->balance = $balance;
            return $item;
        });

        return [
            'student' => $student,
            'ledger' => $ledgerWithBalance,
        ];
    }

    /**
     * Payroll Report
     */
    public function payrollReport(Request $request)
    {
        $reportData = null;

        if ($request->has('filter')) {
            $request->validate([
                'month' => 'required|string',
                'year' => 'required|numeric|digits:4',
            ]);

            $items = $this->getPayrollData($request);

            $reportData = [
                'items' => $items,
                'total_earnings' => $items->sum('total_earnings'),
                'total_deductions' => $items->sum('total_deductions'),
                'total_net_salary' => $items->sum('net_salary'),
            ];
        }

        return view('school.reports.finance.payroll_report', compact('reportData'));
    }

    /**
     * Export Payroll Report to PDF
     */
    public function exportPayrollReport(Request $request)
    {
        try {
            $items = $this->getPayrollData($request);

            $reportData = [
                'items' => $items,
                'total_earnings' => $items->sum('total_earnings'),
                'total_deductions' => $items->sum('total_deductions'),
                'total_net_salary' => $items->sum('net_salary'),
                'month' => $request->month,
                'year' => $request->year,
            ];

            $pdf = Pdf::loadView('school.reports.exports.payroll_report_pdf', compact('reportData'));
            return $pdf->download('payroll-report-' . $request->month . '-' . $request->year . '.pdf');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export payroll report PDF.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the PDF report. Please try again.');
        }
    }

    /**
     * Private helper to get payroll data
     */
    private function getPayrollData(Request $request)
    {
        return \App\Models\PayrollItem::query()
            ->where('status', 'paid') // Only show salaries that have been paid
            ->whereHas('payroll', function ($query) use ($request) {
                $query->where('school_id', auth()->user()->school_id)
                    ->where('month', $request->month)
                    ->where('year', $request->year);
            })
            ->with(['staff']) // Eager load staff details
            ->get();
    }
    /**
     * Class Wise Collection Summary Report
     */
    public function classWiseCollection(Request $request)
    {
        $sessions = AcademicSession::where('school_id', auth()->user()->school_id)->get();
        $reportData = null;

        $current_session = app(\App\Services\Academic\AcademicYearService::class)->currentOrNull();

        if ($request->has('filter')) {
            $request->validate(['academic_session_id' => 'required|exists:academic_sessions,id']);
            $summary = $this->getClassWiseData($request);

            $reportData = [
                'summary' => $summary,
                'totals' => [
                    'assigned' => $summary->sum('total_assigned'),
                    'collected' => $summary->sum('total_collected'),
                    'due' => $summary->sum('total_due'),
                ]
            ];
        }

        return view('school.reports.finance.class_wise_collection', compact('reportData', 'sessions', 'current_session'));
    }

    /**
     * Export Class Wise Collection Report to PDF
     */
    public function exportClassWiseCollection(Request $request)
    {
        try {
            $summary = $this->getClassWiseData($request);
            $session = AcademicSession::find($request->academic_session_id);
            $sessionName = $session?->name ?? 'Unknown Session';

            $reportData = [
                'summary' => $summary,
                'totals' => [
                    'assigned' => $summary->sum('total_assigned'),
                    'collected' => $summary->sum('total_collected'),
                    'due' => $summary->sum('total_due'),
                ],
                'session_name' => $sessionName,
            ];

            $pdf = Pdf::loadView('school.reports.exports.class_wise_collection_pdf', compact('reportData'));
            return $pdf->download('class-wise-collection-' . $sessionName . '.pdf');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export class wise collection PDF.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the PDF report. Please try again.');
        }
    }

    /**
     * Export Class Wise Collection Report to Excel
     */
    public function exportClassWiseCollectionExcel(Request $request)
    {
        try {
            $summary = $this->getClassWiseData($request);
            $session = AcademicSession::find($request->academic_session_id);
            $sessionName = $session?->name ?? 'Unknown Session';

            $dataForExcel = $summary->map(function ($item) {
                return [
                    term('class') => $item->class_name,
                    term('section') => $item->section_name,
                    'Total Assigned' => $item->total_assigned,
                    'Total Collected' => $item->total_collected,
                    'Total Due' => $item->total_due,
                ];
            });

            return (new FastExcel($dataForExcel))->download('class-wise-collection-' . $sessionName . '.xlsx');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export class wise collection Excel.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the Excel report. Please try again.');
        }
    }

    /**
     * Private helper to get class-wise summary data
     */
    private function getClassWiseData(Request $request)
    {
        $sessionId = $request->academic_session_id;

        // Get all sections with their classes for the current school
        $sections = \App\Models\Section::with('schoolClass')
            ->where('school_id', auth()->user()->school_id)
            ->get();

        // Get all student IDs for the selected session
        $studentIdsInSession = \App\Models\StudentSession::where('academic_session_id', $sessionId)
            ->pluck('student_id');

        // Get all fee data for those students in one query
        $allFeeData = \App\Models\StudentFee::whereIn('student_id', $studentIdsInSession)
            ->select('student_id', 'total_amount', 'paid_amount', 'due_amount')
            ->get()
            ->groupBy('student_id'); // Group by student_id for easy lookup

        // Process the data in PHP
        return $sections->map(function ($section) use ($sessionId, $allFeeData) {

            // Find students in this specific section for the session
            $studentIdsInSection = \App\Models\StudentSession::where('academic_session_id', $sessionId)
                ->where('section_id', $section->id)
                ->pluck('student_id');

            $totalAssigned = 0;
            $totalCollected = 0;
            $totalDue = 0;

            foreach ($studentIdsInSection as $studentId) {
                if (isset($allFeeData[$studentId])) {
                    $totalAssigned += $allFeeData[$studentId]->sum('total_amount');
                    $totalCollected += $allFeeData[$studentId]->sum('paid_amount');
                    $totalDue += $allFeeData[$studentId]->sum('due_amount');
                }
            }

            return (object)[
                'class_name' => $section->schoolClass?->name ?? 'Unknown',
                'section_name' => $section->name,
                'total_assigned' => $totalAssigned,
                'total_collected' => $totalCollected,
                'total_due' => $totalDue,
            ];
        });
    }

    /**
     * Defaulters List Report
     */
    public function defaultersList(Request $request)
    {
        $fee_types = \App\Models\FeeType::where('school_id', auth()->user()->school_id)->get();
        $classes = \App\Models\SchoolClass::orderedByLevel()->get();
        $reportData = null;

        if ($request->has('filter')) {
            $request->validate([
                'fee_type_id' => 'required|exists:fee_types,id',
                'as_of_date' => 'required|date_format:m/d/Y',
            ]);

            $defaulters = $this->getDefaultersData($request);

            $reportData = [
                'defaulters' => $defaulters,
                'total_due' => $defaulters->sum('due_amount'),
            ];
        }

        return view('school.reports.finance.defaulters_list', compact('reportData', 'fee_types', 'classes'));
    }

    /**
     * Export Defaulters List to PDF
     */
    public function exportDefaultersList(Request $request)
    {
        try {
            $defaulters = $this->getDefaultersData($request);
            $feeType = \App\Models\FeeType::find($request->fee_type_id);
            $feeTypeName = $feeType?->name ?? 'N/A';

            $reportData = [
                'defaulters' => $defaulters,
                'total_due' => $defaulters->sum('due_amount'),
                'fee_type_name' => $feeTypeName,
                'as_of_date' => $request->as_of_date,
            ];

            $pdf = Pdf::loadView('school.reports.exports.defaulters_list_pdf', compact('reportData'));
            return $pdf->download('defaulters-list-' . now()->format('Y-m-d') . '.pdf');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export defaulters list PDF.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the PDF report. Please try again.');
        }
    }

    /**
     * Export Defaulters List to Excel
     */
    public function exportDefaultersListExcel(Request $request)
    {
        try {
            $defaulters = $this->getDefaultersData($request);
            $feeType = \App\Models\FeeType::find($request->fee_type_id);
            $feeTypeName = $feeType?->name ?? 'N/A';

            $dataForExcel = $defaulters->map(function ($item) {
                $session = $item->studentFee?->student?->sessions?->first();
                return [
                    'Admission No' => $item->studentFee?->student?->admission_no ?? 'N/A',
                    'Student Name' => $item->studentFee?->student?->fullName ?? 'Unknown',
                    term('class') => trim(($session?->schoolClass?->name ?? '') . ' ' . ($session?->section?->name ?? '')),
                    'Fee Type' => $item->feeType?->name ?? 'N/A',
                    'Due Date' => Carbon::parse($item->due_date)->format('Y-m-d'),
                    'Total Amount' => $item->amount,
                    'Paid Amount' => $item->paid_amount,
                    'Due Amount' => $item->amount - $item->paid_amount,
                ];
            });

            return (new FastExcel($dataForExcel))->download('defaulters-list-' . now()->format('Y-m-d') . '.xlsx');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export defaulters list Excel.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the Excel report. Please try again.');
        }
    }

    /**
     * Private helper to get defaulters data
     */
    private function getDefaultersData(Request $request)
    {
        $asOfDate = Carbon::createFromFormat('m/d/Y', $request->as_of_date)->format('Y-m-d');
        $currentSessionId = app(\App\Services\Academic\AcademicYearService::class)->currentId();

        return \App\Models\StudentFeeItem::query()
            ->where('status', '!=', 'paid') // Find items that are 'unpaid' or 'partial'
            ->where('fee_type_id', $request->fee_type_id)
            ->where('due_date', '<', $asOfDate) // Whose due date has passed
            ->when($request->filled('class_id') && $request->filled('section_id'), function ($q) use ($request, $currentSessionId) {
                // Optional filtering by class and section
                $q->whereHas('studentFee.student.sessions', function ($query) use ($request, $currentSessionId) {
                    $query->where('school_class_id', $request->input('class_id'))
                        ->where('section_id', $request->input('section_id'))
                        ->where('academic_session_id', $currentSessionId);
                });
            })
            ->with(['studentFee.student', 'feeType'])
            ->get();
    }

    /**
     * Monthly Financial Summary Report
     * Shows 12 months of an academic session with fee collection, dues, income, expenses.
     */
    public function monthlyFinancialSummary(Request $request)
    {
        $sessions = AcademicSession::where('school_id', auth()->user()->school_id)->get();
        $reportData = null;

        $current_session = app(\App\Services\Academic\AcademicYearService::class)->currentOrNull();

        if ($request->has('filter')) {
            $request->validate(['academic_session_id' => 'required|exists:academic_sessions,id']);
            $reportData = $this->getMonthlyFinancialData($request->academic_session_id);
        }

        return view('school.reports.finance.monthly_financial_summary', compact('reportData', 'sessions', 'current_session'));
    }

    /**
     * Export Monthly Financial Summary to PDF
     */
    public function exportMonthlyFinancialSummary(Request $request)
    {
        try {
            $request->validate(['academic_session_id' => 'required|exists:academic_sessions,id']);
            $session = AcademicSession::find($request->academic_session_id);
            $sessionName = $session?->name ?? 'Unknown Session';
            $reportData = $this->getMonthlyFinancialData($request->academic_session_id);

            $dataForPdf = [
                'reportData' => $reportData,
                'sessionName' => $sessionName,
            ];

            $pdf = Pdf::loadView('school.reports.exports.monthly_financial_summary_pdf', $dataForPdf)->setPaper('a4', 'landscape');
            return $pdf->download('monthly-financial-summary-' . $sessionName . '.pdf');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export monthly financial summary PDF.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the PDF report. Please try again.');
        }
    }

    /**
     * Export Monthly Financial Summary to Excel
     */
    public function exportMonthlyFinancialSummaryExcel(Request $request)
    {
        try {
            $request->validate(['academic_session_id' => 'required|exists:academic_sessions,id']);
            $session = AcademicSession::find($request->academic_session_id);
            $sessionName = $session?->name ?? 'Unknown Session';
            $reportData = $this->getMonthlyFinancialData($request->academic_session_id);

            $dataForExcel = $reportData['months']->map(function ($item) {
                return [
                    'Month' => $item->month_name,
                    'Fee Collection' => $item->fee_collection,
                    'Other Income' => $item->other_income,
                    'Total Credit' => $item->total_credit,
                    'Expenses' => $item->expenses,
                    'Net Balance' => $item->net_balance,
                ];
            });

            return (new FastExcel($dataForExcel))->download('monthly-financial-summary-' . $sessionName . '.xlsx');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export monthly financial summary Excel.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the Excel report. Please try again.');
        }
    }

    /**
     * Private helper to compute month-wise financial data for an academic session.
     */
    private function getMonthlyFinancialData($sessionId)
    {
        $session = AcademicSession::findOrFail($sessionId);
        $school_id = auth()->user()->school_id;

        // Determine date range from session name (e.g. "2026-2027")
        // Use Jan of start year to Dec of end year to cover any academic calendar
        $parts = explode('-', $session->name);
        $startYear = (int) $parts[0];
        $endYear = isset($parts[1]) ? (int) $parts[1] : $startYear;
        $startDate = Carbon::create($startYear, 1, 1)->startOfDay();
        $endDate = Carbon::create($endYear, 12, 31)->endOfDay();

        // Get student IDs enrolled in this session
        $studentIdsInSession = \App\Models\StudentSession::where('academic_session_id', $sessionId)
            ->pluck('student_id');

        // Get StudentFee IDs for these students
        $studentFeeIds = \App\Models\StudentFee::whereIn('student_id', $studentIdsInSession)
            ->pluck('id');

        // Fee collections grouped by month — use session-linked student fees
        $feeCollections = FeeDeposit::whereIn('student_fee_id', $studentFeeIds)
            ->selectRaw('MONTH(payment_date) as month, YEAR(payment_date) as year, SUM(amount) as total')
            ->groupBy('year', 'month')
            ->get()
            ->keyBy(fn($item) => $item->year . '-' . $item->month);

        // Other income grouped by month (school level, filtered by date range)
        $otherIncome = \App\Models\Income::where('school_id', $school_id)
            ->whereBetween('date', [$startDate, $endDate])
            ->selectRaw('MONTH(date) as month, YEAR(date) as year, SUM(amount) as total')
            ->groupBy('year', 'month')
            ->get()
            ->keyBy(fn($item) => $item->year . '-' . $item->month);

        // Expenses grouped by month (school level, filtered by date range)
        $expenses = \App\Models\Expense::where('school_id', $school_id)
            ->whereBetween('date', [$startDate, $endDate])
            ->selectRaw('MONTH(date) as month, YEAR(date) as year, SUM(amount) as total')
            ->groupBy('year', 'month')
            ->get()
            ->keyBy(fn($item) => $item->year . '-' . $item->month);

        // Fee dues — total outstanding for students in this session
        $totalFeeDues = \App\Models\StudentFee::whereIn('student_id', $studentIdsInSession)
            ->sum('due_amount');

        // Determine the actual month range to display
        // Use earliest fee deposit or start of session year, whichever is relevant
        $allDates = collect();
        if ($feeCollections->isNotEmpty()) {
            $allDates = $allDates->merge($feeCollections->keys());
        }
        if ($otherIncome->isNotEmpty()) {
            $allDates = $allDates->merge($otherIncome->keys());
        }
        if ($expenses->isNotEmpty()) {
            $allDates = $allDates->merge($expenses->keys());
        }

        // Build month-by-month data (Jan start year → Dec end year)
        $months = [];
        $period = \Carbon\CarbonPeriod::create($startDate, '1 month', $endDate);
        $grandTotals = ['fee_collection' => 0, 'other_income' => 0, 'total_credit' => 0, 'expenses' => 0, 'net_balance' => 0];

        foreach ($period as $date) {
            $key = $date->year . '-' . $date->month;
            $feeCol = $feeCollections->get($key)?->total ?? 0;
            $otherInc = $otherIncome->get($key)?->total ?? 0;
            $exp = $expenses->get($key)?->total ?? 0;
            $totalCredit = $feeCol + $otherInc;
            $netBalance = $totalCredit - $exp;

            $months[] = (object)[
                'month_name' => $date->format('M Y'),
                'fee_collection' => $feeCol,
                'other_income' => $otherInc,
                'total_credit' => $totalCredit,
                'expenses' => $exp,
                'net_balance' => $netBalance,
            ];

            $grandTotals['fee_collection'] += $feeCol;
            $grandTotals['other_income'] += $otherInc;
            $grandTotals['total_credit'] += $totalCredit;
            $grandTotals['expenses'] += $exp;
            $grandTotals['net_balance'] += $netBalance;
        }

        return [
            'months' => collect($months),
            'totals' => (object) $grandTotals,
            'total_fee_dues' => $totalFeeDues,
            'session_name' => $session->name,
        ];
    }

    /**
     * Cancelled Receipts Report
     */
    public function cancelledReceiptsReport(Request $request)
    {
        $reportData = null;

        if ($request->has('filter')) {
            $request->validate(['date_range' => 'required|string']);
            $reportData = $this->getCancelledReceiptsData($request);
        }

        return view('school.reports.finance.cancelled_receipts_report', compact('reportData'));
    }

    /**
     * Export Cancelled Receipts Report to PDF
     */
    public function exportCancelledReceiptsReport(Request $request)
    {
        try {
            $request->validate(['date_range' => 'required|string']);
            $reportData = $this->getCancelledReceiptsData($request);

            $pdf = Pdf::loadView('school.reports.exports.cancelled_receipts_report_pdf', compact('reportData'));
            return $pdf->download('cancelled-receipts-report-' . now()->format('Y-m-d') . '.pdf');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export cancelled receipts report PDF.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the PDF report. Please try again.');
        }
    }

    /**
     * Private helper to get cancelled receipts data
     */
    private function getCancelledReceiptsData(Request $request)
    {
        $dates = explode(' - ', $request->date_range);
        $startDate = Carbon::createFromFormat('m/d/Y', $dates[0])->startOfDay();
        $endDate = Carbon::createFromFormat('m/d/Y', $dates[1])->endOfDay();

        $cancelledReceipts = FeeDeposit::onlyTrashed()
            ->where('school_id', auth()->user()->school_id)
            ->whereBetween('deleted_at', [$startDate, $endDate])
            ->with([
                'studentFee.student.sessions.schoolClass', 
                'studentFee.student.sessions.section', 
                'schoolBankAccount',
                'audits' => function($query) {
                    $query->where('event', 'deleted')->latest();
                }
            ])
            ->get();

        return [
            'receipts' => $cancelledReceipts,
            'total_amount' => $cancelledReceipts->sum('amount'),
            'date_range' => $request->date_range,
        ];
    }

    /**
     * Concession List (Head-wise)
     */
    public function concessionReport(Request $request)
    {
        $reportData = null;

        if ($request->has('filter')) {
            $request->validate(['date_range' => 'required|string']);
            $reportData = $this->getConcessionData($request);
        }

        return view('school.reports.finance.concession_report', compact('reportData'));
    }

    /**
     * Export Concession Report to PDF
     */
    public function exportConcessionReport(Request $request)
    {
        try {
            $request->validate(['date_range' => 'required|string']);
            $reportData = $this->getConcessionData($request);

            $pdf = Pdf::loadView('school.reports.exports.concession_report_pdf', compact('reportData'));
            return $pdf->download('concession-report-' . now()->format('Y-m-d') . '.pdf');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export concession report PDF.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the PDF report. Please try again.');
        }
    }

    private function getConcessionData(Request $request)
    {
        $dates = explode(' - ', $request->date_range);
        $startDate = Carbon::createFromFormat('m/d/Y', $dates[0])->startOfDay();
        $endDate = Carbon::createFromFormat('m/d/Y', $dates[1])->endOfDay();

        $concessions = \App\Models\DepositItem::whereHas('feeDeposit', function($q) use ($startDate, $endDate) {
                $q->whereBetween('payment_date', [$startDate, $endDate])
                  ->where('school_id', auth()->user()->school_id);
            })
            ->where('discount_amount', '>', 0)
            ->with(['studentFeeItem.feeType', 'feeDeposit.studentFee.student.sessions.schoolClass', 'feeDeposit.studentFee.student.sessions.section'])
            ->get();

        return [
            'concessions' => $concessions,
            'total_concession' => $concessions->sum('discount_amount'),
            'date_range' => $request->date_range,
        ];
    }

    /**
     * Head wise fee report (due concession actual due received balance)
     */
    public function headWiseFeeReport(Request $request)
    {
        $sessions = AcademicSession::where('school_id', auth()->user()->school_id)->get();
        $classes = SchoolClass::orderedByLevel()->get();
        $reportData = null;

        if ($request->has('filter')) {
            $request->validate([
                'academic_session_id' => 'required|exists:academic_sessions,id'
            ]);
            $reportData = $this->getHeadWiseFeeData($request);
        }

        return view('school.reports.finance.head_wise_fee_report', compact('reportData', 'sessions', 'classes'));
    }

    /**
     * Export Head Wise Fee Report to PDF
     */
    public function exportHeadWiseFeeReport(Request $request)
    {
        try {
            $reportData = $this->getHeadWiseFeeData($request);
            $session = AcademicSession::find($request->academic_session_id);
            $sessionName = $session?->name ?? 'N/A';

            $pdf = Pdf::loadView('school.reports.exports.head_wise_fee_report_pdf', compact('reportData', 'sessionName'));
            return $pdf->download('head-wise-fee-report-' . $sessionName . '.pdf');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export head-wise fee report PDF.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the PDF report. Please try again.');
        }
    }

    private function getHeadWiseFeeData(Request $request)
    {
        $sessionId = $request->academic_session_id;
        $classId = $request->class_id;
        $sectionId = $request->section_id;

        $studentIds = \App\Models\StudentSession::where('academic_session_id', $sessionId)
            ->when($classId, fn($q) => $q->where('school_class_id', $classId))
            ->when($sectionId, fn($q) => $q->where('section_id', $sectionId))
            ->pluck('student_id');

        $feeItems = \App\Models\StudentFeeItem::whereIn('student_fee_id', function($q) use ($studentIds) {
                $q->select('id')->from('student_fees')->whereIn('student_id', $studentIds);
            })
            ->with('feeType')
            ->get()
            ->groupBy('fee_type_id');

        $summary = $feeItems->map(function($items, $feeTypeId) {
            $feeType = $items->first()?->feeType;
            $grossDue = $items->sum('amount');
            $concession = $items->sum('discount_amount');
            $actualDue = $grossDue - $concession;
            $received = $items->sum('paid_amount');
            $balance = $actualDue - $received;

            return (object)[
                'head_name' => $feeType?->name ?? 'Unknown',
                'gross_due' => $grossDue,
                'concession' => $concession,
                'actual_due' => $actualDue,
                'received' => $received,
                'balance' => $balance
            ];
        })->values();

        return [
            'summary' => $summary,
            'totals' => (object)[
                'gross_due' => $summary->sum('gross_due'),
                'concession' => $summary->sum('concession'),
                'actual_due' => $summary->sum('actual_due'),
                'received' => $summary->sum('received'),
                'balance' => $summary->sum('balance')
            ]
        ];
    }

    /**
     * Display the dynamic fees analysis report (excel-like) grouped by Fee Heads or Months.
     */
    public function feesAnalysis(Request $request): \Illuminate\View\View|\Illuminate\Http\RedirectResponse
    {
        $sessions = AcademicSession::where('school_id', auth()->user()->school_id)->get();
        
        // Eager load sections so we can display them together in a premium multi-select
        $classes = SchoolClass::where('school_id', auth()->user()->school_id)
            ->with('sections')
            ->orderedByLevel()->get();
            
        $reportData = null;

        $current_session = app(\App\Services\Academic\AcademicYearService::class)->currentOrNull();
            
        $allFeeTypes = \App\Models\FeeType::where('school_id', auth()->user()->school_id)->get();

        if ($request->has('filter')) {
            $request->validate([
                'academic_session_id' => 'required|exists:academic_sessions,id',
                'group_by' => 'required|in:fee_heads,months,both,session,date_range',
                'class_section_ids' => 'nullable|array',
                'class_section_ids.*' => 'string',
                'fee_type_ids' => 'nullable|array',
                'fee_type_ids.*' => 'integer',
                'admission_nos' => 'nullable|string',
                'from_date' => 'nullable|date|required_if:group_by,date_range',
                'to_date' => 'nullable|date|required_if:group_by,date_range|after_or_equal:from_date',
            ]);

            $reportData = $this->getFeesAnalysisData($request);
        }

        return view('school.reports.finance.fees_analysis', compact('reportData', 'sessions', 'classes', 'current_session', 'allFeeTypes'));
    }

    /**
     * Export the dynamic fees analysis report to Excel.
     */
    public function exportFeesAnalysis(Request $request): \Symfony\Component\HttpFoundation\Response|\Illuminate\Http\RedirectResponse
    {
        try {
            $request->validate([
                'academic_session_id' => 'required|exists:academic_sessions,id',
                'group_by' => 'required|in:fee_heads,months,both,session,date_range',
                'class_section_ids' => 'nullable|array',
                'class_section_ids.*' => 'string',
                'fee_type_ids' => 'nullable|array',
                'fee_type_ids.*' => 'integer',
                'admission_nos' => 'nullable|string',
                'from_date' => 'nullable|date|required_if:group_by,date_range',
                'to_date' => 'nullable|date|required_if:group_by,date_range|after_or_equal:from_date',
            ]);

            $reportData = $this->getFeesAnalysisData($request);
            $session = AcademicSession::find($request->academic_session_id);
            $sessionName = $session?->name ?? 'Unknown Session';

            $dataForExcel = $reportData['rows']->map(function ($row) use ($reportData) {
                $item = [
                    'Admission No' => $row->admission_no,
                    'Student Name' => $row->student_name,
                    term('class') => $row->class_name,
                    term('section') => $row->section_name,
                ];

                if ($reportData['groupBy'] === 'fee_heads' || $reportData['groupBy'] === 'both') {
                    foreach ($reportData['feeTypes'] as $ft) {
                        $item["[{$ft->name}] Amount"] = $row->fee_heads[$ft->id]->amount;
                        $item["[{$ft->name}] Concession"] = $row->fee_heads[$ft->id]->concession;
                        $item["[{$ft->name}] Fine"] = $row->fee_heads[$ft->id]->fine;
                        $item["[{$ft->name}] Paid"] = $row->fee_heads[$ft->id]->paid;
                        $item["[{$ft->name}] Due"] = $row->fee_heads[$ft->id]->due;
                    }
                }

                if ($reportData['groupBy'] === 'months' || $reportData['groupBy'] === 'both') {
                    foreach ($reportData['months'] as $m) {
                        $item["[{$m->name}] Amount"] = $row->months[$m->id]->amount;
                        $item["[{$m->name}] Concession"] = $row->months[$m->id]->concession;
                        $item["[{$m->name}] Fine"] = $row->months[$m->id]->fine;
                        $item["[{$m->name}] Paid"] = $row->months[$m->id]->paid;
                        $item["[{$m->name}] Due"] = $row->months[$m->id]->due;
                    }
                }

                if ($reportData['groupBy'] === 'session' || $reportData['groupBy'] === 'date_range') {
                    foreach ($reportData['aggregates'] as $agg) {
                        $item["[{$agg->name}] Amount"] = $row->aggregates[$agg->id]->amount;
                        $item["[{$agg->name}] Concession"] = $row->aggregates[$agg->id]->concession;
                        $item["[{$agg->name}] Fine"] = $row->aggregates[$agg->id]->fine;
                        $item["[{$agg->name}] Paid"] = $row->aggregates[$agg->id]->paid;
                        $item["[{$agg->name}] Due"] = $row->aggregates[$agg->id]->due;
                    }
                }

                return $item;
            });

            // Add grand totals row at the end
            $totalsRow = [
                'Admission No' => '',
                'Student Name' => 'GRAND TOTAL',
                term('class') => '',
                term('section') => '',
            ];

            if ($reportData['groupBy'] === 'fee_heads' || $reportData['groupBy'] === 'both') {
                foreach ($reportData['feeTypes'] as $ft) {
                    $totalsRow["[{$ft->name}] Amount"] = $reportData['columnTotals']['fee_heads'][$ft->id]->amount;
                    $totalsRow["[{$ft->name}] Concession"] = $reportData['columnTotals']['fee_heads'][$ft->id]->concession;
                    $totalsRow["[{$ft->name}] Fine"] = $reportData['columnTotals']['fee_heads'][$ft->id]->fine;
                    $totalsRow["[{$ft->name}] Paid"] = $reportData['columnTotals']['fee_heads'][$ft->id]->paid;
                    $totalsRow["[{$ft->name}] Due"] = $reportData['columnTotals']['fee_heads'][$ft->id]->due;
                }
            }

            if ($reportData['groupBy'] === 'months' || $reportData['groupBy'] === 'both') {
                foreach ($reportData['months'] as $m) {
                    $totalsRow["[{$m->name}] Amount"] = $reportData['columnTotals']['months'][$m->id]->amount;
                    $totalsRow["[{$m->name}] Concession"] = $reportData['columnTotals']['months'][$m->id]->concession;
                    $totalsRow["[{$m->name}] Fine"] = $reportData['columnTotals']['months'][$m->id]->fine;
                    $totalsRow["[{$m->name}] Paid"] = $reportData['columnTotals']['months'][$m->id]->paid;
                    $totalsRow["[{$m->name}] Due"] = $reportData['columnTotals']['months'][$m->id]->due;
                }
            }

            if ($reportData['groupBy'] === 'session' || $reportData['groupBy'] === 'date_range') {
                foreach ($reportData['aggregates'] as $agg) {
                    $totalsRow["[{$agg->name}] Amount"] = $reportData['columnTotals']['aggregates'][$agg->id]->amount;
                    $totalsRow["[{$agg->name}] Concession"] = $reportData['columnTotals']['aggregates'][$agg->id]->concession;
                    $totalsRow["[{$agg->name}] Fine"] = $reportData['columnTotals']['aggregates'][$agg->id]->fine;
                    $totalsRow["[{$agg->name}] Paid"] = $reportData['columnTotals']['aggregates'][$agg->id]->paid;
                    $totalsRow["[{$agg->name}] Due"] = $reportData['columnTotals']['aggregates'][$agg->id]->due;
                }
            }

            $dataForExcel->push($totalsRow);

            return (new FastExcel($dataForExcel))->download('fees-analysis-report-' . $sessionName . '.xlsx');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export fees analysis Excel.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the Excel report. Please try again.');
        }
    }

    /**
     * Export the dynamic fees analysis report to PDF (landscape).
     */
    public function exportFeesAnalysisPdf(Request $request): \Symfony\Component\HttpFoundation\Response|\Illuminate\Http\RedirectResponse
    {
        try {
            $request->validate([
                'academic_session_id' => 'required|exists:academic_sessions,id',
                'group_by' => 'required|in:fee_heads,months,both,session,date_range',
                'class_section_ids' => 'nullable|array',
                'class_section_ids.*' => 'string',
                'fee_type_ids' => 'nullable|array',
                'fee_type_ids.*' => 'integer',
                'admission_nos' => 'nullable|string',
                'from_date' => 'nullable|date|required_if:group_by,date_range',
                'to_date' => 'nullable|date|required_if:group_by,date_range|after_or_equal:from_date',
            ]);

            $reportData = $this->getFeesAnalysisData($request);
            $session = AcademicSession::find($request->academic_session_id);
            $sessionName = $session?->name ?? 'Unknown Session';

            $pdf = Pdf::loadView('school.reports.exports.fees_analysis_pdf', compact('reportData', 'sessionName'))
                ->setPaper('a4', 'landscape');

            return $pdf->download('fees-analysis-report-' . $sessionName . '.pdf');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export fees analysis PDF.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the PDF report. Please try again.');
        }
    }

    /**
     * Helper method to compile fees analysis data.
     */
    private function getFeesAnalysisData(Request $request): array
    {
        $sessionId = $request->academic_session_id;
        $classSectionIds = $request->input('class_section_ids', []);
        $admissionNos = $request->input('admission_nos');
        $groupBy = $request->input('group_by', 'fee_heads');

        // Optional custom date range (only used by the 'date_range' mode)
        $fromDate = $request->input('from_date') ? \Carbon\Carbon::parse($request->input('from_date'))->startOfDay() : null;
        $toDate = $request->input('to_date') ? \Carbon\Carbon::parse($request->input('to_date'))->endOfDay() : null;

        // 1. Fetch students enrolled in this session, class, section
        $studentSessions = \App\Models\StudentSession::where('academic_session_id', $sessionId)
            ->when(!empty($classSectionIds), function($q) use ($classSectionIds) {
                $q->where(function($subQ) use ($classSectionIds) {
                    foreach ($classSectionIds as $pair) {
                        $parts = explode('-', $pair);
                        if (count($parts) === 2) {
                            $subQ->orWhere(function($innerQ) use ($parts) {
                                $innerQ->where('school_class_id', $parts[0])
                                       ->where('section_id', $parts[1]);
                            });
                        }
                    }
                });
            })
            ->when($admissionNos, function($q) use ($admissionNos) {
                $nosArray = array_map('trim', explode(',', $admissionNos));
                $q->whereHas('student', function($sq) use ($nosArray) {
                    $sq->whereIn('admission_no', $nosArray);
                });
            })
            ->with(['student', 'schoolClass', 'section'])
            ->get();

        $studentIds = $studentSessions->pluck('student_id')->toArray();

        // 2. Fetch all student fees for these students
        $studentFees = \App\Models\StudentFee::whereIn('student_id', $studentIds)
            ->with(['items.feeType'])
            ->get()
            ->groupBy('student_id');

        $feeTypes = collect();
        $months = collect();
        $aggregates = collect();
        $selectedFeeTypeIds = $request->input('fee_type_ids', []);

        // 3. Determine the dynamic columns
        if ($groupBy === 'fee_heads' || $groupBy === 'both') {
            $query = \App\Models\StudentFeeItem::whereIn('student_fee_id', function($q) use ($studentIds) {
                    $q->select('id')->from('student_fees')->whereIn('student_id', $studentIds);
                });
            
            if (!empty($selectedFeeTypeIds)) {
                $query->whereIn('fee_type_id', $selectedFeeTypeIds);
            }

            $feeTypeIds = $query->pluck('fee_type_id')->unique()->toArray();

            $feeTypes = \App\Models\FeeType::whereIn('id', $feeTypeIds)->get();
        }

        if ($groupBy === 'months' || $groupBy === 'both') {
            $monthNumbers = \App\Models\StudentFeeItem::whereIn('student_fee_id', function($q) use ($studentIds) {
                    $q->select('id')->from('student_fees')->whereIn('student_id', $studentIds);
                })
                ->whereNotNull('due_date')
                ->selectRaw('MONTH(due_date) as month')
                ->distinct()
                ->pluck('month')
                ->toArray();

            sort($monthNumbers);

            $monthNames = [
                1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
                5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
                9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
            ];

            foreach ($monthNumbers as $mNum) {
                if (isset($monthNames[$mNum])) {
                    $months->push((object)[
                        'id' => $mNum,
                        'name' => $monthNames[$mNum],
                    ]);
                }
            }
        }

        // Single summary blocks: 'session' = whole session total, 'date_range' = due-date window total
        if ($groupBy === 'session') {
            $aggregates->push((object)['id' => 'session', 'name' => 'Whole Session']);
        } elseif ($groupBy === 'date_range') {
            $rangeName = ($fromDate && $toDate)
                ? $fromDate->format('d M Y') . ' – ' . $toDate->format('d M Y')
                : 'Selected Range';
            $aggregates->push((object)['id' => 'range', 'name' => $rangeName]);
        }

        // 4. Build the rows
        $rows = [];
        foreach ($studentSessions as $ss) {
            $student = $ss->student;
            if (!$student) continue;

            $fees = $studentFees->get($student->id) ?? collect();
            $allItems = $fees->flatMap->items;

            $feeHeadData = [];
            foreach ($feeTypes as $ft) {
                $ftItems = $allItems->where('fee_type_id', $ft->id);
                $amount = $ftItems->sum('amount');
                $paid = $ftItems->sum('paid_amount');
                $discount = $ftItems->sum('discount_amount');
                $fine = $ftItems->sum('fine_amount');
                $due = ($amount + $fine) - $paid - $discount;

                $feeHeadData[$ft->id] = (object)[
                    'amount' => $amount,
                    'concession' => $discount,
                    'fine' => $fine,
                    'paid' => $paid,
                    'due' => max(0, $due),
                ];
            }

            $monthData = [];
            foreach ($months as $m) {
                $mItems = $allItems->filter(function($item) use ($m) {
                    return $item->due_date && $item->due_date->month == $m->id;
                });
                $amount = $mItems->sum('amount');
                $paid = $mItems->sum('paid_amount');
                $discount = $mItems->sum('discount_amount');
                $fine = $mItems->sum('fine_amount');
                $due = ($amount + $fine) - $paid - $discount;

                $monthData[$m->id] = (object)[
                    'amount' => $amount,
                    'concession' => $discount,
                    'fine' => $fine,
                    'paid' => $paid,
                    'due' => max(0, $due),
                ];
            }

            $aggregateData = [];
            foreach ($aggregates as $agg) {
                if ($agg->id === 'range') {
                    $aggItems = $allItems->filter(function ($item) use ($fromDate, $toDate) {
                        return $item->due_date && $fromDate && $toDate
                            && $item->due_date->between($fromDate, $toDate);
                    });
                } else {
                    $aggItems = $allItems;
                }
                $amount = $aggItems->sum('amount');
                $paid = $aggItems->sum('paid_amount');
                $discount = $aggItems->sum('discount_amount');
                $fine = $aggItems->sum('fine_amount');
                $due = ($amount + $fine) - $paid - $discount;

                $aggregateData[$agg->id] = (object)[
                    'amount' => $amount,
                    'concession' => $discount,
                    'fine' => $fine,
                    'paid' => $paid,
                    'due' => max(0, $due),
                ];
            }

            $rows[] = (object)[
                'admission_no' => $student->admission_no ?? 'N/A',
                'student_name' => $student->fullName,
                'class_name' => $ss->schoolClass?->name ?? 'N/A',
                'section_name' => $ss->section?->name ?? 'N/A',
                'fee_heads' => $feeHeadData,
                'months' => $monthData,
                'aggregates' => $aggregateData,
            ];
        }

        // 5. Calculate column totals
        $columnTotals = [
            'fee_heads' => [],
            'months' => [],
            'aggregates' => [],
        ];

        foreach ($feeTypes as $ft) {
            $totAmount = 0;
            $totPaid = 0;
            $totConcession = 0;
            $totFine = 0;
            $totDue = 0;
            foreach ($rows as $row) {
                $totAmount += $row->fee_heads[$ft->id]->amount;
                $totPaid += $row->fee_heads[$ft->id]->paid;
                $totConcession += $row->fee_heads[$ft->id]->concession;
                $totFine += $row->fee_heads[$ft->id]->fine;
                $totDue += $row->fee_heads[$ft->id]->due;
            }
            $columnTotals['fee_heads'][$ft->id] = (object)[
                'amount' => $totAmount,
                'concession' => $totConcession,
                'fine' => $totFine,
                'paid' => $totPaid,
                'due' => $totDue,
            ];
        }

        foreach ($months as $m) {
            $totAmount = 0;
            $totPaid = 0;
            $totConcession = 0;
            $totFine = 0;
            $totDue = 0;
            foreach ($rows as $row) {
                $totAmount += $row->months[$m->id]->amount;
                $totPaid += $row->months[$m->id]->paid;
                $totConcession += $row->months[$m->id]->concession;
                $totFine += $row->months[$m->id]->fine;
                $totDue += $row->months[$m->id]->due;
            }
            $columnTotals['months'][$m->id] = (object)[
                'amount' => $totAmount,
                'concession' => $totConcession,
                'fine' => $totFine,
                'paid' => $totPaid,
                'due' => $totDue,
            ];
        }

        foreach ($aggregates as $agg) {
            $totAmount = 0;
            $totPaid = 0;
            $totConcession = 0;
            $totFine = 0;
            $totDue = 0;
            foreach ($rows as $row) {
                $totAmount += $row->aggregates[$agg->id]->amount;
                $totPaid += $row->aggregates[$agg->id]->paid;
                $totConcession += $row->aggregates[$agg->id]->concession;
                $totFine += $row->aggregates[$agg->id]->fine;
                $totDue += $row->aggregates[$agg->id]->due;
            }
            $columnTotals['aggregates'][$agg->id] = (object)[
                'amount' => $totAmount,
                'concession' => $totConcession,
                'fine' => $totFine,
                'paid' => $totPaid,
                'due' => $totDue,
            ];
        }

        return [
            'rows' => collect($rows),
            'feeTypes' => $feeTypes,
            'months' => $months,
            'aggregates' => $aggregates,
            'groupBy' => $groupBy,
            'columnTotals' => $columnTotals,
        ];
    }

    // =========================================================================
    // COLLECTOR WISE AUDIT REPORT
    // =========================================================================

    /**
     * Collector Wise Report — shows which user collected how much.
     */
    public function collectorWiseReport(Request $request)
    {
        $reportData = null;
        $reportTitle = 'Collector Wise Report';

        // Get all school staff users (admins/accountants/teachers etc.) for the filter dropdown
        // Exclude students, parents and superadmins — they are never fee collectors
        $schoolUsers = User::where('school_id', auth()->user()->school_id)
            ->whereNotIn('user_type', ['student', 'parent', 'superadmin'])
            ->orderBy('name')
            ->get();

        if ($request->has('filter')) {
            $request->validate([
                'date_range' => 'required|string',
                'collector_user_id' => 'nullable|exists:users,id',
            ]);

            $dates = explode(' - ', $request->date_range);
            $startDate = Carbon::createFromFormat('m/d/Y', trim($dates[0]))->startOfDay();
            $endDate = Carbon::createFromFormat('m/d/Y', trim($dates[1]))->endOfDay();

            $query = $this->getCollectionQuery()
                ->whereBetween('payment_date', [$startDate, $endDate]);

            if ($request->filled('collector_user_id')) {
                $query->where('collected_by_user_id', $request->collector_user_id);
                $selectedUser = User::find($request->collector_user_id);
                $reportTitle = "Collections by " . ($selectedUser?->name ?? 'Unknown') . " ({$dates[0]} to {$dates[1]})";
            } else {
                $reportTitle = "All Collections ({$dates[0]} to {$dates[1]})";
            }

            $collections = $query->get();

            // Group by collector for summary cards
            $collectorSummary = $collections->groupBy(function ($deposit) {
                return $deposit->collected_by_user_id ?? 0;
            })->map(function ($group, $userId) {
                $user = $group->first()->collectedBy;
                return (object) [
                    'user_id' => $userId,
                    'user_name' => $user?->name ?? 'System / Online',
                    'total_receipts' => $group->count(),
                    'total_amount' => $group->sum('amount'),
                    'cash_amount' => $group->where('payment_mode', 'Cash')->sum('amount'),
                    'non_cash_amount' => $group->where('payment_mode', '!=', 'Cash')->sum('amount'),
                ];
            })->sortByDesc('total_amount')->values();

            $reportData = [
                'collections' => $collections,
                'total_collection' => $collections->sum('amount'),
                'total_receipts' => $collections->count(),
                'collector_summary' => $collectorSummary,
            ];
        }

        return view('school.reports.finance.collector_wise_report', compact('reportData', 'reportTitle', 'schoolUsers'));
    }

    /**
     * Export Collector Wise Report to Excel
     */
    public function exportCollectorWiseReportExcel(Request $request)
    {
        try {
            $request->validate([
                'date_range' => 'required|string',
                'collector_user_id' => 'nullable|exists:users,id',
            ]);

            $dates = explode(' - ', $request->date_range);
            $startDate = Carbon::createFromFormat('m/d/Y', trim($dates[0]))->startOfDay();
            $endDate = Carbon::createFromFormat('m/d/Y', trim($dates[1]))->endOfDay();

            $query = $this->getCollectionQuery()
                ->whereBetween('payment_date', [$startDate, $endDate]);

            if ($request->filled('collector_user_id')) {
                $query->where('collected_by_user_id', $request->collector_user_id);
            }

            $collections = $query->get();

            $dataForExcel = $collections->map(function ($item) {
                $student = $item->studentFee?->student;
                $session = $student?->sessions?->first();
                return [
                    'Date' => $item->payment_date->format('Y-m-d'),
                    'Receipt No' => $item->receipt_no,
                    'Admission No' => $student?->admission_no ?? 'N/A',
                    'Student Name' => $student?->fullName ?? 'Unknown',
                    term('class') => trim(($session?->schoolClass?->name ?? '') . ' ' . ($session?->section?->name ?? '')),
                    'Fee Group' => $item->studentFee?->feeGroup?->name ?? 'N/A',
                    'Payment Mode' => $item->payment_mode,
                    'Bank Account' => $item->schoolBankAccount?->account_name ?? 'Cash',
                    'Amount' => $item->amount,
                    'Collected By' => $item->collectedBy?->name ?? 'System / Online',
                    'Collection Time' => $item->created_at?->format('Y-m-d H:i:s') ?? '',
                ];
            });

            return (new FastExcel($dataForExcel))->download('collector-wise-report-' . now()->format('Y-m-d') . '.xlsx');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export collector wise report Excel.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the Excel report. Please try again.');
        }
    }
}
