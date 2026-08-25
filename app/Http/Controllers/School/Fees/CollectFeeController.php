<?php

namespace App\Http\Controllers\School\Fees;

use App\Http\Controllers\Controller;
use App\Models\FeeDeposit;
use App\Models\FeeDiscount;
use App\Models\Student;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\DepositItem;
use App\Models\StudentFeeItem;
use App\Models\StudentFee; // Import the StudentFee model
use App\Models\SchoolBankAccount; // Import the Bank Account model
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Yajra\DataTables\Facades\DataTables;

// 1. Import Notification
use App\Notifications\FeeSubmissionNotification;
use App\Services\ReceiptNumberService;

class CollectFeeController extends Controller
{
    /**
     * While pinned to a non-current session, collection is only allowed for
     * students actually enrolled in that session (advance collections).
     * Otherwise the receipt would be stamped in the pinned session's number
     * series for what is really a current-session payment.
     *
     * @return string|null Error message when collection must be blocked.
     */
    private function pinnedSessionCollectError(Student $student): ?string
    {
        $pinnedId = \App\Support\AcademicContext::getSessionId();
        if (!$pinnedId) {
            return null; // Live mode — nothing to guard.
        }

        $enrolled = \App\Models\StudentSession::where('student_id', $student->id)
            ->where('academic_session_id', $pinnedId)
            ->exists();
        if ($enrolled) {
            return null;
        }

        $session = \App\Models\AcademicSession::find($pinnedId);

        return 'This student is not enrolled in ' . ($session?->name ?? 'the session you are viewing')
            . ' — return to the current session to collect this fee.';
    }

    /**
     * Optional DISPLAY filter (?fees_scope=session) — see FeeSessionScope.
     * View-only; store() never reads it, so nothing becomes uncollectible.
     *
     * @return array{0: bool, 1: int, 2: ?string} [active, hiddenGroupCount, sessionShortLabel]
     */
    private function applyFeesScope(Student $student, Request $request): array
    {
        $scope = app(\App\Services\Fees\FeeSessionScope::class);
        $session = \App\Support\AcademicContext::effectiveSession();
        $window = $session?->dateWindow();

        if (!$scope->requested($request) || !$window) {
            return [false, 0, null];
        }

        [$kept, $hidden] = $scope->filterGroups($student->studentFees, $window);
        $student->setRelation('studentFees', $kept);

        return [true, $hidden, $session->displayShortLabel()];
    }

    public function index(Request $request)
    {
        $student = null;
        $dueStudents = collect();

        // Always fetch classes and sections for the filter dropdowns
        $classes = SchoolClass::orderedByLevel()->get();
        $sections = Section::all();

        if ($request->filled('admission_no')) {
            $searchTerm = $request->admission_no;
            $student = Student::where(function($q) use ($searchTerm) {
                    $q->where('admission_no', $searchTerm)
                      ->orWhere('first_name', 'LIKE', "%{$searchTerm}%")
                      ->orWhere('last_name', 'LIKE', "%{$searchTerm}%")
                      ->orWhere(DB::raw("CONCAT(first_name, ' ', last_name)"), 'LIKE', "%{$searchTerm}%");
                })
                ->with([
                    // 1. Sort the Items (Rows inside the table) by Due Date Ascending
                    'studentFees.items' => function ($query) {
                        $query->orderBy('due_date', 'asc');
                    },
                    'studentFees.items.feeType',
                    'studentFees.feeGroup',
                    'studentFees.deposits',
                    'currentSession.schoolClass',
                    'currentSession.section'
                ])->first();

            // 2. Sort the Fee Groups (The tables themselves) by the earliest due date found inside them
            if ($student && $student->studentFees) {
                $sortedFees = $student->studentFees->sortBy(function ($studentFee) {
                    // Find the earliest due date in this group to determine the group's position
                    return $studentFee->items->min('due_date');
                })->values();

                // Reassign the sorted collection back to the student object
                $student->setRelation('studentFees', $sortedFees);
            }
        }

        [$feesScope, $hiddenFeeGroups, $feesScopeLabel] = $student
            ? $this->applyFeesScope($student, $request)
            : [false, 0, null];

        $allDiscounts = FeeDiscount::all();
        $bankAccounts = SchoolBankAccount::where('school_id', auth()->user()->school_id)->get();

        // Warn up-front when the pinned session blocks collection for this student.
        $pinnedCollectWarning = $student ? $this->pinnedSessionCollectError($student) : null;

        return view('school.fees.collect-fees.index', compact('student', 'dueStudents', 'allDiscounts', 'classes', 'sections', 'bankAccounts', 'pinnedCollectWarning', 'feesScope', 'hiddenFeeGroups', 'feesScopeLabel'));
    }

    public function rapidIndex()
    {
        $bankAccounts = SchoolBankAccount::where('school_id', auth()->user()->school_id)->get();
        return view('school.fees.rapid.index', compact('bankAccounts'));
    }

    public function getRapidStudentDetail(Request $request)
    {
        $request->validate(['search' => 'required|string']);
        $search = $request->search;

        $studentQuery = Student::where(function($q) use ($search) {
            $q->where('admission_no', $search)
              ->orWhere('first_name', 'LIKE', "%{$search}%")
              ->orWhere('last_name', 'LIKE', "%{$search}%")
              ->orWhere(DB::raw("CONCAT(first_name, ' ', last_name)"), 'LIKE', "%{$search}%");
        });

        // If it's a specific admission no, take the first. 
        // If it's a name search, we might have multiple. For rapid mode, we usually want the exact match or first result if ambiguous.
        // I will return the first exact admission match, or the first name match.
        $student = $studentQuery->with([
                'studentFees.items' => function ($query) {
                    $query->orderBy('due_date', 'asc');
                },
                'studentFees.items.feeType',
                'studentFees.feeGroup',
                'currentSession.schoolClass',
                'currentSession.section'
            ])->first();

        if (!$student) {
            return response()->json(['error' => 'Student not found.'], 404);
        }

        // Sort fee groups
        if ($student->studentFees) {
            $sortedFees = $student->studentFees->sortBy(function ($studentFee) {
                return $studentFee->items->min('due_date');
            })->values();
            $student->setRelation('studentFees', $sortedFees);
        }

        [$feesScope, $hiddenFeeGroups, $feesScopeLabel] = $this->applyFeesScope($student, $request);

        // Prepare ledger data with dynamic fine calculations
        $ledger = $student->studentFees->map(function ($feeGroup) {
            return [
                'group_id' => $feeGroup->id,
                'group_name' => $feeGroup->feeGroup?->name ?? 'Unknown Group',
                'items' => $feeGroup->items->map(function ($item) {
                    $fine = $item->calculateFine();
                    return [
                        'id' => $item->id,
                        'name' => $item->feeType?->name ?? 'Unknown Fee',
                        'due_date' => \Carbon\Carbon::parse($item->due_date)->format('d M, Y'),
                        'due_date_raw' => \Carbon\Carbon::parse($item->due_date)->timestamp,
                        'amount' => (float)$item->amount,
                        'paid' => (float)$item->paid_amount,
                        'discount_amount' => (float)$item->discount_amount,
                        'fine_amount' => (float)$item->fine_amount,
                        'calculated_fine' => (float)$fine,
                        'due_amount' => (float)$item->due_amount,
                        'total_balance' => (float)($item->due_amount + $fine),
                        'status' => $item->status,
                    ];
                })
            ];
        });

        return response()->json([
            'student' => [
                'id' => $student->id,
                'full_name' => $student->full_name,
                'admission_no' => $student->admission_no,
                'class_section' => ($student->currentSession?->schoolClass?->name ?? 'N/A') . ' (' . ($student->currentSession?->section?->name ?? 'N/A') . ')',
                'photo' => $student->photo ? \App\Support\Media::url($student->photo) : null,
                'wallet_balance' => (float)($student->wallet_balance ?? 0),
            ],
            'financials' => [
                'total_assigned' => (float)$student->studentFees->sum('total_amount'),
                'total_paid' => (float)$student->studentFees->sum('paid_amount'),
                'balance_due' => (float)$student->studentFees->sum('due_amount'),
            ],
            'fees_scope' => [
                'active' => $feesScope,
                'hidden_groups' => $hiddenFeeGroups,
                'label' => $feesScopeLabel,
            ],
            'ledger' => $ledger
        ]);
    }

    public function getStudentSuggestions(Request $request)
    {
        $search = $request->query('q');
        if (strlen($search) < 2) return response()->json([]);

        $students = Student::where('admission_no', 'LIKE', "%{$search}%")
            ->orWhere('first_name', 'LIKE', "%{$search}%")
            ->orWhere('last_name', 'LIKE', "%{$search}%")
            ->orWhere(DB::raw("CONCAT(first_name, ' ', last_name)"), 'LIKE', "%{$search}%")
            ->with(['currentSession.schoolClass', 'currentSession.section'])
            ->limit(10)
            ->get();

        return response()->json($students->map(function($s) {
            return [
                'id' => $s->id,
                'admission_no' => $s->admission_no,
                'text' => $s->first_name . ' ' . $s->last_name . ' (' . $s->admission_no . ')',
                'subtext' => ($s->currentSession?->schoolClass?->name ?? '') . ' ' . ($s->currentSession?->section?->name ?? '')
            ];
        }));
    }

    /**
     * Get JSON data for due students list (DataTables).
     */
    public function dueList(Request $request)
    {
        // Show all students so that fully paid students' ledgers are still accessible,
        // prioritizing those with dues at the top via ordering.
        $query = Student::select('students.*')
            ->with(['currentSession.schoolClass', 'currentSession.section'])
            ->withSum('studentFees', 'due_amount')
            ->orderByDesc('student_fees_sum_due_amount');

        // When pinned to a non-current session, rows without an enrollment in
        // that session are view-only (see pinnedSessionCollectError()).
        $pinnedId = \App\Support\AcademicContext::getSessionId();
        $pinnedSession = $pinnedId ? \App\Models\AcademicSession::find($pinnedId) : null;

        if ($request->filled('class_id')) {
            $query->whereHas('currentSession', function ($q) use ($request) {
                $q->where('school_class_id', $request->class_id);
            });
        }

        if ($request->filled('section_id')) {
            $query->whereHas('currentSession', function ($q) use ($request) {
                $q->where('section_id', $request->section_id);
            });
        }

        return DataTables::of($query)
            ->addColumn('student_name', function ($student) {
                return $student->first_name . ' ' . $student->last_name;
            })
            ->filterColumn('student_name', function($query, $keyword) {
                $sql = "CONCAT(students.first_name, ' ', students.last_name)  like ?";
                $query->whereRaw($sql, ["%{$keyword}%"]);
            })
            ->orderColumn('student_name', function ($query, $order) {
                 $query->orderBy('students.first_name', $order)->orderBy('students.last_name', $order);
            })
            ->addColumn('class_section', function ($student) use ($pinnedSession) {
                if ($student->currentSession) {
                    $label = e($student->currentSession->schoolClass?->name ?? 'N/A') .
                        ' (' . e($student->currentSession->section?->name ?? 'N/A') . ')';

                    // How that student's year ended. Shown only when it is NOT "still
                    // studying", so the live list stays uncluttered while a closed year
                    // says plainly what became of each student.
                    $status = $student->currentSession->status;
                    if ($status && $status !== \App\Models\StudentSession::STATUS_ACTIVE) {
                        $label .= ' <span class="badge badge-' . \App\Models\StudentSession::outcomeBadge($status) . '">'
                            . e(\App\Models\StudentSession::outcomeLabel($status)) . '</span>';
                    }

                    return $label;
                }
                if ($pinnedSession) {
                    return '<span class="badge badge-warning">Not enrolled in ' .
                        e($pinnedSession->displayShortLabel()) . '</span>';
                }
                return 'N/A (N/A)';
            })
            ->orderColumn('class_section', function ($query, $order) {
                // Safely order by a subquery instead of performing explosive leftJoins on the base query.
                // Session resolved via AcademicYearService so the sort follows a pinned session too.
                $effectiveSessionId = app(\App\Services\Academic\AcademicYearService::class)->currentId();
                $query->orderBy(
                    \App\Models\StudentSession::select('school_classes.name')
                        ->join('school_classes', 'student_session.school_class_id', '=', 'school_classes.id')
                        ->whereColumn('student_session.student_id', 'students.id')
                        ->where('student_session.academic_session_id', $effectiveSessionId)
                        ->limit(1),
                    $order
                )->orderBy(
                    \App\Models\StudentSession::select('sections.name')
                        ->join('sections', 'student_session.section_id', '=', 'sections.id')
                        ->whereColumn('student_session.student_id', 'students.id')
                        ->where('student_session.academic_session_id', $effectiveSessionId)
                        ->limit(1),
                    $order
                );
            })
            ->addColumn('total_due', function ($student) {
                return config('school.currency_symbol') . number_format($student->student_fees_sum_due_amount ?? 0, 2);
            })
            ->orderColumn('total_due', function ($query, $order) {
                $query->orderBy('student_fees_sum_due_amount', $order);
            })
            ->addColumn('action', function ($student) use ($pinnedSession) {
                if ($pinnedSession && !$student->currentSession) {
                    return '<button type="button" class="btn btn-sm tpl-btn-ghost" disabled '
                        . 'title="Not enrolled in ' . e($pinnedSession->name) . ' — return to the current session to collect.">'
                        . 'View &amp; Collect</button>';
                }
                return '<a href="' . route('school.collect-fees.index', ['admission_no' => $student->admission_no]) . '" class="btn btn-sm tpl-btn-primary"><i class="fas fa-hand-holding-usd mr-1"></i>View &amp; Collect</a>';
            })
            ->rawColumns(['action', 'class_section'])
            ->make(true);
    }

    /**
     * Store a new fee payment transaction.
     * This method handles payments that can span across multiple fee groups.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'payment_mode' => 'required|string',
            'payment_date' => 'required|date',
            'transaction_id' => 'nullable|string|max:255',
            'fees' => 'required|array|min:1',
            'fees.*.amount' => 'required|numeric|min:0',
            // Both are operator-editable on the form. A negative value here would
            // slip past the min()/max() guards in the loop below and inflate
            // paid_amount past the item's own amount — the one way a fee group can
            // still end up with a negative balance. Reject them at the door.
            'fees.*.fine' => 'nullable|numeric|min:0',
            'fees.*.discount' => 'nullable|numeric|min:0',
            // Added validation for the new bank account field
            'target_bank_account_id' => 'nullable|exists:school_bank_accounts,id',
            'school_receipt_no' => 'nullable|string|max:255',
            'special_note' => 'nullable|string',
        ]);

        $feeDeposit = null;
        $student = Student::findOrFail($request->student_id);
        $error = null;

        if ($pinError = $this->pinnedSessionCollectError($student)) {
            if ($request->ajax() || $request->expectsJson()) {
                return response()->json(['error' => $pinError], 409);
            }
            return redirect()->back()->with('error', $pinError);
        }

        try {
            DB::transaction(function () use ($request, $student, &$feeDeposit, &$error) {
                // =========================================================================
                // PHASE 1 FIX: Concurrency & Validation
                // =========================================================================
                // PHASE 2 FIX: Wallet Integration
                // =========================================================================

                $totalPaid = 0;
                $affectedFeeSummaries = [];
                $itemsToPay = [];

                // Filter valid payments: include if paying amount > 0 OR discount > 0 (100% discount case)
                foreach ($request->fees as $feeData) {
                    $payingAmount = (float)($feeData['amount'] ?? 0);
                    $discountAmount = (float)($feeData['discount'] ?? 0);
                    if ($payingAmount > 0 || $discountAmount > 0) {
                        $itemsToPay[] = $feeData;
                    }
                }

                if (empty($itemsToPay)) {
                    throw new \Exception("No payment amount or discount selected.");
                }

                // -------------------------------------------------------------------------
                // 1. Create the Deposit Record
                // -------------------------------------------------------------------------
                $firstItemParentFee = StudentFeeItem::find($itemsToPay[0]['item_id'])->studentFee;

                $feeDeposit = FeeDeposit::create([
                    'student_fee_id' => $firstItemParentFee->id,
                    'amount' => 0, // Will update total after validation
                    'payment_date' => $request->payment_date,
                    'payment_mode' => $request->payment_mode,
                    'transaction_id' => $request->transaction_id,
                    'receipt_no' => app(ReceiptNumberService::class)->generate(
                        auth()->user()->school,
                        \Carbon\Carbon::parse($request->payment_date)
                    ),
                    'school_bank_account_id' => $request->target_bank_account_id,
                    'school_id' => auth()->user()->school_id,
                    'collected_by_user_id' => auth()->id(),
                    'school_receipt_no' => $request->school_receipt_no,
                    'special_note' => $request->special_note,
                ]);

                // *** WALLET LOGIC: Pay from Wallet ***
                $walletAmountUsed = 0;
                if ($request->filled('use_wallet') && $request->use_wallet == 1) {
                    // We will deduct from wallet at the end of the transaction logic
                    // logic: use wallet first, then cash.
                }

                foreach ($itemsToPay as $feeData) {
                    // LOCKING: Prevent double payment race condition
                    $item = StudentFeeItem::where('id', $feeData['item_id'])
                        ->lockForUpdate()
                        ->firstOrFail();

                    $paymentAmount = (float)$feeData['amount'];
                    $discountAmount = (float)($feeData['discount'] ?? 0);
                    $fineAmount = (float)($feeData['fine'] ?? 0);

                    // ---------------------------------------------------------------------
                    // CRITICAL VALIDATION: Check Overpayment & Wallet Logic
                    // Fine is DYNAMIC (from calculateFine()), never stored on the item.
                    // ---------------------------------------------------------------------

                    $existingOutstanding = $item->amount - ($item->paid_amount + $item->discount_amount);

                    // SERVER-SIDE GUARD: Discount can never exceed outstanding fee amount
                    if ($discountAmount > $existingOutstanding) {
                        $discountAmount = max(0, $existingOutstanding);
                    }

                    $netPayableNow = $existingOutstanding + $fineAmount - $discountAmount;

                    // IF Payment > Due, the excess goes to Wallet
                    $excessAmount = 0;
                    if ($paymentAmount > ($netPayableNow + 0.01)) {
                        $excessAmount = $paymentAmount - $netPayableNow;
                        $paymentAmount = $netPayableNow; // Cap the payment to the item
                    }

                    // A part payment cannot settle more fine than the cash received.
                    // Both `amount` and `fine` are operator-editable on the collect
                    // form, so a ₹200 payment against an item carrying a ₹500 fine
                    // would otherwise make $feePortion negative below and DRIVE DOWN
                    // paid_amount — money in, yet the student's due goes up. Book the
                    // fine only up to what was actually paid (fine settles first).
                    // The DepositItem stores this same capped figure, which keeps
                    // revert() — feePortion = amount - fine_amount — exactly symmetric.
                    $fineAmount = min($fineAmount, $paymentAmount);

                    // ---------------------------------------------------------------------
                    // Update Database
                    // ---------------------------------------------------------------------

                    DepositItem::create([
                        'fee_deposit_id' => $feeDeposit->id,
                        'student_fee_item_id' => $item->id,
                        'amount' => $paymentAmount,
                        'fine_amount' => $fineAmount,
                        'discount_amount' => $discountAmount,
                    ]);

                    $totalPaid += $paymentAmount;

                    // CRITICAL FIX: Separate fee portion from fine portion.
                    // paid_amount tracks ONLY the fee principal paid (excluding fine).
                    // fine_amount tracks the fine collected (persisted for audit trail).
                    $feePortion = $paymentAmount - $fineAmount;

                    $item->paid_amount += $feePortion;
                    $item->fine_amount += $fineAmount;
                    $item->discount_amount += $discountAmount;

                    // Recalculate due: amount - (fee paid + discount). Fine is NOT in this equation.
                    $finalDue = $item->amount - ($item->paid_amount + $item->discount_amount);
                    $item->due_amount = max(0, $finalDue);
                    $item->status = ($item->due_amount <= 0.01) ? 'paid' : 'partial';
                    $item->save();

                    // *** WALLET CREDIT: Add Excess to Wallet ***
                    if ($excessAmount > 0) {
                        $student->creditWallet($excessAmount, "Overpayment for " . ($item->feeType?->name ?? 'Fee'), $feeDeposit->id);
                        $totalPaid += $excessAmount; // The total money received includes the excess
                    }

                    $affectedFeeSummaries[$item->student_fee_id] = $item->student_fee_id;
                }

                // *** WALLET DEBIT: If using wallet to pay ***
                if ($request->filled('use_wallet') && $request->use_wallet == 1) {
                    // Logic: If Total Paid is covered by wallet, we debit wallet.
                    // But wait, the $request->fees array implies "Amount Paying".
                    // If "Use Wallet" is checked, it means "Take this Amount Paying from Wallet instead of Cash".
                    if ($student->wallet_balance >= $totalPaid) {
                        $student->debitWallet($totalPaid, "Fee Payment (RCT: {$feeDeposit->receipt_no})", $feeDeposit->id);
                        // Update payment mode to indicate wallet usage
                        $feeDeposit->payment_mode = 'Wallet';
                        $feeDeposit->school_bank_account_id = null; // Fix: Wallet payments are NOT bank deposits
                        $feeDeposit->save();
                    } else {
                        // Partial wallet? For now, let's keep it simple: Either full wallet or full cash/bank.
                        throw new \Exception("Insufficient wallet balance to cover the total amount of " . config('school.currency_symbol') . $totalPaid);
                    }
                }

                // Update total deposit amount
                $feeDeposit->update(['amount' => $totalPaid]);

                // Update Parent Summaries
                if (!empty($affectedFeeSummaries)) {
                    $summariesToUpdate = StudentFee::whereIn('id', $affectedFeeSummaries)->get();
                    foreach ($summariesToUpdate as $summary) {
                        $summary->recalculate();
                    }
                }
            });
        } catch (\Exception $e) {
            // Log error and redirect back with message
            Log::error("Fee Collection Failed: " . $e->getMessage());
            return redirect()->back()->with('error', 'Transaction Failed: ' . $e->getMessage());
        }

        // -----------------------------------------------------------------------------
        // 2. Notification (REMOVED - Handled by FeeDepositObserver)
        // -----------------------------------------------------------------------------

        if ($request->input('action') == 'save_print' && $feeDeposit) {
            return redirect()->route('school.fees.receipt', $feeDeposit->id)
                ->with('success', 'Payment recorded successfully!');
        } else {
            return redirect()->route('school.collect-fees.index', ['admission_no' => $student->admission_no])
                ->with('success', 'Payment recorded successfully!');
        }
    }

    /**
     * Revert (Soft Delete) a fee deposit.
     * This restores the due amount on the student fee items and soft-deletes the deposit.
     *
     * @param int $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function revert($id)
    {
        if (!auth()->user()->hasRole('school_admin') && !auth()->user()->can('fees.revert.manage')) {
            abort(403, 'Unauthorized action.');
        }

        $deposit = FeeDeposit::where('school_id', auth()->user()->school_id)->findOrFail($id);

        try {
            DB::transaction(function () use ($deposit) {
                // Lock the deposit and its items to prevent concurrent reversals
                $deposit = FeeDeposit::where('id', $deposit->id)->lockForUpdate()->first();

                // 1. Revert changes on StudentFeeItems
                foreach ($deposit->items as $item) {
                    $feeItem = StudentFeeItem::where('id', $item->student_fee_item_id)
                        ->lockForUpdate()->first();

                    if (!$feeItem) continue;

                    // CRITICAL FIX: Revert fee portion, fine portion, AND discount separately.
                    // DepositItem.amount = total cash (fee + fine). Subtract fine to get fee portion.
                    $feePortion = $item->amount - ($item->fine_amount ?? 0);

                    $feeItem->paid_amount -= $feePortion;
                    $feeItem->fine_amount -= ($item->fine_amount ?? 0);
                    $feeItem->discount_amount -= ($item->discount_amount ?? 0);
                    $feeItem->paid_amount = max(0, $feeItem->paid_amount);
                    $feeItem->fine_amount = max(0, $feeItem->fine_amount);
                    $feeItem->discount_amount = max(0, $feeItem->discount_amount);

                    // Recalculate Due: amount - (fee paid + discount). Fine excluded.
                    $finalDue = $feeItem->amount - ($feeItem->paid_amount + $feeItem->discount_amount);
                    $feeItem->due_amount = max(0, $finalDue);

                    // Update status
                    if ($feeItem->due_amount <= 0.01) {
                        $feeItem->status = 'paid';
                    } elseif ($feeItem->paid_amount > 0) {
                        $feeItem->status = 'partial';
                    } else {
                        $feeItem->status = 'unpaid';
                    }

                    $feeItem->save();
                }

                // 2. Recalculate ALL affected StudentFee groups (not just the one the deposit is linked to)
                $affectedFeeIds = StudentFeeItem::whereIn(
                    'id',
                    $deposit->items->pluck('student_fee_item_id')
                )->pluck('student_fee_id')->unique();

                // Always include the deposit's own parent fee as a safety net
                $affectedFeeIds = $affectedFeeIds->push($deposit->student_fee_id)->unique();

                foreach (StudentFee::whereIn('id', $affectedFeeIds)->get() as $affectedFee) {
                    $affectedFee->recalculate();
                }

                // ---------------------------------------------------------------------
                // 3. REVERSE WALLET TRANSACTIONS (CRITICAL FIX)
                // ---------------------------------------------------------------------
                // Find any wallet transactions associated with this deposit
                $walletTransactions = \App\Models\WalletTransaction::where('fee_deposit_id', $deposit->id)->get();
                $student = $deposit->studentFee->student;

                foreach ($walletTransactions as $transaction) {
                    if ($transaction->type === 'debit') {
                        // This was a PAYMENT using Wallet. We need to REFUND it (Credit).
                        // Create a compensating transaction
                        $student->creditWallet(
                            $transaction->amount,
                            "Refund for Reverted Payment (Receipt: {$deposit->receipt_no})",
                            null // No specific deposit ID for the refund itself to avoid circular deletion issues, or keep it null
                        );
                        Log::info("Wallet Refunded: {$transaction->amount} to Student {$student->id}");
                    } elseif ($transaction->type === 'credit') {
                        // This was an OVERPAYMENT/DEPOSIT into Wallet. We need to REVOKE it (Debit).
                        // Check balance before revoking (though legally we should un-credit it regardless)
                        // If balance goes negative, it's a debt.
                        $student->debitWallet(
                            $transaction->amount,
                            "Reversal of Overpayment Credit (Receipt: {$deposit->receipt_no})",
                            null
                        );
                        Log::info("Wallet Credit Revoked: {$transaction->amount} from Student {$student->id}");
                    }

                    // Optional: Mark original transaction as reverted? 
                    // Usually better to keep the audit trail of + and - rather than deleting.
                }

                // 4. Soft Delete the Deposit
                $deposit->delete();
            });

            return redirect()->back()->with('success', 'Transaction reversed successfully. Amounts restored and Wallet balances adjusted.');
        } catch (\Exception $e) {
            Log::error("Fee Reversal Failed: " . $e->getMessage());
            return redirect()->back()->with('error', 'Reversal Failed: ' . $e->getMessage());
        }
    }
}
