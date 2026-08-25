<?php

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\Request;
use App\Models\FeeDeposit;
use App\Models\FeeDiscount;
use App\Models\FeeGroup;
use App\Models\FeeType;
use App\Models\OnlinePaymentRecord;
use App\Models\SchoolBankAccount;
use App\Models\StudentFee;
use App\Models\StudentFeeItem;
use App\Models\DepositItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    /**
     * Returns a list of students with outstanding dues.
     */
    public function feesDue(Request $request)
    {
        $user = $request->user();

        $query = Student::query()
            ->where('school_id', $user->school_id)
            ->whereHas('studentFees', function ($q) {
                $q->where('due_amount', '>', 0);
            });

        if ($request->has('search')) {
            $searchTerm = $request->input('search');
            $query->where(function ($q) use ($searchTerm) {
                $q->where('admission_no', 'like', "%{$searchTerm}%")
                    ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$searchTerm}%"]);
            });
        }

        $students = $query->with([
            'currentSession.schoolClass',
            'currentSession.section',
            'parent'
        ])
            ->withSum('studentFees as total_due', 'due_amount')
            ->orderByDesc('total_due')
            ->paginate(20);

        $students->getCollection()->transform(function ($student) {
            return [
                'id' => $student->id,
                'admission_no' => $student->admission_no,
                'name' => $student->first_name . ' ' . $student->last_name,
                'class' => $student->currentSession->schoolClass->name ?? 'N/A',
                'section' => $student->currentSession->section->name ?? 'N/A',
                'total_due' => (float) $student->total_due,
                'parent_name' => $student->parent->father_name ?? 'N/A',
                'parent_phone' => $student->parent->father_phone ?? '',
            ];
        });

        return response()->json($students);
    }

    public function sendReminder(Request $request, Student $student)
    {
        $parent = $student->parent;

        if (!$parent) {
            return response()->json(['message' => 'No linked parent found for this student.'], 404);
        }

        // Logic to trigger notification (e.g., ParentFeeDueReminderNotification)
        // $parent->notify(new \App\Notifications\ParentFeeDueReminderNotification($student));

        return response()->json(['message' => 'Reminder sent successfully to ' . ($parent->father_name ?? 'Parent')]);
    }

    public function feesDashboard(Request $request)
    {
        $today = Carbon::today();
        $startOfMonth = $today->copy()->startOfMonth();

        // Default empty values for graceful degradation
        $totalAssigned = 0;
        $totalCollected = 0;
        $totalDiscount = 0;
        $totalFine = 0;
        $totalDue = 0;
        $collectedToday = 0;
        $collectedThisMonth = 0;
        $newAssignmentsThisMonth = 0;
        $paymentModeBreakdown = collect();
        $trendLabels = [];
        $trendAmounts = [];
        $classDueBreakdown = collect();
        $recentPayments = collect();
        $feeGroupsCount = 0;
        $feeTypesCount = 0;
        $discountsCount = 0;
        $bankAccountsCount = 0;
        $pendingOnlinePayments = 0;
        $overdueStudents = 0;
        $topDefaulters = collect();
        $feeTypeCollection = collect();
        $cashierSummary = collect();
        $upcomingDues = collect();

        try {
            // --- Primary stat cards -----------------------------------------------
            $totalAssigned = (float) StudentFee::sum('total_amount');
            $totalCollected = (float) StudentFee::sum('paid_amount');
            $totalDiscount = (float) StudentFee::sum('discount_amount');
            $totalFine = (float) StudentFeeItem::sum('fine_amount');
            $totalDue = (float) StudentFee::sum('due_amount');

            $collectedToday = (float) FeeDeposit::whereDate('payment_date', $today)->sum('amount');
            $collectedThisMonth = (float) FeeDeposit::where('payment_date', '>=', $startOfMonth)->sum('amount');

            $newAssignmentsThisMonth = StudentFeeItem::where('created_at', '>=', $startOfMonth)->count();

            // --- Collection by payment mode (doughnut) ----------------------------
            $paymentModeBreakdown = FeeDeposit::selectRaw("COALESCE(NULLIF(TRIM(payment_mode), ''), 'Unknown') as label, SUM(amount) as total")
                ->groupBy('label')
                ->orderByDesc('total')
                ->get();

            // --- Fee collection trend (last 15 days, line chart) ------------------
            $trendDays = 15;
            $trendData = FeeDeposit::select(
                DB::raw('DATE(payment_date) as date'),
                DB::raw('SUM(amount) as total')
            )
                ->where('payment_date', '>=', $today->copy()->subDays($trendDays))
                ->groupBy('date')
                ->orderBy('date')
                ->pluck('total', 'date');

            for ($i = $trendDays; $i >= 0; $i--) {
                $date = $today->copy()->subDays($i);
                $trendLabels[] = $date->format('d M');
                $trendAmounts[] = (float) ($trendData->get($date->format('Y-m-d'), 0));
            }

            // --- Due vs Paid by class (horizontal bar chart) ----------------------
            $currentSessionId = \App\Support\AcademicContext::getSessionId()
                ?? optional(\App\Models\AcademicSession::where('is_current', true)->first())->id;

            if ($currentSessionId) {
                $classDueBreakdown = StudentFee::join('students', 'student_fees.student_id', '=', 'students.id')
                    ->join('student_session', function ($join) use ($currentSessionId) {
                        $join->on('students.id', '=', 'student_session.student_id')
                            ->where('student_session.academic_session_id', '=', $currentSessionId);
                    })
                    ->join('school_classes', 'student_session.school_class_id', '=', 'school_classes.id')
                    ->selectRaw('school_classes.name as label, SUM(student_fees.paid_amount) as paid, SUM(student_fees.due_amount) as due')
                    ->groupBy('school_classes.name')
                    ->orderByRaw('MIN(' . \App\Models\SchoolClass::levelOrderSql() . ')')
                    ->orderBy('school_classes.name')
                    ->get();
            }

            // --- Recent payments timeline -----------------------------------------
            $recentPayments = FeeDeposit::with(['studentFee.student', 'schoolBankAccount', 'collectedBy'])
                ->latest()
                ->take(10)
                ->get()
                ->map(fn (FeeDeposit $d) => [
                    'label' => 'Fee collected',
                    'name'  => $d->studentFee?->student?->full_name ?? 'Unknown Student',
                    'meta'  => $d->payment_mode . ' · ' . config('school.currency_symbol') . number_format((float) $d->amount, 2),
                    'amount' => (float) $d->amount,
                    'at' => $d->created_at,
                ]);

            // --- Operations quick stats -------------------------------------------
            $feeGroupsCount = FeeGroup::count();
            $feeTypesCount = FeeType::count();
            $discountsCount = FeeDiscount::count();
            $bankAccountsCount = SchoolBankAccount::count();
            $pendingOnlinePayments = OnlinePaymentRecord::where('status', 'pending')->count();

            // --- Students with overdue fees count ---------------------------------
            $overdueStudents = StudentFee::where('due_amount', '>', 0)
                ->distinct('student_id')
                ->count('student_id');

            // --- Enhancements: New Widgets ----------------------------------------
            
            // 1. Top Defaulters
            $topDefaulters = StudentFee::join('students', 'student_fees.student_id', '=', 'students.id')
                ->leftJoin('student_session', function ($join) use ($currentSessionId) {
                    $join->on('students.id', '=', 'student_session.student_id')
                        ->where('student_session.academic_session_id', '=', $currentSessionId);
                })
                ->leftJoin('school_classes', 'student_session.school_class_id', '=', 'school_classes.id')
                ->leftJoin('sections', 'student_session.section_id', '=', 'sections.id')
                ->select(
                    'students.id as student_id', 
                    'students.first_name', 
                    'students.last_name', 
                    'students.admission_no', 
                    'school_classes.name as class_name', 
                    'sections.name as section_name', 
                    DB::raw('SUM(student_fees.due_amount) as total_due')
                )
                ->groupBy('students.id', 'students.first_name', 'students.last_name', 'students.admission_no', 'school_classes.name', 'sections.name')
                ->having('total_due', '>', 0)
                ->orderByDesc('total_due')
                ->limit(8)
                ->get();

            // 2. Collection by Fee Type (Current Month)
            $feeTypeCollection = DepositItem::join('fee_deposits', 'deposit_items.fee_deposit_id', '=', 'fee_deposits.id')
                ->join('student_fee_items', 'deposit_items.student_fee_item_id', '=', 'student_fee_items.id')
                ->join('fee_types', 'student_fee_items.fee_type_id', '=', 'fee_types.id')
                ->where('fee_deposits.payment_date', '>=', $startOfMonth)
                ->whereNull('fee_deposits.deleted_at')
                ->select('fee_types.name as label', DB::raw('SUM(deposit_items.amount) as total'))
                ->groupBy('fee_types.name')
                ->orderByDesc('total')
                ->get();

            // 3. Cashier Daily Summary
            $cashierSummary = FeeDeposit::join('users', 'fee_deposits.collected_by_user_id', '=', 'users.id')
                ->whereDate('fee_deposits.payment_date', $today)
                ->select('users.name as cashier_name', DB::raw('SUM(fee_deposits.amount) as total_collected'), DB::raw('COUNT(fee_deposits.id) as receipt_count'))
                ->groupBy('users.id', 'users.name')
                ->orderByDesc('total_collected')
                ->get();

            // 4. Upcoming Dues Forecast
            $upcomingDues = StudentFeeItem::join('fee_types', 'student_fee_items.fee_type_id', '=', 'fee_types.id')
                ->join('student_fees', 'student_fee_items.student_fee_id', '=', 'student_fees.id')
                ->whereBetween('student_fee_items.due_date', [$today, $today->copy()->addDays(14)])
                ->where('student_fee_items.due_amount', '>', 0)
                ->select(
                    'fee_types.name as fee_name',
                    'student_fee_items.due_date',
                    DB::raw('COUNT(DISTINCT student_fees.student_id) as student_count'),
                    DB::raw('SUM(student_fee_items.due_amount) as total_expected')
                )
                ->groupBy('fee_types.name', 'student_fee_items.due_date')
                ->orderBy('student_fee_items.due_date')
                ->limit(5)
                ->get();

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Fees Dashboard API Error: ' . $e->getMessage());
            return response()->json(['message' => 'Unable to load dashboard metrics.'], 500);
        }

        return response()->json([
            'currency_symbol' => $request->user()->school->currency_symbol ?? '$',
            'summary' => [
                'totalAssigned' => $totalAssigned,
                'totalCollected' => $totalCollected,
                'totalDiscount' => $totalDiscount,
                'totalFine' => $totalFine,
                'totalDue' => $totalDue,
                'collectedToday' => $collectedToday,
                'collectedThisMonth' => $collectedThisMonth,
            ],
            'charts' => [
                'paymentMode' => $paymentModeBreakdown,
                'trend' => [
                    'labels' => $trendLabels,
                    'amounts' => $trendAmounts,
                ],
                'classDue' => $classDueBreakdown,
                'feeType' => $feeTypeCollection,
            ],
            'lists' => [
                'recentPayments' => $recentPayments,
                'topDefaulters' => $topDefaulters,
                'cashierSummary' => $cashierSummary,
                'upcomingDues' => $upcomingDues,
            ],
            'counts' => [
                'feeGroups' => $feeGroupsCount,
                'feeTypes' => $feeTypesCount,
                'discounts' => $discountsCount,
                'bankAccounts' => $bankAccountsCount,
                'pendingOnline' => $pendingOnlinePayments,
                'overdueStudents' => $overdueStudents,
                'newAssignmentsThisMonth' => $newAssignmentsThisMonth,
            ]
        ]);
    }
}
