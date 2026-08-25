<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Fees;

use App\Http\Controllers\Controller;
use App\Models\FeeDeposit;
use App\Models\FeeDiscount;
use App\Models\FeeGroup;
use App\Models\FeeType;
use App\Models\OnlinePaymentRecord;
use App\Models\SchoolBankAccount;
use App\Models\StudentFee;
use App\Models\StudentFeeItem;
use App\Models\StudentSession;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

use App\Models\DepositItem;
class FeesDashboardController extends Controller
{
    public function index(): View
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
            $currentSessionId = app(\App\Services\Academic\AcademicYearService::class)->currentId();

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
                    'icon'  => match (strtolower($d->payment_mode ?? '')) {
                        'cash'                     => 'fas fa-money-bill-wave text-success',
                        'card / pos', 'card', 'pos' => 'fas fa-credit-card text-primary',
                        'qr / upi', 'upi'           => 'fas fa-qrcode text-info',
                        'cheque'                    => 'fas fa-file-invoice text-warning',
                        'bank transfer'             => 'fas fa-university text-indigo',
                        default                     => 'fas fa-hand-holding-usd text-success',
                    },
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
            \Illuminate\Support\Facades\Log::error('Fees Dashboard Error: ' . $e->getMessage());
            session()->flash('error', 'Unable to load all dashboard metrics. Please try again later.');
        }


        return view('school.fees.dashboard', compact(
            'totalAssigned',
            'totalCollected',
            'totalDiscount',
            'totalFine',
            'totalDue',
            'collectedToday',
            'collectedThisMonth',
            'newAssignmentsThisMonth',
            'paymentModeBreakdown',
            'trendLabels',
            'trendAmounts',
            'classDueBreakdown',
            'recentPayments',
            'feeGroupsCount',
            'feeTypesCount',
            'discountsCount',
            'bankAccountsCount',
            'pendingOnlinePayments',
            'overdueStudents',
            'topDefaulters',
            'feeTypeCollection',
            'cashierSummary',
            'upcomingDues'
        ));
    }

    /**
     * In-app "Module Guide" — explains the Fees & Finance workflow.
     */
    public function guide(): View
    {
        return view('school.fees.guide');
    }
}
