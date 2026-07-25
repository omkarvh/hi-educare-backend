<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\HumanResource;

use App\Http\Controllers\Controller;
use App\Models\StaffLoan;
use App\Models\StaffLoanRepayment;
use App\Models\Staff;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StaffLoanController extends Controller
{
    /**
     * Display a listing of loans.
     * Accessible by both Staff (their own) and Admins (all staff loans).
     */
    public function index()
    {
        $user = Auth::user();
        
        if ($user->hasRole('school_admin') || $user->can('hr.loans.manage')) {
            // Admin view: fetch all loans in the school
            $loans = StaffLoan::with(['staff.user', 'approvedBy'])
                ->latest()
                ->get();
            return view('school.human-resource.loans.admin_index', compact('loans'));
        } else {
            // Staff view: fetch only their own loans
            $staff = $user->staff;
            if (!$staff) {
                return redirect()->route('school.dashboard')->with('error', 'No staff profile found for your account.');
            }

            $loans = StaffLoan::where('staff_id', $staff->id)
                ->with(['approvedBy', 'repayments'])
                ->latest()
                ->get();
            return view('school.human-resource.loans.staff_index', compact('loans'));
        }
    }

    /**
     * Show loan application form for staff.
     */
    public function create()
    {
        $staff = Auth::user()->staff;
        if (!$staff) {
            return redirect()->route('school.dashboard')->with('error', 'No staff profile found for your account.');
        }

        // H4: Check if employee already has an active loan to prevent double liability
        $activeLoan = StaffLoan::where('staff_id', $staff->id)
            ->whereIn('status', ['pending', 'active'])
            ->first();

        if ($activeLoan) {
            return redirect()->route('school.loans.index')->with('error', 'You already have a pending or active loan. Please close/repay it before applying again.');
        }

        return view('school.human-resource.loans.create', compact('staff'));
    }

    /**
     * Store a new loan application.
     */
    public function store(Request $request)
    {
        $request->validate([
            'loan_amount' => 'required|numeric|min:1',
            'repayment_term_months' => 'required|integer|min:1|max:60',
            'reason' => 'required|string',
        ]);

        $staff = Auth::user()->staff;
        if (!$staff) {
            return redirect()->route('school.dashboard')->with('error', 'No staff profile found for your account.');
        }

        // Prevent double requests
        $activeLoan = StaffLoan::where('staff_id', $staff->id)
            ->whereIn('status', ['pending', 'active'])
            ->first();

        if ($activeLoan) {
            return redirect()->route('school.loans.index')->with('error', 'You already have an outstanding active/pending loan application.');
        }

        $amount = (float) $request->loan_amount;
        $months = (int) $request->repayment_term_months;
        $monthlyEmi = round($amount / $months, 2);

        StaffLoan::create([
            'school_id' => $staff->school_id,
            'staff_id' => $staff->id,
            'loan_amount' => $amount,
            'interest_rate' => 0.00, // Default interest-free short-term advance/loan
            'repayment_term_months' => $months,
            'monthly_emi' => $monthlyEmi,
            'remaining_balance' => $amount,
            'status' => 'pending',
            'reason' => $request->reason,
        ]);

        return redirect()->route('school.loans.index')->with('success', 'Your loan application has been submitted successfully.');
    }

    /**
     * Admin action: Approve a loan.
     */
    public function approve(Request $request, StaffLoan $loan)
    {
        if (!Auth::user()->hasRole('school_admin') && !Auth::user()->can('hr.loans.manage')) {
            abort(403);
        }

        $loan->update([
            'status' => 'active',
            'approved_by' => Auth::id(),
            'disbursed_at' => Carbon::now(),
        ]);

        return redirect()->back()->with('success', 'Loan approved and disbursed successfully.');
    }

    /**
     * Admin action: Reject a loan.
     */
    public function reject(Request $request, StaffLoan $loan)
    {
        if (!Auth::user()->hasRole('school_admin') && !Auth::user()->can('hr.loans.manage')) {
            abort(403);
        }

        $loan->update([
            'status' => 'rejected',
            'approved_by' => Auth::id(),
        ]);

        return redirect()->back()->with('success', 'Loan application rejected.');
    }

    /**
     * Admin action: Foreclose or record a manual repayment (cash/bank transfer).
     */
    public function foreclose(Request $request, StaffLoan $loan)
    {
        if (!Auth::user()->hasRole('school_admin') && !Auth::user()->can('hr.loans.manage')) {
            abort(403);
        }

        $request->validate([
            'amount_paid' => 'required|numeric|min:0.01|max:' . $loan->remaining_balance,
            'payment_method' => 'required|in:cash,bank_transfer',
            'remarks' => 'nullable|string',
        ]);

        try {
            DB::transaction(function () use ($request, $loan) {
                $amountPaid = (float) $request->amount_paid;
                $newBalance = max(0.00, (float) $loan->remaining_balance - $amountPaid);

                // Log repayment
                StaffLoanRepayment::create([
                    'school_id' => $loan->school_id,
                    'staff_loan_id' => $loan->id,
                    'amount_paid' => $amountPaid,
                    'payment_date' => Carbon::today(),
                    'payment_method' => $request->payment_method,
                    'remarks' => $request->remarks ?? 'Manual out-of-band payment',
                ]);

                // Update loan balance
                $loan->update([
                    'remaining_balance' => $newBalance,
                    'status' => $newBalance <= 0.00 ? 'fully_paid' : 'active',
                    'closed_at' => $newBalance <= 0.00 ? Carbon::now() : null,
                ]);
            });
        } catch (\Exception $e) {
            \Log::error('Manual loan repayment failed: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Failed to record manual payment.');
        }

        return redirect()->back()->with('success', 'Manual loan repayment registered successfully.');
    }
}
