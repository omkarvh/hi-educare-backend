<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Exceptions\MpesaAuthException;
use App\Exceptions\MpesaRequestException;
use App\Models\OnlinePaymentRecord;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\FeeDeposit;
use App\Services\GatewayManager;
use App\Services\FeePaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class FeeController extends Controller
{
    public function index()
    {
        $studentId = Session::get('active_student_id');
        $student = Student::with([
            'studentFees.feeGroup',
            'studentFees.items' => function ($query) {
                // VISIBILITY FILTER: Only show items where demand_date is reached or null
                $query->where(function ($q) {
                    $q->whereNull('demand_date')
                        ->orWhereDate('demand_date', '<=', now());
                })->with('feeType');
            },
            'school'
        ])->findOrFail($studentId);
        $schoolGateway = $student->school->gateways()->wherePivot('is_active', true)->first();

        return view('parent.fees.index', compact('student', 'schoolGateway'));
    }

    public function showUpiCheckout($orderId)
    {
        try {
            $record = OnlinePaymentRecord::with('studentFee.student.school')->where('order_id', $orderId)->firstOrFail();

            $school = $record->studentFee->student->school;
            $gatewayResult = (new GatewayManager())->forSchool($school);
            $credentials = $gatewayResult['credentials'];

            $upiId = $credentials['key_id'];
            $merchantName = $credentials['key_secret'];

            $amount = $record->total_amount;
            $transactionNote = "Fee " . $record->order_id;

            $upiString = "upi://pay?pa={$upiId}&pn=" . urlencode($merchantName) .
                "&am={$amount}&cu={$record->currency}&tr={$record->order_id}&tn=" . urlencode($transactionNote);

            $qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($upiString);

            return view('parent.fees.checkout_upi', [
                'student' => $record->studentFee->student,
                'studentFee' => $record->studentFee,
                'amount' => $amount,
                'qrUrl' => $qrUrl,
                'upiString' => $upiString,
                'orderId' => $orderId,
                'merchantName' => $merchantName,
                'upiId' => $upiId
            ]);
        } catch (\Exception $e) {
            return redirect()->route('parent.fees.index')->with('error', 'Invalid Order ID.');
        }
    }

    public function createOrder(Request $request)
    {
        $request->validate([
            'student_fee_id' => 'required|exists:student_fees,id',
            'amount' => 'required|numeric|min:0.01',
            'phone_number' => 'nullable|string|max:20', // Required for M-Pesa, optional for others
        ]);

        $studentFee = StudentFee::with('student.school')->findOrFail($request->student_fee_id);
        $student = $studentFee->student;
        $school = $student->school;

        if (!$school->online_fee_payment_enabled) {
            return back()->with('error', 'Online payments are currently disabled by the school.');
        }

        $amountToPay = (float) $request->amount;

        if ($amountToPay > $studentFee->due_amount) {
            return back()->with('error', 'Payment amount cannot be greater than the due amount.');
        }

        try {
            $gatewayResult = (new GatewayManager())->forSchool($school);
            if (!$gatewayResult) {
                return back()->with('error', 'Online payments are not configured correctly.');
            }

            $paymentGateway = $gatewayResult['gateway'];
            $credentials = $gatewayResult['credentials'];
            $gatewayName = $gatewayResult['name'];

            // How this gateway wants to complete checkout (js_modal|redirect|stk|qr|manual).
            $flow = \App\Services\GatewayRegistry::schemaFor($gatewayName)['flow'] ?? 'js_modal';

            $schoolGatewaySettings = $school->gateways()->wherePivot('is_active', true)->first();
            $gatewayCharge = 0;
            if ($schoolGatewaySettings && $schoolGatewaySettings->pivot->charge_amount > 0) {
                $gatewayCharge = ($schoolGatewaySettings->pivot->charge_type == 'percentage')
                    ? ($amountToPay * $schoolGatewaySettings->pivot->charge_amount) / 100
                    : $schoolGatewaySettings->pivot->charge_amount;
            }
            $totalAmount = round($amountToPay + $gatewayCharge, 2);

            $receiptId = 'FEE_' . $studentFee->id . '_' . time();
            $notes = [
                'type' => 'fee_payment',
                'student_fee_id' => $studentFee->id,
                'school_id' => $school->id,
            ];

            $currencyCode = $school->currency_code ?? 'INR';

            // STK gateways (M-Pesa) create their order inside their own branch
            // below — they need the payer's phone number — so we don't create a
            // generic order/record here for that flow.
            if ($flow === 'stk') {
                $gatewayOrder = ['order_id' => $receiptId];
            } else {
                $gatewayOrder = $paymentGateway->createOrder($totalAmount, $currencyCode, $receiptId, $notes);

                OnlinePaymentRecord::create([
                    'school_id' => $school->id,
                    'student_fee_id' => $studentFee->id,
                    'order_id' => $gatewayOrder['order_id'],
                    'amount' => $amountToPay,
                    'gateway_charge' => $gatewayCharge,
                    'total_amount' => $totalAmount,
                    'currency' => $currencyCode,
                    'status' => 'pending',
                ]);
            }

            if (request()->wantsJson() || $request->has('native')) {
                return response()->json([
                    'success' => true,
                    'gateway' => $gatewayName,
                    'flow' => $flow,
                    'order_id' => $gatewayOrder['order_id'],
                    'amount' => $totalAmount,
                    'currency' => $currencyCode,
                    'credentials' => [
                        'key_id' => $credentials['key_id'] ?? null,
                        'client_secret' => $gatewayOrder['client_secret'] ?? null,
                    ],
                    'notes' => $notes,
                    'upi_string' => ($gatewayName === 'UpiQr' && isset($upiString)) ? $upiString : null,
                    'qr_url' => ($gatewayName === 'UpiQr' && isset($qrUrl)) ? $qrUrl : null,
                    // Cashfree-specific
                    'payment_session_id' => $gatewayOrder['payment_session_id'] ?? null,
                    'is_production' => $gatewayOrder['is_production'] ?? false,
                    // PayU-specific
                    'payu_params' => $gatewayOrder['payu_params'] ?? null,
                    'merchant_key' => $gatewayOrder['merchant_key'] ?? null,
                ]);
            }

            if ($flow === 'qr') {
                return redirect()->route('parent.fees.checkout.upi', ['order_id' => $gatewayOrder['order_id']]);
            } elseif ($flow === 'manual') {
                // Offline flow (Bank Transfer / manual Mobile Money): show payee
                // details + reference; the parent uploads proof, which the school
                // admin approves under Fees → Online Payments.
                return view('parent.fees.checkout_manual', [
                    'student'        => $student,
                    'studentFee'     => $studentFee,
                    'orderId'        => $gatewayOrder['order_id'],
                    'amount'         => $totalAmount,
                    'currencySymbol' => $school->currency_symbol ?? $currencyCode,
                    'payee'          => $gatewayOrder['payee'] ?? [],
                    'instructions'   => $gatewayOrder['instructions'] ?? null,
                ]);
            } elseif ($flow === 'stk') {
                // --- M-PESA STK PUSH FLOW ---
                $phoneNumber = $request->input('phone_number');
                if (empty($phoneNumber)) {
                    return back()->with('error', 'Phone number is required for M-Pesa payments.');
                }

                // Duplicate pending guard
                $existingPending = OnlinePaymentRecord::where('student_fee_id', $studentFee->id)
                    ->where('status', 'pending')
                    ->where('created_at', '>=', now()->subMinutes(5))
                    ->first();

                if ($existingPending) {
                    return view('parent.fees.checkout_mpesa', [
                        'student' => $student,
                        'studentFee' => $studentFee,
                        'orderId' => $existingPending->order_id,
                        'amount' => $existingPending->total_amount,
                        'currencySymbol' => $school->currency_symbol ?? 'KES',
                        'message' => 'A payment request is already pending. Check your phone for the M-Pesa prompt.',
                    ]);
                }

                try {
                    $mpesaGateway = $gatewayResult['gateway'];
                    $mpesaOrder = $mpesaGateway->createOrder($totalAmount, $school->currency_code ?? 'KES', $receiptId, [
                        'phone_number' => $phoneNumber,
                        'description' => 'Fee Payment',
                        'callback_url' => route('webhooks.handle', ['provider' => 'mpesa']),
                    ]);

                    OnlinePaymentRecord::create([
                        'school_id' => $school->id,
                        'student_fee_id' => $studentFee->id,
                        'order_id' => $mpesaOrder['order_id'],
                        'amount' => $amountToPay,
                        'gateway_charge' => $gatewayCharge,
                        'total_amount' => $totalAmount,
                        'currency' => $school->currency_code ?? 'KES',
                        'status' => 'pending',
                    ]);

                    return view('parent.fees.checkout_mpesa', [
                        'student' => $student,
                        'studentFee' => $studentFee,
                        'orderId' => $mpesaOrder['order_id'],
                        'amount' => $totalAmount,
                        'currencySymbol' => $school->currency_symbol ?? 'KES',
                        'message' => 'Check your phone for the M-Pesa payment prompt.',
                    ]);
                } catch (MpesaAuthException $e) {
                    Log::error('M-Pesa auth failed: ' . $e->getMessage());
                    return back()->with('error', 'M-Pesa service temporarily unavailable. Please try again in a few minutes.');
                } catch (MpesaRequestException $e) {
                    Log::error('M-Pesa STK Push rejected: ' . $e->getMessage());
                    return back()->with('error', $e->getUserMessage());
                } catch (\InvalidArgumentException $e) {
                    return back()->with('error', $e->getMessage());
                }
            } elseif ($flow === 'redirect') {
                // Some redirect gateways (e.g. PayU) require a form-POST with
                // signed params rather than a plain GET redirect.
                if (!empty($gatewayOrder['payu_params']) && !empty($gatewayOrder['checkout_url'])) {
                    return view('parent.fees.checkout_post', [
                        'action' => $gatewayOrder['checkout_url'],
                        'params' => $gatewayOrder['payu_params'],
                    ]);
                }
                if (!empty($gatewayOrder['checkout_url'])) {
                    return redirect()->away($gatewayOrder['checkout_url']);
                }
                throw new \Exception("Gateway [{$gatewayName}] did not return a checkout URL.");
            } else {
                // JS-modal gateways each need their own SDK. The page used to
                // hardcode `@if($gatewayName === 'Razorpay')`, so Cashfree — which
                // returns a payment_session_id instead of a checkout_url — landed
                // here and rendered nothing but "follow the payment instructions".
                $scriptPartial = 'parent.fees.checkout-scripts.' . strtolower($gatewayName);

                if (!view()->exists($scriptPartial)) {
                    Log::warning("Parent fee checkout: no checkout partial for gateway {$gatewayName}.");

                    return back()->with('error', "{$gatewayName} can't be used to pay online yet. Please contact the school.");
                }

                return view('parent.fees.checkout', [
                    'student' => $student,
                    'studentFee' => $studentFee,
                    'keyId' => $credentials['key_id'],
                    'orderId' => $gatewayOrder['order_id'],
                    'amountInPaise' => $gatewayOrder['amount'],
                    'baseAmount' => $amountToPay,
                    'gatewayCharge' => $gatewayCharge,
                    'totalAmount' => $totalAmount,
                    'currencyCode' => $currencyCode,
                    'currencySymbol' => $school->currency_symbol,
                    'gatewayName' => $gatewayName,
                    'scriptPartial' => $scriptPartial,
                    'gatewayOrder' => $gatewayOrder,
                ]);
            }
        } catch (\Exception $e) {
            Log::error("Parent Fee Order Creation Failed: " . $e->getMessage());
            $userFriendlyMsg = 'Problem in gateway configuration. Please contact school admin.';

            if (request()->wantsJson() || $request->has('native')) {
                return response()->json(['message' => $userFriendlyMsg], 400);
            }

            return back()->with('error', $userFriendlyMsg);
        }
    }

    public function uploadProof(Request $request)
    {
        $request->validate([
            'order_id' => 'required|exists:online_payment_records,order_id',
            'transaction_ref' => 'required|string|max:50',
            'proof_file' => 'required|image|mimes:jpeg,png,jpg,pdf|max:5120',
        ]);

        try {
            $record = OnlinePaymentRecord::where('order_id', $request->order_id)->first();

            if (!$record) {
                return back()->with('error', 'Payment record not found for this Order ID.');
            }

            if ($record->status === 'successful') {
                return redirect()->route('parent.fees.history')->with('message', 'This payment is already verified.');
            }

            if ($request->hasFile('proof_file')) {
                $fileName = time() . '_' . $request->file('proof_file')->getClientOriginalName();
                $path = $request->file('proof_file')->storeAs('payment_proofs', $fileName, 'public');

                $record->update([
                    'transaction_id' => $request->transaction_ref,
                    'proof_file' => $path,
                    'status' => 'pending_verification'
                ]);

                return redirect()->route('parent.fees.success')
                    ->with('payment_status', 'pending_verification');
            }
        } catch (\Exception $e) {
            Log::error("Proof Upload Failed: " . $e->getMessage());
            // ✅ THIS WILL SHOW THE REAL ERROR ON SCREEN
            return back()->with('error', 'Upload Error: ' . $e->getMessage());
        }

        return back()->with('error', 'File upload failed. Please select a valid file.');
    }

    public function paymentSuccess()
    {
        return view('parent.fees.success');
    }

    /**
     * Public payment-cancel return page (the app webview detects this URL and
     * closes). Kept minimal and session-free so it never bounces to login.
     */
    public function paymentCancel()
    {
        return response(
            '<!doctype html><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<div style="font-family:sans-serif;text-align:center;padding:40px">'
            . '<h3>Payment cancelled</h3><p>You can return to the app and try again.</p></div>',
            200
        )->header('Content-Type', 'text/html');
    }

    /**
     * In-app checkout bridge for the parent app (opened via a signed URL inside
     * the app's branded webview). Renders the stored checkout target for a
     * redirect / form-POST gateway order that the app's create-order already
     * created. The gateway then returns to route('parent.fees.success') — which
     * the app's webview detects — and the webhook confirms the payment.
     *
     * No session/auth is required: the signed URL (short TTL, order-scoped) is
     * the capability, minted only after the app authenticated via sanctum.
     */
    public function appCheckout(Request $request)
    {
        $record = OnlinePaymentRecord::where('order_id', $request->query('order'))->firstOrFail();

        // Already resolved — go straight to the success page the app detects.
        if (in_array($record->status, ['successful', 'pending_verification'], true)) {
            return redirect()->route('parent.fees.success');
        }

        $params = $record->checkout_params;

        // Form-POST gateways (PayU, Payfast, JazzCash, Paytm) auto-submit.
        if (!empty($params) && !empty($record->checkout_url)) {
            return view('parent.fees.checkout_post', [
                'action' => $record->checkout_url,
                'params' => is_array($params) ? $params : (json_decode($params, true) ?? []),
            ]);
        }

        // Plain redirect gateways.
        if (!empty($record->checkout_url)) {
            return redirect()->away($record->checkout_url);
        }

        // Never bounce to an auth-protected page inside the app webview — send
        // to the PUBLIC cancel page, which the app detects and closes on.
        return redirect()->route('parent.fees.cancel');
    }

    public function paymentHistory()
    {
        $studentId = Session::get('active_student_id');
        $student = Student::with('school')->findOrFail($studentId);

        // Include reverted (soft-deleted) deposits so parents can see what happened
        // instead of the payment silently disappearing from history.
        $offlinePayments = FeeDeposit::withTrashed()->with('studentFee.feeGroup')
            ->whereHas('studentFee', function ($query) use ($studentId) {
                $query->where('student_id', $studentId);
            })->get();

        $onlinePayments = OnlinePaymentRecord::with('studentFee.feeGroup')
            ->whereHas('studentFee', function ($query) use ($studentId) {
                $query->where('student_id', $studentId);
            })->get();

        // Deposits keyed by transaction_id — used to detect online payments whose
        // deposit was reverted (soft-deleted) by the school.
        $depositsByTxn = $offlinePayments->filter(fn ($d) => filled($d->transaction_id))
            ->keyBy('transaction_id');
        $onlineTxnIds = $onlinePayments->pluck('transaction_id')->filter()->flip();

        $formattedOffline = $offlinePayments
            // A reverted online payment is already shown via its OnlinePaymentRecord
            // row — skip the trashed deposit twin to avoid duplicate "Reverted" rows.
            ->reject(fn ($d) => $d->trashed() && filled($d->transaction_id) && isset($onlineTxnIds[$d->transaction_id]))
            ->map(function ($deposit) {
                return (object) [
                    'id'         => $deposit->id,
                    'receipt_no' => $deposit->receipt_no,
                    'date'       => $deposit->payment_date,
                    'group'      => $deposit->studentFee->feeGroup->name ?? 'N/A',
                    'mode'       => $deposit->payment_mode,
                    'is_online'  => false,
                    'amount'     => $deposit->amount,
                    'status'     => $deposit->trashed() ? 'reverted' : 'successful',
                ];
            })->toBase();

        $formattedOnline = $onlinePayments->map(function ($record) use ($depositsByTxn) {
            $statusLabel = $record->status;
            // Fix status label for history view
            if ($record->status === 'pending_verification') {
                $statusLabel = 'Verification Pending';
            } elseif ($record->status === 'successful' && filled($record->transaction_id)) {
                $deposit = $depositsByTxn->get($record->transaction_id);
                if ($deposit && $deposit->trashed()) {
                    $statusLabel = 'reverted';
                }
            }

            return (object) [
                'id'         => $record->id,
                'receipt_no' => $record->order_id,
                'date'       => $record->created_at,
                'group'      => $record->studentFee->feeGroup->name ?? 'N/A',
                'mode'       => 'Online',
                'is_online'  => true,
                'amount'     => $record->total_amount,
                'status'     => $statusLabel,
                'raw_status' => $record->status
            ];
        })->toBase();

        $allTransactions = $formattedOffline->merge($formattedOnline)->sortByDesc('date');

        return view('parent.fees.history', compact('student', 'allTransactions'));
    }

    public function verifyPayment(Request $request)
    {
        $request->validate([
            'order_id' => 'required|string',
            'payment_id' => 'required|string',
            'provider' => 'required|string',
            'razorpay_signature' => 'nullable|string',
        ]);

        try {
            $record = OnlinePaymentRecord::with('studentFee.student.school')
                ->where('order_id', $request->order_id)
                ->firstOrFail();

            if ($record->status === 'successful') {
                return response()->json(['success' => true, 'message' => 'Payment already verified.']);
            }

            // Resolve the school's active gateway for server-side verification
            $school = $record->studentFee->student->school;
            $gatewayResult = (new GatewayManager())->forSchool($school);
            $gateway = $gatewayResult['gateway'];

            // Each gateway knows which fields it needs to verify a payment.
            $verificationData = $gateway->verificationPayload($request);

            // Server-side verification with the payment gateway
            $isVerified = $gateway->verifyPayment($verificationData);

            if (!$isVerified) {
                Log::warning("Web Payment verification FAILED for order {$request->order_id}, provider: {$request->provider}");

                $record->update([
                    'transaction_id' => $request->payment_id,
                    'status' => 'pending_verification',
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Payment verification pending. If amount was deducted, it will be verified shortly.',
                ], 200);
            }

            // Verification passed — mark as successful
            $record->update([
                'transaction_id' => $request->payment_id,
                'status' => 'successful',
            ]);

            // Process the actual fee payment to update ledger and totals
            (new \App\Services\FeePaymentService())->processPayment(
                $record->studentFee,
                $record->amount,
                'Online - ' . ucfirst($request->provider),
                now(),
                $request->payment_id
            );

            return response()->json([
                'success' => true,
                'message' => 'Payment verified successfully.',
            ]);
        } catch (\Exception $e) {
            Log::error("Native Payment Verification Failed: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Verification failed.'], 400);
        }
    }

    /**
     * Handle PayU Money callback (surl/furl POST redirect).
     */
    public function payuCallback(Request $request)
    {
        $txnId = $request->input('txnid', '');
        $status = $request->input('status', '');

        Log::info("PayU Callback received for txnid: {$txnId}, status: {$status}");

        $record = OnlinePaymentRecord::with('studentFee.student.school')
            ->where('order_id', $txnId)
            ->first();

        if (!$record) {
            return redirect()->route('parent.fees.index')
                ->with('error', 'Payment record not found.');
        }

        if ($status === 'success' && $record->status !== 'successful') {
            // Verify with the gateway
            $school = $record->studentFee->student->school;
            $gatewayResult = (new GatewayManager())->forSchool($school);
            $gateway = $gatewayResult['gateway'];

            if ($gateway->verifyPayment($request->all())) {
                $record->update([
                    'transaction_id' => $request->input('mihpayid', ''),
                    'status' => 'successful',
                ]);

                (new \App\Services\FeePaymentService())->processPayment(
                    $record->studentFee,
                    $record->amount,
                    'Online - PayU Money',
                    now(),
                    $request->input('mihpayid', '')
                );

                return redirect()->route('parent.fees.index')
                    ->with('success', 'Payment completed successfully!');
            }

            return redirect()->route('parent.fees.index')
                ->with('error', 'Payment verification failed. If amount was deducted, it will be refunded.');
        }

        return redirect()->route('parent.fees.index')
            ->with('error', 'Payment was not successful. Status: ' . $status);
    }

    /**
     * Handle Cashfree callback (return_url redirect).
     */
    public function cashfreeCallback(Request $request)
    {
        $orderId = $request->input('order_id', '');

        Log::info("Cashfree Callback received for order_id: {$orderId}");

        $record = OnlinePaymentRecord::with('studentFee.student.school')
            ->where('order_id', $orderId)
            ->first();

        if (!$record) {
            return redirect()->route('parent.fees.index')
                ->with('error', 'Payment record not found.');
        }

        if ($record->status !== 'successful') {
            // Verify with the gateway
            $school = $record->studentFee->student->school;
            $gatewayResult = (new GatewayManager())->forSchool($school);
            $gateway = $gatewayResult['gateway'];

            if ($gateway->verifyPayment(['order_id' => $orderId])) {
                $record->update([
                    'transaction_id' => $orderId,
                    'status' => 'successful',
                ]);

                (new \App\Services\FeePaymentService())->processPayment(
                    $record->studentFee,
                    $record->amount,
                    'Online - Cashfree',
                    now(),
                    $orderId
                );

                return redirect()->route('parent.fees.index')
                    ->with('success', 'Payment completed successfully!');
            }

            return redirect()->route('parent.fees.index')
                ->with('error', 'Payment verification failed. If amount was deducted, it will be refunded.');
        }

        return redirect()->route('parent.fees.index')
            ->with('success', 'Payment already recorded.');
    }

    /**
     * Poll M-Pesa STK Push status (web portal version).
     */
    public function mpesaStatus(Request $request): JsonResponse
    {
        $request->validate(['order_id' => 'required|string']);

        $record = OnlinePaymentRecord::with('studentFee.student.school')
            ->where('order_id', $request->order_id)
            ->first();

        if (!$record) {
            return response()->json(['status' => 'not_found', 'message' => 'Payment record not found.'], 404);
        }

        if (in_array($record->status, ['successful', 'failed', 'expired'])) {
            return response()->json([
                'status' => $record->status,
                'message' => match ($record->status) {
                    'successful' => 'Payment completed successfully.',
                    'failed' => 'Payment was not completed.',
                    'expired' => 'Payment session expired.',
                    default => $record->status,
                },
            ]);
        }

        // Stale record reconciliation
        if ($record->status === 'pending' && $record->created_at->diffInMinutes(now()) > 30) {
            try {
                $school = $record->studentFee->student->school;
                $gatewayResult = (new GatewayManager())->forSchool($school);
                if ($gatewayResult) {
                    $isVerified = $gatewayResult['gateway']->verifyPayment(['checkout_request_id' => $record->order_id]);
                    if ($isVerified) {
                        DB::transaction(function () use ($record) {
                            $lockedRecord = OnlinePaymentRecord::where('id', $record->id)->lockForUpdate()->first();
                            if ($lockedRecord && $lockedRecord->status === 'pending') {
                                $lockedRecord->update(['status' => 'successful', 'transaction_id' => $lockedRecord->order_id]);
                                (new FeePaymentService())->processPayment(
                                    $lockedRecord->studentFee, $lockedRecord->amount, 'Online - Mpesa', now(), $lockedRecord->order_id
                                );
                            }
                        });
                        return response()->json(['status' => 'successful', 'message' => 'Payment confirmed.']);
                    }
                }
            } catch (\Exception $e) {
                Log::warning("M-Pesa stale check failed: {$e->getMessage()}");
            }

            $record->update(['status' => 'expired']);
            return response()->json(['status' => 'expired', 'message' => 'Payment session expired.']);
        }

        return response()->json(['status' => 'pending', 'message' => 'Waiting for M-Pesa confirmation...']);
    }
}
