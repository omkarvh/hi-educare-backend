<?php

namespace App\Http\Controllers\School\HumanResource;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\LeaveRequest;
use App\Models\Payroll;
use App\Models\School;
use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\StaffLoan;
use App\Services\WorkingDayCalculator;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PayrollController extends Controller
{
    private WorkingDayCalculator $workingDayCalculator;

    public function __construct(WorkingDayCalculator $workingDayCalculator)
    {
        $this->workingDayCalculator = $workingDayCalculator;
    }

    /**
     * Display a list of all generated payrolls.
     */
    public function index()
    {
        $payrolls = Payroll::latest()->get();
        return view('school.human-resource.payroll.index', compact('payrolls'));
    }

    /**
     * Working-day breakdown for a month, shown before payroll is generated so
     * the admin can spot a holiday that was mis-filed as an Event (which does
     * not give staff the day off) while it is still correctable.
     */
    public function preview(Request $request)
    {
        $request->validate([
            'month' => 'required|string',
            'year'  => 'required|numeric|min:2000|max:2100',
        ]);

        $monthNumber = Carbon::parse('1 ' . $request->month)->month;
        $startDate = Carbon::create((int) $request->year, $monthNumber, 1)->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();

        $school = School::withoutGlobalScopes()->findOrFail(Auth::user()->school_id);
        $breakdown = $this->workingDayCalculator->calculate($school, $startDate, $endDate);

        // Name the holidays so the admin can see exactly what was counted.
        $holidayNames = Event::where('school_id', $school->id)
            ->where('type', 'holiday')
            ->whereIn('applies_to', ['all', 'staff_only'])
            ->where('start_date', '<=', $endDate)
            ->where('end_date', '>=', $startDate)
            ->orderBy('start_date')
            ->get()
            ->map(fn ($h) => [
                'title' => $h->title,
                'dates' => Carbon::parse($h->start_date)->format('d M')
                    . (Carbon::parse($h->start_date)->isSameDay(Carbon::parse($h->end_date))
                        ? ''
                        : ' – ' . Carbon::parse($h->end_date)->format('d M')),
            ])
            ->values();

        return response()->json([
            'already_generated' => Payroll::where('month', $request->month)
                ->where('year', $request->year)->exists(),
            'total_days'   => $breakdown['total_days_in_month'],
            'weekly_offs'  => $breakdown['weekly_offs'],
            'holidays'     => $breakdown['holidays'],
            'working_days' => $breakdown['working_days'],
            'holiday_list' => $holidayNames,
        ]);
    }

    /**
     * Generate a new payroll for a specific month and year.
     */
    public function generate(Request $request)
    {
        $request->validate(['month' => 'required|string', 'year' => 'required|numeric']);
        $monthName = $request->month;
        $year = $request->year;

        // --- Date Setup ---
        $monthNumber = Carbon::parse("1 $monthName")->month;
        $startDate = Carbon::create($year, $monthNumber, 1)->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();
        $totalDaysInMonth = $startDate->daysInMonth;

        // --- Pre-flight Checks ---
        if (Payroll::where('month', $monthName)->where('year', $year)->exists()) {
            return redirect()->back()->with('error', "Payroll for $monthName $year has already been generated.");
        }
        $staffWithSalaries = Staff::whereHas('salary')->with('salary')->get();
        if ($staffWithSalaries->isEmpty()) {
            return redirect()->back()->with('error', "No staff members with salary structures found.");
        }

        // --- Working Day Calculation (Phase 3: Holiday-Aware) ---
        $school = School::withoutGlobalScopes()->findOrFail(Auth::user()->school_id);
        $workingDayBreakdown = $this->workingDayCalculator->calculate($school, $startDate, $endDate);
        $totalWorkingDays = $workingDayBreakdown['working_days'];
        $totalHolidays = $workingDayBreakdown['holidays'];
        $totalWeeklyOffs = $workingDayBreakdown['weekly_offs'];

        // Lookup of every non-working date, used to stop paid leave from
        // consuming days the staff member was never expected to work.
        $nonWorkingDates = array_flip(array_merge(
            $workingDayBreakdown['holiday_dates'],
            $workingDayBreakdown['weekly_off_dates']
        ));

        try {
        DB::transaction(function () use (
            $monthName, $year, $startDate, $endDate, $totalDaysInMonth,
            $totalWorkingDays, $totalHolidays, $totalWeeklyOffs, $staffWithSalaries,
            $nonWorkingDates
        ) {
            $payroll = Payroll::create(['month' => $monthName, 'year' => $year]);

            foreach ($staffWithSalaries as $staff) {
                $salary = $staff->salary;

                // 1. Count days of confirmed presence. A Half Day is paid at 0.5,
                //    so full days and half days are tallied separately.
                $attendanceTally = StaffAttendance::where('staff_id', $staff->id)
                    ->whereBetween('attendance_date', [$startDate, $endDate])
                    ->whereIn('status', ['Present', 'Late', 'Half Day'])
                    ->selectRaw("
                        SUM(CASE WHEN status = 'Half Day' THEN 1 ELSE 0 END) AS half_days,
                        SUM(CASE WHEN status <> 'Half Day' THEN 1 ELSE 0 END) AS full_days
                    ")
                    ->first();

                $presentDays = (float) ($attendanceTally->full_days ?? 0)
                    + ((float) ($attendanceTally->half_days ?? 0) * 0.5);

                // 2. Count approved PAID leave days that fall within the payroll month.
                $paidLeaveDays = 0;
                $approvedLeaves = LeaveRequest::where('staff_id', $staff->id)
                    ->where('status', 'approved')->with('leaveType')
                    ->where(function ($query) use ($startDate, $endDate) {
                        $query->whereBetween('start_date', [$startDate, $endDate])
                              ->orWhereBetween('end_date', [$startDate, $endDate]);
                    })->get();

                foreach ($approvedLeaves as $leave) {
                    // E7: Guard against null leaveType (e.g., if leave type was deleted)
                    if ($leave->leaveType && $leave->leaveType->is_paid) {
                        $start = Carbon::parse($leave->start_date)->max($startDate);
                        $end = Carbon::parse($leave->end_date)->min($endDate);

                        // Only working days count. A leave spanning a holiday or a
                        // weekly off must not consume those days — the staff member
                        // was already off, and paid, on them.
                        foreach (CarbonPeriod::create($start, $end) as $day) {
                            if (!isset($nonWorkingDates[$day->format('Y-m-d')])) {
                                $paidLeaveDays++;
                            }
                        }
                    }
                }
                
                // 3. Total payable days — capped at working days (not calendar days).
                //    Holidays and weekly offs are NOT counted against the employee.
                $payableDays = min($presentDays + $paidLeaveDays, $totalWorkingDays);
                $nonPayableDays = max(0, $totalWorkingDays - $payableDays);

                // 4. Calculate pro-rata earnings based on working days (not calendar days).
                //    This is the key fix: dividing by working days instead of total days.
                $perDayBasic = $totalWorkingDays > 0
                    ? $salary->basic_salary / $totalWorkingDays
                    : 0;
                $earnedBasic = $payableDays * $perDayBasic;

                $earnedAllowances = collect($salary->earnings)->map(function ($amount) use ($totalWorkingDays, $payableDays) {
                    $perDayAmount = $totalWorkingDays > 0 ? $amount / $totalWorkingDays : 0;
                    return $payableDays * $perDayAmount;
                });
                
                $totalEarnings = $earnedBasic + $earnedAllowances->sum();

                // 5. Calculate statutory deductions: PF, ESI, PT, and TDS
                $pfDeduction = 0.00;
                if ($salary->enable_pf) {
                    // PF is calculated on Basic Salary + DA (case-insensitive search in earnings)
                    $daAmount = 0.00;
                    if ($salary->earnings) {
                        foreach ($salary->earnings as $eName => $eAmt) {
                            if (in_array(strtolower($eName), ['da', 'dearness allowance'])) {
                                $daAmount = (float)$eAmt;
                                break;
                            }
                        }
                    }
                    $pfBasis = $earnedBasic + $daAmount; // Pro-rated basis
                    // Standard statutory EPFO ceiling cap of ₹15,000 for calculation basis
                    $pfBasis = min($pfBasis, 15000.00);
                    $pfDeduction = $pfBasis * ((float)$salary->pf_rate_percentage / 100.00);
                }

                $esiDeduction = 0.00;
                if ($salary->enable_esi) {
                    // ESI eligibility gross ceiling is ₹21,000 monthly gross salary.
                    if ($totalEarnings <= 21000.00) {
                        $esiDeduction = $totalEarnings * ((float)$salary->esi_rate_percentage / 100.00);
                    }
                }

                $ptDeduction = 0.00;
                if ($salary->enable_pt) {
                    $ptState = $salary->pt_state ?? 'Maharashtra';
                    $gender = strtolower($staff->gender ?? 'male');
                    
                    switch (strtolower($ptState)) {
                        case 'maharashtra':
                            if ($gender === 'female' && $totalEarnings <= 25000.00) {
                                $ptDeduction = 0.00; // Women earning <= 25k are exempt in Maharashtra
                            } elseif ($totalEarnings <= 7500.00) {
                                $ptDeduction = 0.00;
                            } elseif ($totalEarnings <= 10000.00) {
                                $ptDeduction = 175.00;
                            } else {
                                // Standard ₹200 (except February which is ₹300)
                                $ptDeduction = ($monthName === 'February') ? 300.00 : 200.00;
                            }
                            break;
                        case 'karnataka':
                            $ptDeduction = ($totalEarnings > 25000.00) ? 200.00 : 0.00;
                            break;
                        case 'telangana':
                        case 'andhra_pradesh':
                            if ($totalEarnings <= 15000.00) {
                                $ptDeduction = 0.00;
                            } elseif ($totalEarnings <= 20000.00) {
                                $ptDeduction = 150.00;
                            } else {
                                $ptDeduction = 200.00;
                            }
                            break;
                        case 'west_bengal':
                            if ($totalEarnings <= 10000.00) {
                                $ptDeduction = 0.00;
                            } elseif ($totalEarnings <= 15000.00) {
                                $ptDeduction = 110.00;
                            } elseif ($totalEarnings <= 25000.00) {
                                $ptDeduction = 130.00;
                            } elseif ($totalEarnings <= 40000.00) {
                                $ptDeduction = 150.00;
                            } else {
                                $ptDeduction = 200.00;
                            }
                            break;
                        case 'gujarat':
                            $ptDeduction = ($totalEarnings > 12000.00) ? 200.00 : 0.00;
                            break;
                        case 'madhya_pradesh':
                            if ($totalEarnings <= 18750.00) {
                                $ptDeduction = 0.00;
                            } elseif ($totalEarnings <= 25000.00) {
                                $ptDeduction = 125.00;
                            } else {
                                $ptDeduction = ($monthName === 'March') ? 212.00 : 208.00;
                            }
                            break;
                        case 'custom':
                        default:
                            $ptDeduction = (float) ($salary->pt_amount ?? 0.00);
                            break;
                    }
                }

                $tdsDeduction = 0.00;
                if ($salary->enable_tds) {
                    $tdsDeduction = (float)$salary->tds_deduction_amount;
                }

                // 6. Calculate total fixed deductions and active loan EMI
                $activeLoan = StaffLoan::where('staff_id', $staff->id)
                    ->where('status', 'active')
                    ->first();

                $loanEmi = 0.00;
                if ($activeLoan) {
                    $loanEmi = min((float) $activeLoan->monthly_emi, (float) $activeLoan->remaining_balance);
                    // Statutory cap: maximum EMI cannot exceed 50% of the employee's basic salary
                    $maxAllowedEmi = (float) $salary->basic_salary * 0.50;
                    if ($loanEmi > $maxAllowedEmi) {
                        $loanEmi = $maxAllowedEmi;
                    }
                }

                $totalDeductions = collect($salary->deductions)->sum() + $loanEmi + $pfDeduction + $esiDeduction + $ptDeduction + $tdsDeduction;
                
                // This is for display purposes only on the payslip.
                $attendanceDeduction = $nonPayableDays * $perDayBasic;

                // 7. Calculate final net salary, ensuring it never goes below zero.
                $netSalary = max(0, $totalEarnings - $totalDeductions);

                $payroll->items()->create([
                    'staff_id'             => $staff->id,
                    'basic_salary'         => $salary->basic_salary,
                    'total_days_in_month'  => $totalDaysInMonth,
                    'total_working_days'   => $totalWorkingDays,
                    'total_holidays'       => $totalHolidays,
                    'total_weekly_offs'    => $totalWeeklyOffs,
                    'days_worked'          => $payableDays,
                    'earnings'             => $salary->earnings,      
                    'deductions'           => $salary->deductions,    
                    'attendance_deduction' => $attendanceDeduction,
                    'loan_emi_deduction'   => $loanEmi,
                    'pf_deduction'         => $pfDeduction,
                    'esi_deduction'        => $esiDeduction,
                    'pt_deduction'         => $ptDeduction,
                    'tds_deduction'        => $tdsDeduction,
                    'total_earnings'       => $totalEarnings,          
                    'total_deductions'     => $totalDeductions,      
                    'net_salary'           => $netSalary,
                    'status'               => 'unpaid',
                ]);
            }
        });
        } catch (\Exception $e) {
            \Log::error('Payroll generation failed: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Payroll generation failed. Please check the data and try again.');
        }

        return redirect()->route('school.payroll.index')->with('success', "Payroll for $monthName $year generated successfully.");
    }

    /**
     * Display the details of a specific payroll run.
     */
    public function show(Payroll $payroll)
    {
        $payroll->load('items.staff.user');
        return view('school.human-resource.payroll.show', compact('payroll'));
    }
}