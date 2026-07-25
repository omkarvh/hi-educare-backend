<?php

namespace App\Http\Controllers;

use App\Models\FeeDeposit;
use Illuminate\Http\Request;

class ReceiptVerificationController extends Controller
{
    /**
     * Display a public verification page for a fee receipt.
     *
     * @param string $receipt_no The unique receipt number to verify.
     * @return \Illuminate\View\View
     */
    public function verify($receipt_no)
    {
        // Find the fee deposit by its unique receipt number.
        // Eager load relationships for efficiency.
        $deposit = FeeDeposit::where('receipt_no', $receipt_no)
            ->with('studentFee.student', 'school')
            ->first();

        // Pass the deposit (or null if not found) to the view.
        return view('public.verify-receipt', compact('deposit'));
    }
}