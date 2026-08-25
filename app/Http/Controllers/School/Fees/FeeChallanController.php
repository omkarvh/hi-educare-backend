<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Fees;

use App\Http\Controllers\Controller;
use App\Models\DepositItem;
use App\Models\FeeChallan;
use App\Models\FeeChallanItem;
use App\Models\FeeDeposit;
use App\Models\SchoolBankAccount;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\StudentFeeItem;
use App\Services\ChallanNumberService;
use App\Services\ReceiptNumberService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class FeeChallanController extends Controller
{
    /**
     * List all challans with filters.
     */
    public function index(Request $request): View
    {
        $classes = SchoolClass::orderedByLevel()->get();
        $statusFilter = $request->query('status', 'all');

        // Summary stats for cards
        $stats = [
            'pending' => FeeChallan::where('status', 'pending')->count(),
            'paid' => FeeChallan::where('status', 'paid')->count(),
            'overdue' => FeeChallan::where('status', 'pending')
                ->where('due_date', '<', now()->startOfDay())
                ->count(),
            'cancelled' => FeeChallan::where('status', 'cancelled')->count(),
            'pending_amount' => FeeChallan::where('status', 'pending')->sum('total_amount'),
            'paid_amount' => FeeChallan::where('status', 'paid')->sum('paid_amount'),
        ];

        return view('school.fees.challans.index', compact('classes', 'statusFilter', 'stats'));
    }

    /**
     * DataTables server-side data for challan list.
     */
    public function data(Request $request): JsonResponse
    {
        $query = FeeChallan::with(['student', 'creator'])
            ->select('fee_challans.*');

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('class_id')) {
            $query->whereHas('student.currentSession', function ($q) use ($request): void {
                $q->where('school_class_id', $request->class_id);
            });
        }

        if ($request->filled('student_search')) {
            $search = $request->student_search;
            $query->whereHas('student', function ($q) use ($search): void {
                $q->where('admission_no', 'LIKE', "%{$search}%")
                  ->orWhere('first_name', 'LIKE', "%{$search}%")
                  ->orWhere('last_name', 'LIKE', "%{$search}%");
            });
        }

        return DataTables::of($query)
            ->addColumn('student_name', fn (FeeChallan $c): string => $c->student->full_name ?? 'N/A')
            ->addColumn('admission_no', fn (FeeChallan $c): string => $c->student->admission_no ?? 'N/A')
            ->addColumn('class_section', function (FeeChallan $c): string {
                $session = $c->student->currentSession;
                return ($session?->schoolClass?->name ?? 'N/A') . ' (' . ($session?->section?->name ?? 'N/A') . ')';
            })
            ->addColumn('total_formatted', fn (FeeChallan $c): string => config('school.currency_symbol') . number_format((float) $c->total_amount, 2))
            ->addColumn('due_date_formatted', fn (FeeChallan $c): string => $c->due_date->format('d M, Y'))
            ->addColumn('status_badge', function (FeeChallan $c): string {
                $badge = $c->getStatusBadge();
                return '<span class="badge badge-' . $badge['class'] . '">' . $badge['label'] . '</span>';
            })
            ->addColumn('type_badge', function (FeeChallan $c): string {
                $label = match ($c->challan_type) {
                    'fee_payment' => 'Fee Payment',
                    'wallet_topup' => 'Wallet Top-up',
                    'miscellaneous' => 'Miscellaneous',
                    default => ucfirst($c->challan_type),
                };
                return '<span class="badge badge-info">' . $label . '</span>';
            })
            ->addColumn('action', function (FeeChallan $c): string {
                $html = '<div class="btn-group btn-group-sm">';
                $html .= '<a href="' . route('school.fee-challans.show', $c->id) . '" class="btn btn-info" title="View"><i class="fas fa-eye"></i></a>';
                $html .= '<a href="' . route('school.fee-challans.print', $c->id) . '" class="btn btn-secondary" title="Print Challan" target="_blank"><i class="fas fa-print"></i></a>';
                if ($c->status === 'pending') {
                    $html .= '<a href="' . route('school.fee-challans.show', $c->id) . '#pay" class="btn btn-success" title="Record Payment"><i class="fas fa-money-bill-wave"></i></a>';
                    $html .= '<form method="POST" action="' . route('school.fee-challans.cancel', $c->id) . '" style="display:inline" onsubmit="return confirm(\'Cancel this challan?\')">';
                    $html .= csrf_field() . '<button type="submit" class="btn btn-danger" title="Cancel"><i class="fas fa-times"></i></button></form>';
                }
                if ($c->status === 'paid' && $c->fee_deposit_id) {
                    $html .= '<a href="' . route('school.fees.receipt', $c->fee_deposit_id) . '" class="btn btn-success" title="View Receipt"><i class="fas fa-receipt"></i></a>';
                }
                $html .= '</div>';
                return $html;
            })
            ->rawColumns(['status_badge', 'type_badge', 'action'])
            ->orderColumn('due_date_formatted', fn ($query, $order) => $query->orderBy('due_date', $order))
            ->make(true);
    }

    /**
     * Show the challan creation form.
     */
    public function create(Request $request): View
    {
        $student = null;
        $classes = SchoolClass::orderedByLevel()->get();
        $bankAccounts = SchoolBankAccount::where('school_id', auth()->user()->school_id)->get();

        if ($request->filled('student_id')) {
            $student = Student::with([
                'studentFees.items' => fn ($q) => $q->where('status', '!=', 'paid')->orderBy('due_date', 'asc'),
                'studentFees.items.feeType',
                'studentFees.feeGroup',
                'currentSession.schoolClass',
                'currentSession.section',
            ])->find($request->student_id);
        }

        return view('school.fees.challans.create', compact('student', 'classes', 'bankAccounts'));
    }

    /**
     * Store a new challan.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'challan_type' => 'required|in:fee_payment,wallet_topup,miscellaneous',
            'due_date' => 'required|date|after_or_equal:today',
            'notes' => 'nullable|string|max:1000',
            // fee_payment items — only required when challan_type is fee_payment
            'items' => 'nullable|array',
            'items.*.student_fee_item_id' => 'nullable|exists:student_fee_items,id',
            'items.*.amount' => 'nullable|numeric|min:0.01',
            'items.*.description' => 'nullable|string|max:255',
            // wallet/misc
            'topup_amount' => 'required_if:challan_type,wallet_topup|nullable|numeric|min:0.01',
            'topup_description' => 'required_if:challan_type,wallet_topup|nullable|string|max:255',
            'misc_amount' => 'required_if:challan_type,miscellaneous|nullable|numeric|min:0.01',
            'misc_description' => 'required_if:challan_type,miscellaneous|nullable|string|max:255',
        ]);

        // Additional validation: fee_payment must have at least one item
        if ($validated['challan_type'] === 'fee_payment' && (empty($validated['items']) || !is_array($validated['items']))) {
            return redirect()->back()->withInput()->with('error', 'Please select at least one fee item for Fee Payment challan.');
        }

        try {
            $challan = DB::transaction(function () use ($validated): FeeChallan {
                $challanNumber = app(ChallanNumberService::class)->generate(auth()->user()->school);

                $totalAmount = 0;
                $itemsData = [];

                if ($validated['challan_type'] === 'fee_payment') {
                    foreach ($validated['items'] as $item) {
                        if ((float) $item['amount'] > 0) {
                            // Validate the item actually belongs to this student and has dues
                            $feeItem = StudentFeeItem::where('id', $item['student_fee_item_id'])
                                ->whereHas('studentFee', fn ($q) => $q->where('student_id', $validated['student_id']))
                                ->firstOrFail();

                            $maxPayable = $feeItem->amount - ($feeItem->paid_amount + $feeItem->discount_amount);
                            $amount = min((float) $item['amount'], max(0, $maxPayable));

                            if ($amount > 0) {
                                $itemsData[] = [
                                    'student_fee_item_id' => $feeItem->id,
                                    'description' => $item['description'],
                                    'amount' => $amount,
                                ];
                                $totalAmount += $amount;
                            }
                        }
                    }

                    if (empty($itemsData)) {
                        throw new \RuntimeException('No valid fee items selected for the challan.');
                    }
                } elseif ($validated['challan_type'] === 'wallet_topup') {
                    $totalAmount = (float) $validated['topup_amount'];
                    $itemsData[] = [
                        'student_fee_item_id' => null,
                        'description' => $validated['topup_description'] ?? 'Wallet Top-up',
                        'amount' => $totalAmount,
                    ];
                } else {
                    // miscellaneous
                    $totalAmount = (float) $validated['misc_amount'];
                    $itemsData[] = [
                        'student_fee_item_id' => null,
                        'description' => $validated['misc_description'] ?? 'Miscellaneous Collection',
                        'amount' => $totalAmount,
                    ];
                }

                $challan = FeeChallan::create([
                    'student_id' => $validated['student_id'],
                    'challan_number' => $challanNumber,
                    'challan_type' => $validated['challan_type'],
                    'status' => 'pending',
                    'total_amount' => $totalAmount,
                    'due_date' => $validated['due_date'],
                    'notes' => $validated['notes'] ?? null,
                    'created_by' => auth()->id(),
                    'school_id' => auth()->user()->school_id,
                ]);

                foreach ($itemsData as $item) {
                    FeeChallanItem::create([
                        'fee_challan_id' => $challan->id,
                        'student_fee_item_id' => $item['student_fee_item_id'],
                        'description' => $item['description'],
                        'amount' => $item['amount'],
                    ]);
                }

                return $challan;
            });

            if ($request->input('action') === 'save_print') {
                return redirect()->route('school.fee-challans.print', $challan->id)
                    ->with('success', 'Fee Challan created successfully!');
            }

            return redirect()->route('school.fee-challans.show', $challan->id)
                ->with('success', 'Fee Challan created successfully!');
        } catch (\Exception $e) {
            Log::error('Challan creation failed: ' . $e->getMessage());
            return redirect()->back()->withInput()->with('error', 'Failed to create challan: ' . $e->getMessage());
        }
    }

    /**
     * Show challan details with payment recording form.
     */
    public function show(int $id): View
    {
        $challan = FeeChallan::with([
            'student.currentSession.schoolClass',
            'student.currentSession.section',
            'items.studentFeeItem.feeType',
            'creator',
            'payer',
            'feeDeposit',
            'schoolBankAccount',
        ])->findOrFail($id);

        $bankAccounts = SchoolBankAccount::where('school_id', auth()->user()->school_id)->get();

        return view('school.fees.challans.show', compact('challan', 'bankAccounts'));
    }

    /**
     * Print challan (parent-facing Fee Challan / Demand Slip).
     */
    public function print(int $id): View
    {
        $challan = FeeChallan::with([
            'student.currentSession.schoolClass',
            'student.currentSession.section',
            'items.studentFeeItem.feeType',
            'student.school',
        ])->findOrFail($id);

        return view('school.fees.challans.print', compact('challan'));
    }

    /**
     * Record payment against a pending challan.
     * Routes through existing fee collection logic for accounting integrity.
     */
    public function recordPayment(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'payment_mode' => 'required|string',
            'payment_date' => 'required|date',
            'transaction_id' => 'nullable|string|max:255',
            'target_bank_account_id' => 'required|exists:school_bank_accounts,id',
        ]);

        $challan = FeeChallan::with(['items.studentFeeItem', 'student'])->findOrFail($id);

        if ($challan->status !== 'pending') {
            return redirect()->back()->with('error', 'This challan is not in pending status.');
        }

        try {
            DB::transaction(function () use ($challan, $validated): void {
                $student = $challan->student;

                if ($challan->challan_type === 'fee_payment') {
                    // === FEE PAYMENT: Route through existing deposit logic ===

                    // Find the first valid student_fee_id for the deposit header
                    $firstLinkedItem = $challan->items->whereNotNull('student_fee_item_id')->first();
                    if (!$firstLinkedItem || !$firstLinkedItem->studentFeeItem) {
                        throw new \RuntimeException('No valid fee items found on this challan.');
                    }

                    $studentFeeId = $firstLinkedItem->studentFeeItem->student_fee_id;

                    $feeDeposit = FeeDeposit::create([
                        'student_fee_id' => $studentFeeId,
                        'amount' => 0,
                        'payment_date' => $validated['payment_date'],
                        'payment_mode' => $validated['payment_mode'],
                        'transaction_id' => $validated['transaction_id'],
                        'receipt_no' => app(ReceiptNumberService::class)->generate(
                            auth()->user()->school,
                            Carbon::parse($validated['payment_date'])
                        ),
                        'school_bank_account_id' => $validated['target_bank_account_id'],
                        'school_id' => auth()->user()->school_id,
                    ]);

                    $totalPaid = 0;
                    $affectedFeeSummaries = [];

                    foreach ($challan->items as $challanItem) {
                        if (!$challanItem->student_fee_item_id) {
                            continue;
                        }

                        // Lock the fee item for concurrency safety
                        $feeItem = StudentFeeItem::where('id', $challanItem->student_fee_item_id)
                            ->lockForUpdate()
                            ->firstOrFail();

                        $paymentAmount = (float) $challanItem->amount;

                        // Validate against actual outstanding
                        $outstanding = $feeItem->amount - ($feeItem->paid_amount + $feeItem->discount_amount);
                        $paymentAmount = min($paymentAmount, max(0, $outstanding));

                        if ($paymentAmount <= 0) {
                            continue;
                        }

                        // Create deposit item (same structure as CollectFeeController)
                        DepositItem::create([
                            'fee_deposit_id' => $feeDeposit->id,
                            'student_fee_item_id' => $feeItem->id,
                            'amount' => $paymentAmount,
                            'fine_amount' => 0,
                            'discount_amount' => 0,
                        ]);

                        $totalPaid += $paymentAmount;

                        // Update fee item (same logic as CollectFeeController::store)
                        $feeItem->paid_amount += $paymentAmount;
                        $finalDue = $feeItem->amount - ($feeItem->paid_amount + $feeItem->discount_amount);
                        $feeItem->due_amount = max(0, $finalDue);
                        $feeItem->status = ($feeItem->due_amount <= 0.01) ? 'paid' : 'partial';
                        $feeItem->save();

                        $affectedFeeSummaries[$feeItem->student_fee_id] = $feeItem->student_fee_id;
                    }

                    // Update deposit total
                    $feeDeposit->update(['amount' => $totalPaid]);

                    // Recalculate parent summaries (same as CollectFeeController)
                    foreach (StudentFee::whereIn('id', $affectedFeeSummaries)->get() as $summary) {
                        $summary->recalculate();
                    }

                    // Link deposit to challan
                    $challan->fee_deposit_id = $feeDeposit->id;
                    $challan->paid_amount = $totalPaid;

                } elseif ($challan->challan_type === 'wallet_topup') {
                    // === WALLET TOP-UP: Credit wallet + record Income for bank ledger ===

                    // 1. Credit student wallet
                    $student->creditWallet(
                        (float) $challan->total_amount,
                        "Wallet Top-up (Challan: {$challan->challan_number})"
                    );

                    // 2. Record as Income so the payment appears in the bank account ledger
                    \App\Models\Income::create([
                        'school_id' => auth()->user()->school_id,
                        'income_head_id' => $this->getOrCreateWalletIncomeHead(),
                        'name' => "Wallet Top-up: {$student->full_name} ({$student->admission_no})",
                        'date' => $validated['payment_date'],
                        'amount' => $challan->total_amount,
                        'description' => "Challan {$challan->challan_number} — Advance deposit to student wallet",
                        'school_bank_account_id' => $validated['target_bank_account_id'],
                    ]);

                    $challan->paid_amount = $challan->total_amount;

                } else {
                    // === MISCELLANEOUS: Record as Income ===
                    \App\Models\Income::create([
                        'school_id' => auth()->user()->school_id,
                        'income_head_id' => $this->getOrCreateMiscIncomeHead(),
                        'name' => "Challan Collection: {$challan->challan_number}",
                        'date' => $validated['payment_date'],
                        'amount' => $challan->total_amount,
                        'description' => $challan->notes ?? "Miscellaneous collection via Fee Challan",
                        'school_bank_account_id' => $validated['target_bank_account_id'],
                    ]);
                    $challan->paid_amount = $challan->total_amount;
                }

                // Update challan status
                $challan->status = 'paid';
                $challan->payment_mode = $validated['payment_mode'];
                $challan->payment_date = $validated['payment_date'];
                $challan->transaction_id = $validated['transaction_id'];
                $challan->school_bank_account_id = $validated['target_bank_account_id'];
                $challan->paid_by = auth()->id();
                $challan->save();
            });

            // Redirect to receipt if fee_payment type
            if ($challan->challan_type === 'fee_payment' && $challan->fee_deposit_id) {
                return redirect()->route('school.fees.receipt', $challan->fee_deposit_id)
                    ->with('success', 'Payment recorded successfully! Fee Receipt generated.');
            }

            return redirect()->route('school.fee-challans.show', $challan->id)
                ->with('success', 'Payment recorded successfully!');
        } catch (\Exception $e) {
            Log::error("Challan payment failed: " . $e->getMessage());
            return redirect()->back()->with('error', 'Payment failed: ' . $e->getMessage());
        }
    }

    /**
     * Cancel a pending challan.
     */
    public function cancel(int $id): RedirectResponse
    {
        $challan = FeeChallan::findOrFail($id);

        if ($challan->status !== 'pending') {
            return redirect()->back()->with('error', 'Only pending challans can be cancelled.');
        }

        $challan->update(['status' => 'cancelled']);

        return redirect()->route('school.fee-challans.index')
            ->with('success', 'Challan cancelled successfully.');
    }

    /**
     * Get or create a misc income head for miscellaneous challan collections.
     */
    private function getOrCreateMiscIncomeHead(): int
    {
        $head = \App\Models\IncomeHead::firstOrCreate(
            ['school_id' => auth()->user()->school_id, 'name' => 'Challan Collection'],
            ['description' => 'Auto-created for miscellaneous fee challan collections']
        );

        return (int) $head->id;
    }

    /**
     * Get or create income head for wallet top-up deposits.
     */
    private function getOrCreateWalletIncomeHead(): int
    {
        $head = \App\Models\IncomeHead::firstOrCreate(
            ['school_id' => auth()->user()->school_id, 'name' => 'Wallet Deposits'],
            ['description' => 'Student wallet top-up deposits received via fee challans']
        );

        return (int) $head->id;
    }
}
