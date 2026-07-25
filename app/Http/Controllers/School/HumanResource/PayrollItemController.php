<?php

namespace App\Http\Controllers\School\HumanResource;

use App\Http\Controllers\Controller;
use App\Models\PayrollItem;
use App\Models\StaffAttendance;
use App\Models\StaffLoan;
use App\Models\StaffLoanRepayment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use NumberToWords\NumberToWords;

class PayrollItemController extends Controller
{
    /**
     * Display a single, detailed payslip for printing.
     */
    public function show(PayrollItem $payrollItem)
    {
        $payrollItem->load(['staff.user', 'staff.school', 'payroll']);

        // N4: Null safety for missing payroll relation
        if (!$payrollItem->payroll) {
            return redirect()->back()->with('error', 'The parent payroll master record for this payslip could not be found.');
        }

        $month = Carbon::parse($payrollItem->payroll->month)->month;
        $year = $payrollItem->payroll->year;

        // Use stored working-day breakdown if available (Phase 3), fallback for old payrolls
        $totalWorkingDays = $payrollItem->total_working_days
            ?? Carbon::create($year, $month)->daysInMonth;
        $presentDays = $payrollItem->days_worked;
        $absentDays = max(0, $totalWorkingDays - $presentDays);

        $attendanceSummary = [
            'total_days'   => $totalWorkingDays,
            'present'      => $presentDays,
            'absent'       => $absentDays,
            'holidays'     => $payrollItem->total_holidays ?? 0,
            'weekly_offs'  => $payrollItem->total_weekly_offs ?? 0,
            'calendar_days' => $payrollItem->total_days_in_month,
        ];
        
        // =========================================================================
        // START: THE FIX
        // Replaced the problematic currency transformer with a robust manual method.
        // =========================================================================
        $numberToWords = new NumberToWords();
        $numberTransformer = $numberToWords->getNumberTransformer('en'); // Use the generic number transformer
        // N2: Null guard — staff or school may be null if deleted after payroll generation
        $school = optional($payrollItem->staff)->school;

        // Separate the whole number (e.g., rupees) and the fractional part (e.g., paise)
        $amount = $payrollItem->net_salary;
        $wholeNumberPart = floor($amount);
        $fractionalPart = round(($amount - $wholeNumberPart) * 100);

        $words = [];
        if ($wholeNumberPart > 0) {
            // Handle currency-specific wording for INR
            if (strtoupper($school->currency_code) === 'INR') {
                $words[] = $numberTransformer->toWords($wholeNumberPart) . ' Rupees';
            } else {
                // Generic fallback for other currencies
                $words[] = $numberTransformer->toWords($wholeNumberPart);
            }
        }
        if ($fractionalPart > 0) {
             if (strtoupper($school->currency_code) === 'INR') {
                $words[] = $numberTransformer->toWords($fractionalPart) . ' Paise';
            } else {
                $words[] = $numberTransformer->toWords($fractionalPart);
            }
        }

        // Combine and capitalize the words
        $amountInWords = Str::title(implode(' and ', $words));
        if (empty($amountInWords)) {
            $amountInWords = 'Zero'; // Handle zero amount case
        }
        // =========================================================================
        // END: THE FIX
        // =========================================================================
        
        return view('school.human-resource.payroll.payslip', compact('payrollItem', 'attendanceSummary', 'amountInWords'));
    }

    /**
     * Show the form for editing an individual payroll item.
     */
    public function edit(PayrollItem $payrollItem)
    {
        if ($payrollItem->status === 'paid') {
            return redirect()->route('school.payroll.show', $payrollItem->payroll_id)
                             ->with('error', 'Cannot edit a salary that has already been paid.');
        }
        $payrollItem->load('staff.user', 'payroll');

        // N5: Null safety for missing payroll relation in edit mode
        if (!$payrollItem->payroll) {
            return redirect()->route('school.dashboard')->with('error', 'The parent payroll master record for this payslip could not be found.');
        }

        $month = Carbon::parse($payrollItem->payroll->month)->month;
        $year = $payrollItem->payroll->year;
        $staffId = $payrollItem->staff_id;

        $totalWorkingDays = $payrollItem->total_working_days
            ?? Carbon::create($year, $month)->daysInMonth;
        
        $presentCount = StaffAttendance::where('staff_id', $staffId)
            ->whereYear('attendance_date', $year)->whereMonth('attendance_date', $month)
            ->where('status', 'Present')->count();

        $halfDayCount = StaffAttendance::where('staff_id', $staffId)
            ->whereYear('attendance_date', $year)->whereMonth('attendance_date', $month)
            ->where('status', 'Half Day')->count();

        $absentCount = StaffAttendance::where('staff_id', $staffId)
            ->whereYear('attendance_date', $year)->whereMonth('attendance_date', $month)
            ->where('status', 'Absent')->count();

        $lateCount = StaffAttendance::where('staff_id', $staffId)
            ->whereYear('attendance_date', $year)->whereMonth('attendance_date', $month)
            ->where('status', 'Late')->count();

        $attendanceSummary = [
            'total_days'    => $totalWorkingDays,
            'present'       => $presentCount,
            'half_day'      => $halfDayCount,
            'absent'        => $absentCount,
            'late'          => $lateCount,
            'payable'       => $payrollItem->days_worked,
            'holidays'      => $payrollItem->total_holidays ?? 0,
            'weekly_offs'   => $payrollItem->total_weekly_offs ?? 0,
            'calendar_days' => $payrollItem->total_days_in_month,
        ];

        return view('school.human-resource.payroll.edit', compact('payrollItem', 'attendanceSummary'));
    }

    /**
     * Update the specified payroll item in storage.
     */
    public function update(Request $request, PayrollItem $payrollItem)
    {
        if ($payrollItem->status === 'paid') {
            return redirect()->route('school.payroll.show', $payrollItem->payroll_id)
                             ->with('error', 'Cannot update a salary that has already been paid.');
        }

        $new_earnings = [];
        if ($request->has('earnings_name')) {
            foreach ($request->earnings_name as $index => $name) {
                if (!empty($name) && isset($request->earnings_amount[$index])) {
                    $new_earnings[$name] = (float) $request->earnings_amount[$index];
                }
            }
        }
        
        $new_deductions = [];
        if ($request->has('deductions_name')) {
            foreach ($request->deductions_name as $index => $name) {
                if (!empty($name) && isset($request->deductions_amount[$index])) {
                    $new_deductions[$name] = (float) $request->deductions_amount[$index];
                }
            }
        }

        $originalEarnings = $payrollItem->earnings;
        $originalDeductions = $payrollItem->deductions;

        $totalEarnings = $payrollItem->total_earnings + array_sum($new_earnings);
        $totalDeductions = $payrollItem->total_deductions + array_sum($new_deductions);
        // E6: Ensure net salary never goes negative
        $netSalary = max(0, $totalEarnings - $totalDeductions);
        
        $payrollItem->update([
            'earnings'         => array_merge($originalEarnings, $new_earnings),
            'deductions'       => array_merge($originalDeductions, $new_deductions),
            'total_earnings'   => $totalEarnings,
            'total_deductions' => $totalDeductions,
            'net_salary'       => $netSalary,
        ]);

        // N3: Null safety for staff->user->name
        $staff = $payrollItem->staff;
        $staffName = $staff && $staff->user ? $staff->user->name : 'Staff';
        
        return redirect()->route('school.payroll.show', $payrollItem->payroll_id)
                         ->with('success', "{$staffName}'s salary has been updated successfully.");
    }

    /**
     * Mark a payslip as paid.
     */
    /**
     * Mark a payslip as paid.
     */
    public function markAsPaid(Request $request, PayrollItem $payrollItem)
    {
        $request->validate(['payment_date' => 'required|date']);

        if ($payrollItem->status === 'paid') {
            return redirect()->back()->with('error', 'This salary has already been paid.');
        }

        try {
            DB::transaction(function () use ($request, $payrollItem) {
                // If there's an EMI loan deduction, record it
                if ($payrollItem->loan_emi_deduction > 0.00) {
                    $activeLoan = StaffLoan::where('staff_id', $payrollItem->staff_id)
                        ->where('status', 'active')
                        ->first();

                    if ($activeLoan) {
                        $deductionAmount = (float) $payrollItem->loan_emi_deduction;
                        $newBalance = max(0.00, (float) $activeLoan->remaining_balance - $deductionAmount);

                        // Create repayment record
                        StaffLoanRepayment::create([
                            'school_id' => $payrollItem->school_id,
                            'staff_loan_id' => $activeLoan->id,
                            'payroll_item_id' => $payrollItem->id,
                            'amount_paid' => $deductionAmount,
                            'payment_date' => $request->payment_date,
                            'payment_method' => 'payroll_deduction',
                            'remarks' => 'Deducted via Payroll Item ID ' . $payrollItem->id,
                        ]);

                        // Update loan balance and status
                        $activeLoan->update([
                            'remaining_balance' => $newBalance,
                            'status' => $newBalance <= 0.00 ? 'fully_paid' : 'active',
                            'closed_at' => $newBalance <= 0.00 ? Carbon::now() : null,
                        ]);
                    }
                }

                $payrollItem->update([
                    'status' => 'paid',
                    'payment_date' => $request->payment_date,
                ]);
            });
        } catch (\Exception $e) {
            \Log::error('Paying salary and deducting loan EMI failed: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Disbursement failed. Please try again.');
        }

        return redirect()->back()->with('success', 'Salary marked as paid and loan EMI deducted successfully.');
    }

    /**
     * Download the payslip as a PDF.
     */
    public function downloadPdf(PayrollItem $payrollItem)
    {
        $payrollItem->load(['staff.user', 'staff.school', 'payroll']);

        if (!$payrollItem->payroll) {
            return redirect()->back()->with('error', 'The parent payroll master record for this payslip could not be found.');
        }

        $month = Carbon::parse($payrollItem->payroll->month)->month;
        $year = $payrollItem->payroll->year;

        $totalWorkingDays = $payrollItem->total_working_days
            ?? Carbon::create($year, $month)->daysInMonth;
        $presentDays = $payrollItem->days_worked;
        $absentDays = max(0, $totalWorkingDays - $presentDays);

        $attendanceSummary = [
            'total_days'   => $totalWorkingDays,
            'present'      => $presentDays,
            'absent'       => $absentDays,
            'holidays'     => $payrollItem->total_holidays ?? 0,
            'weekly_offs'  => $payrollItem->total_weekly_offs ?? 0,
            'calendar_days' => $payrollItem->total_days_in_month,
        ];
        
        $numberToWords = new NumberToWords();
        $numberTransformer = $numberToWords->getNumberTransformer('en');
        $school = optional($payrollItem->staff)->school;

        $amount = $payrollItem->net_salary;
        $wholeNumberPart = floor($amount);
        $fractionalPart = round(($amount - $wholeNumberPart) * 100);

        $words = [];
        if ($wholeNumberPart > 0) {
            if ($school && strtoupper($school->currency_code) === 'INR') {
                $words[] = $numberTransformer->toWords($wholeNumberPart) . ' Rupees';
            } else {
                $words[] = $numberTransformer->toWords($wholeNumberPart);
            }
        }
        if ($fractionalPart > 0) {
             if ($school && strtoupper($school->currency_code) === 'INR') {
                $words[] = $numberTransformer->toWords($fractionalPart) . ' Paise';
            } else {
                $words[] = $numberTransformer->toWords($fractionalPart);
            }
        }

        $amountInWords = Str::title(implode(' and ', $words));
        if (empty($amountInWords)) {
            $amountInWords = 'Zero';
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('school.human-resource.payroll.payslip_pdf', compact('payrollItem', 'attendanceSummary', 'amountInWords'));
        
        return $pdf->download("Payslip_{$payrollItem->staff->user->name}_{$payrollItem->payroll->month}_{$payrollItem->payroll->year}.pdf");
    }
}