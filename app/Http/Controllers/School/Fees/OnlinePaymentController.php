<?php

namespace App\Http\Controllers\School\Fees;

use App\Http\Controllers\Controller;
use App\Models\OnlinePaymentRecord;
use App\Services\FeePaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class OnlinePaymentController extends Controller
{
    /**
     * Display a list of all online payment records.
     */
    public function index()
    {
        // Fetch records sorted by latest first
        $paymentRecords = OnlinePaymentRecord::with('studentFee.student')->latest()->get();
        return view('school.fees.online-payments.index', compact('paymentRecords'));
    }

    /**
     * Manually approve a pending, verification-pending, or failed payment.
     */
    public function approvePayment(Request $request, OnlinePaymentRecord $paymentRecord)
    {
        $request->validate(['transaction_id' => 'required|string']);

        // Only allow approval for non-successful payments
        if ($paymentRecord->status === 'successful') {
            return redirect()->back()->with('error', 'This payment has already been marked as successful.');
        }

    $paymentRecord->update([
        'status' => 'successful',
        'transaction_id' => $request->transaction_id,
        'admin_note' => null, 
    ]);

    (new FeePaymentService())->processPayment(
        $paymentRecord->studentFee,
        $paymentRecord->amount,
        'Online - ' . ($paymentRecord->proof_file ? 'UPI QR Verified' : 'Manual Approval'),
        now(),
        $request->transaction_id
    );
    
    // CHANGE THIS LINE
    return redirect()->back()->with('success', 'Payment approved, receipt generated, and parent has been notified!');
}

    /**
     * Reject a payment (useful for invalid screenshots or mismatches).
     */
    public function rejectPayment(Request $request, OnlinePaymentRecord $paymentRecord)
    {
        $request->validate(['admin_note' => 'required|string']);

        if ($paymentRecord->status === 'successful') {
            return redirect()->back()->with('error', 'Cannot reject a payment that is already successful.');
        }

        $paymentRecord->update([
            'status' => 'failed',
            'admin_note' => $request->admin_note
        ]);

        return redirect()->back()->with('success', 'Payment marked as rejected.');
    }
}