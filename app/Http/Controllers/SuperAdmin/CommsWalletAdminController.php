<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\CommsCreditTransaction;
use App\Models\CommsWallet;
use App\Models\School;
use App\Services\Comms\CommsWalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Superadmin oversight of every school's Communication Wallet: balances, top-up vs
 * usage totals, and manual credit/adjustment (audited via created_by). Deeper
 * revenue-vs-cost reconciliation is layered on in W5.
 */
class CommsWalletAdminController extends Controller
{
    public function __construct(private CommsWalletService $walletService)
    {
    }

    public function index()
    {
        $wallets = CommsWallet::with('school')->get();

        // Aggregate ledger totals per school in one query.
        $totals = CommsCreditTransaction::select(
                'school_id',
                DB::raw("SUM(CASE WHEN type IN ('credit','adjustment') THEN amount ELSE 0 END) as total_credited"),
                DB::raw("SUM(CASE WHEN type = 'debit' THEN amount ELSE 0 END) as total_spent"),
                DB::raw("SUM(CASE WHEN type = 'refund' THEN amount ELSE 0 END) as total_refunded"),
                DB::raw('MAX(created_at) as last_activity')
            )
            ->groupBy('school_id')
            ->get()
            ->keyBy('school_id');

        $symbol = platform_currency_symbol();

        // Platform-wide reconciliation summary.
        $summary = [
            'liability'  => (float) $wallets->sum('balance'),          // outstanding prepaid balances
            'credited'   => (float) $totals->sum('total_credited'),    // ₹ sold (credits + adjustments)
            'spent'      => (float) $totals->sum('total_spent'),       // ₹ consumed by sends
            'refunded'   => (float) $totals->sum('total_refunded'),
        ];

        // Estimated wholesale cost of consumption = Σ(debit count × cost) per
        // (channel, category). Pinned to the any-destination rows: the ledger
        // doesn't record the destination country, so joining country-specific
        // rows too would multiply-count each debit.
        $estCost = (float) DB::table('comms_credit_transactions as t')
            ->join('comms_rate_cards as r', function ($join) {
                $join->on('t.channel', '=', 'r.channel')
                    ->on(DB::raw("COALESCE(t.category,'')"), '=', DB::raw("COALESCE(r.category,'')"));
            })
            ->where('t.type', 'debit')
            ->whereNull('r.country')
            ->whereNotNull('r.cost')
            ->sum('r.cost');
        $summary['est_cost'] = $estCost;
        $summary['est_margin'] = $summary['spent'] - $estCost;

        return view('superadmin.comms.wallets', compact('wallets', 'totals', 'symbol', 'summary'));
    }

    public function adjust(Request $request, School $school)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|not_in:0',
            'notes'  => 'required|string|max:255',
        ]);

        $this->walletService->adjust(
            $school,
            round((float) $validated['amount'], 2),
            Auth::id(),
            $validated['notes']
        );

        return back()->with('success', "Wallet adjusted for {$school->name}.");
    }
}
