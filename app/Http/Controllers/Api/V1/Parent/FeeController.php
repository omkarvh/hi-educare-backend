<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Http\Resources\FeeInvoiceResource;
use App\Exceptions\MpesaAuthException;
use App\Exceptions\MpesaRequestException;
use App\Models\OnlinePaymentRecord;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\FeeDeposit;
use App\Models\Gateway;
use App\Services\GatewayManager;
use App\Services\FeePaymentService;
use App\Services\Fees\FeeReceiptPdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;

class FeeController extends Controller
{
    /**
     * Gateways the parent app completes with a NATIVE SDK / native screen.
     * Everything else is a redirect / form-POST gateway and is completed in
     * the branded in-app checkout webview via the signed bridge — so the user
     * never leaves the app. Keep in sync with fee_screen.dart's native list.
     */
    private const APP_NATIVE_GATEWAYS = [
        'razorpay', 'stripe', 'flutterwave', 'paypal', 'payumoney', 'cashfree', 'upiqr', 'mpesa',
    ];

    /**
     * Get a list of fee invoices and a summary for the student.
     */
    public function index(Request $request)
    {
        $request->validate(['student_id' => 'required|exists:students,id']);
        $studentId = $request->input('student_id');

        $feeInvoicesQuery = StudentFee::where('student_id', $studentId);

        // Calculate Totals
        $totalFee = (float) $feeInvoicesQuery->clone()->sum('total_amount');
        $totalPaid = (float) $feeInvoicesQuery->clone()->sum('paid_amount');
        $totalDue = (float) $feeInvoicesQuery->clone()->sum('due_amount');

        // Get the detailed invoices
        $feeInvoices = $feeInvoicesQuery->with(['feeGroup', 'items.feeType'])->latest()->get();

        return response()->json([
            'summary' => [
                'total_fee' => $totalFee,
                'total_paid' => $totalPaid,
                'total_due' => $totalDue,
            ],
            'invoices' => FeeInvoiceResource::collection($feeInvoices),
        ]);
    }



    /**
     * Get a combined list of online and offline payment transactions.
     */
    public function history(Request $request)
    {
        $request->validate(['student_id' => 'required|exists:students,id']);
        $studentId = $request->input('student_id');

        // 1. Fetch offline payments — include reverted (soft-deleted) deposits so
        // the app can show what happened instead of the row silently vanishing.
        $offlinePayments = FeeDeposit::withTrashed()->with('studentFee.feeGroup')
            ->whereHas('studentFee', function ($q) use ($studentId) {
                $q->where('student_id', $studentId);
            })
            ->get();

        // 2. Fetch online payments (Successful or Pending Verification)
        $onlinePayments = OnlinePaymentRecord::with('studentFee.feeGroup')
            ->whereIn('status', ['successful', 'pending_verification'])
            ->whereHas('studentFee', function ($q) use ($studentId) {
                $q->where('student_id', $studentId);
            })
            ->get();

        // Deposits keyed by transaction_id — detects online payments whose deposit
        // was reverted (soft-deleted) by the school.
        $depositsByTxn = $offlinePayments->filter(fn ($d) => filled($d->transaction_id))
            ->keyBy('transaction_id');
        $onlineTxnIds = $onlinePayments->pluck('transaction_id')->filter()->flip();

        // 3. Format offline payments
        $formattedOffline = $offlinePayments
            // A reverted online payment is already shown via its OnlinePaymentRecord
            // row — skip the trashed deposit twin to avoid duplicate "Reverted" rows.
            ->reject(fn ($d) => $d->trashed() && filled($d->transaction_id) && isset($onlineTxnIds[$d->transaction_id]))
            ->map(function ($deposit) {
                return [
                    'receipt_no'      => $deposit->receipt_no,
                    'date'            => $deposit->payment_date->toIso8601String(),
                    'fee_group'       => $deposit->studentFee->feeGroup->name ?? 'N/A',
                    'mode'            => $deposit->payment_mode,
                    'amount'          => (float) $deposit->amount,
                    'status'          => $deposit->trashed() ? 'Reverted' : 'Successful',
                    'fee_deposit_id'  => $deposit->trashed() ? null : $deposit->id,
                    'source'          => 'offline',
                ];
            })->values();

        // 4. Format online payments
        $formattedOnline = $onlinePayments->map(function ($record) use ($depositsByTxn) {
            $status = $record->status === 'pending_verification' ? 'Verification Pending' : ucfirst($record->status);
            if ($record->status === 'successful' && filled($record->transaction_id)) {
                $deposit = $depositsByTxn->get($record->transaction_id);
                if ($deposit && $deposit->trashed()) {
                    $status = 'Reverted';
                }
            }

            return [
                'receipt_no'      => $record->transaction_id ?? $record->order_id,
                'date'            => $record->updated_at->toIso8601String(),
                'fee_group'       => $record->studentFee->feeGroup->name ?? 'N/A',
                'mode'            => 'Online',
                'amount'          => (float) $record->amount,
                'status'          => $status,
                'fee_deposit_id'  => null,
                'source'          => 'online',
            ];
        });

        // 5. Merge and sort by date
        $allTransactions = $formattedOffline->merge($formattedOnline)->sortByDesc('date');

        return response()->json(['data' => $allTransactions->values()->all()]);
    }


    /**
     * Create Order API - Returns JSON for Native App Handling
     */
    public function createOrder(Request $request)
    {
        // 1. Validate
        $request->validate([
            'student_fee_id' => 'required|exists:student_fees,id',
            'amount' => 'required|numeric|min:1',
            'phone_number' => 'nullable|string|max:20', // Required for M-Pesa, optional for others
        ]);

        $studentFee = StudentFee::with('student.school')->findOrFail($request->student_fee_id);
        $school = $studentFee->student->school;

        // 2. Calculate Charges
        try {
            $gatewayResult = (new GatewayManager())->forSchool($school);

            if (!$gatewayResult) {
                return response()->json(['message' => 'Payment gateway not configured.'], 500);
            }

            $credentials = $gatewayResult['credentials'];
            $gatewayName = $gatewayResult['name']; // e.g., 'UpiQr'
            $flow = \App\Services\GatewayRegistry::schemaFor($gatewayName)['flow'] ?? 'js_modal';

            $amountToPay = (float) $request->amount;

            // --- FIX START: Safely get the Gateway ID ---
            // The gateway manager returns an instance/name. We query the DB to get the ID for pivot table lookup.
            $gatewayModel = Gateway::where('name', $gatewayName)->first();

            $gatewayCharge = 0;
            if ($gatewayModel) {
                $chargeSettings = $school->gateways()->where('gateways.id', $gatewayModel->id)->first();

                if ($chargeSettings && $chargeSettings->pivot->charge_amount > 0) {
                    $gatewayCharge = ($chargeSettings->pivot->charge_type == 'percentage')
                        ? ($amountToPay * $chargeSettings->pivot->charge_amount) / 100
                        : $chargeSettings->pivot->charge_amount;
                }
            }
            // --- FIX END ---

            $totalAmount = round($amountToPay + $gatewayCharge, 2);

            // 3. Create DB Record
            $receiptId = 'FEE_APP_' . $studentFee->id . '_' . time();

            // Logic specifically for Manual UPI QR
            if ($gatewayName === 'UpiQr') {
                $upiId = $credentials['key_id'];
                $merchantName = $credentials['key_secret'];
                $transactionNote = "Fee " . $receiptId;

                // Generate UPI Intent String
                $currencyCode = $school->currency_code ?? platform_currency_code();
                $upiString = "upi://pay?pa={$upiId}&pn=" . urlencode($merchantName) .
                    "&am={$totalAmount}&cu={$currencyCode}&tr={$receiptId}&tn=" . urlencode($transactionNote);

                // Use a public API to generate QR image URL for the app to display
                $qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($upiString);

                // Create Pending Record
                OnlinePaymentRecord::create([
                    'school_id' => $school->id,
                    'student_fee_id' => $studentFee->id,
                    'order_id' => $receiptId,
                    'amount' => $amountToPay,
                    'gateway_charge' => $gatewayCharge,
                    'total_amount' => $totalAmount,
                    'currency' => $currencyCode,
                    'status' => 'pending',
                ]);

                return response()->json([
                    'gateway' => 'upiqr',
                    'order_id' => $receiptId,
                    'amount' => $totalAmount,
                    'upi_id' => $upiId,
                    'upi_string' => $upiString,
                    'qr_url' => $qrUrl
                ]);
            }

            // --- M-PESA STK PUSH FLOW ---
            if (stripos($gatewayName, 'Mpesa') !== false) {
                $phoneNumber = $request->input('phone_number');
                if (empty($phoneNumber)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Phone number is required for M-Pesa payments.',
                        'error_code' => 'MPESA_INVALID_PHONE',
                    ], 422);
                }

                // Duplicate pending guard (error handling #10)
                $existingPending = OnlinePaymentRecord::where('student_fee_id', $studentFee->id)
                    ->where('status', 'pending')
                    ->where('created_at', '>=', now()->subMinutes(5))
                    ->first();

                if ($existingPending) {
                    return response()->json([
                        'gateway' => 'mpesa',
                        'order_id' => $existingPending->order_id,
                        'stk_push_sent' => true,
                        'message' => 'A payment request is already pending. Check your phone for the M-Pesa prompt.',
                    ]);
                }

                try {
                    $paymentGateway = $gatewayResult['gateway'];
                    $gatewayOrder = $paymentGateway->createOrder($totalAmount, $school->currency_code ?? 'KES', $receiptId, [
                        'phone_number' => $phoneNumber,
                        'description' => 'Fee Payment',
                        'callback_url' => route('webhooks.handle', ['provider' => 'mpesa']),
                    ]);

                    OnlinePaymentRecord::create([
                        'school_id' => $school->id,
                        'student_fee_id' => $studentFee->id,
                        'order_id' => $gatewayOrder['order_id'],
                        'amount' => $amountToPay,
                        'gateway_charge' => $gatewayCharge,
                        'total_amount' => $totalAmount,
                        'currency' => $school->currency_code ?? 'KES',
                        'status' => 'pending',
                    ]);

                    return response()->json([
                        'gateway' => 'mpesa',
                        'order_id' => $gatewayOrder['order_id'],
                        'amount' => $totalAmount,
                        'stk_push_sent' => true,
                        'message' => 'Check your phone for the M-Pesa payment prompt.',
                    ]);
                } catch (MpesaAuthException $e) {
                    Log::error('M-Pesa auth failed during createOrder: ' . $e->getMessage());
                    return response()->json([
                        'success' => false,
                        'message' => 'M-Pesa service temporarily unavailable. Please try again in a few minutes.',
                        'error_code' => 'MPESA_AUTH_FAILED',
                        'retry_allowed' => true,
                    ], 503);
                } catch (MpesaRequestException $e) {
                    Log::error('M-Pesa STK Push rejected: ' . $e->getMessage());
                    return response()->json([
                        'success' => false,
                        'message' => $e->getUserMessage(),
                        'error_code' => 'MPESA_PUSH_REJECTED',
                        'retry_allowed' => true,
                    ], 422);
                } catch (\InvalidArgumentException $e) {
                    return response()->json([
                        'success' => false,
                        'message' => $e->getMessage(),
                        'error_code' => 'MPESA_INVALID_PHONE',
                        'retry_allowed' => true,
                    ], 422);
                }
            }

            // Notes carry the fee context so gateways build the correct
            // parent-fee return URL (route('parent.fees.success')) rather than
            // the subscription one. (Previously passed [] — the redirect-gateway bug.)
            $notes = [
                'type' => 'fee_payment',
                'student_fee_id' => $studentFee->id,
                'school_id' => $school->id,
            ];

            // --- MANUAL flow (Bank Transfer / Mobile Money) → NATIVE payee screen ---
            // No external checkout URL exists; the app shows the bank details and
            // lets the parent upload proof. Fully API-driven — never a webview.
            if ($flow === 'manual') {
                $currencyCode = $school->currency_code ?? platform_currency_code();
                $paymentGateway = $gatewayResult['gateway'];
                $gatewayOrder = $paymentGateway->createOrder($totalAmount, $currencyCode, $receiptId, $notes);

                $record = OnlinePaymentRecord::create([
                    'school_id' => $school->id,
                    'student_fee_id' => $studentFee->id,
                    'order_id' => $gatewayOrder['order_id'],
                    'amount' => $amountToPay,
                    'gateway_charge' => $gatewayCharge,
                    'total_amount' => $totalAmount,
                    'currency' => $currencyCode,
                    'status' => 'pending',
                ]);

                return response()->json([
                    'success'         => true,
                    'gateway'         => strtolower($gatewayName),
                    'flow'            => 'manual',
                    'native'          => true,
                    'order_id'        => $record->order_id,
                    'amount'          => $totalAmount,
                    'currency'        => $currencyCode,
                    'currency_symbol' => $school->currency_symbol ?? $currencyCode,
                    'payee'           => $gatewayOrder['payee'] ?? [],
                    'instructions'    => $gatewayOrder['instructions'] ?? null,
                ]);
            }

            // --- NON-NATIVE (redirect / form-POST) GATEWAYS → in-app checkout bridge ---
            // The ~35 gateways without a native SDK are completed inside a branded
            // in-app webview. We create the order here (so the app has an order_id
            // to poll), stash the checkout target, and hand back a short-lived
            // SIGNED bridge URL the webview opens.
            if (!in_array(strtolower($gatewayName), self::APP_NATIVE_GATEWAYS, true)) {
                $paymentGateway = $gatewayResult['gateway'];
                $gatewayOrder = $paymentGateway->createOrder($totalAmount, $school->currency_code, $receiptId, $notes);

                $record = OnlinePaymentRecord::create([
                    'school_id' => $school->id,
                    'student_fee_id' => $studentFee->id,
                    'order_id' => $gatewayOrder['order_id'],
                    'amount' => $amountToPay,
                    'gateway_charge' => $gatewayCharge,
                    'total_amount' => $totalAmount,
                    'currency' => $school->currency_code,
                    'status' => 'pending',
                    'checkout_url' => $gatewayOrder['checkout_url'] ?? null,
                    'checkout_params' => $gatewayOrder['payu_params'] ?? null,
                ]);

                $bridgeUrl = URL::temporarySignedRoute(
                    'parent.fees.app-checkout',
                    now()->addMinutes(20),
                    ['order' => $record->order_id]
                );

                return response()->json([
                    'success'    => true,
                    'gateway'    => strtolower($gatewayName),
                    'flow'       => $flow,
                    'native'     => false,
                    'order_id'   => $record->order_id,
                    'amount'     => $totalAmount,
                    'currency'   => $school->currency_code,
                    'bridge_url' => $bridgeUrl,
                ]);
            }

            // Fallback for Razorpay/Stripe (native SDK gateways)
            $paymentGateway = $gatewayResult['gateway'];
            $gatewayOrder = $paymentGateway->createOrder($totalAmount, $school->currency_code, $receiptId, $notes);

            OnlinePaymentRecord::create([
                'school_id' => $school->id,
                'student_fee_id' => $studentFee->id,
                'order_id' => $gatewayOrder['order_id'],
                'amount' => $amountToPay,
                'gateway_charge' => $gatewayCharge,
                'total_amount' => $totalAmount,
                'currency' => $school->currency_code,
                'status' => 'pending',
            ]);

            return response()->json([
                'success' => true,
                'gateway' => strtolower($gatewayName),
                'flow' => $flow,
                'order_id' => $gatewayOrder['order_id'],
                'amount' => $totalAmount,
                'currency' => $school->currency_code,
                'credentials' => [
                    'key_id' => $credentials['key_id'] ?? null,
                    'key_secret' => $credentials['key_secret'] ?? null,
                    'client_secret' => $gatewayOrder['client_secret'] ?? null, // For Stripe
                ],
                'checkout_url' => $gatewayOrder['checkout_url'] ?? null,
                // Cashfree-specific
                'payment_session_id' => $gatewayOrder['payment_session_id'] ?? null,
                'is_production' => $gatewayOrder['is_production'] ?? false,
                // PayU-specific
                'payu_params' => $gatewayOrder['payu_params'] ?? null,
                'merchant_key' => $gatewayOrder['merchant_key'] ?? null,
            ]);
        } catch (\Exception $e) {
            Log::error("App Payment Error: " . $e->getMessage());
            $userFriendlyMsg = 'Problem in gateway configuration. Please contact school admin.';

            // If it's a validation or specific check we already did, it might have a cleaner message
            if ($e->getCode() == 422) {
                $userFriendlyMsg = $e->getMessage();
            }

            return response()->json(['message' => $userFriendlyMsg], 400);
        }
    }

    /**
     * Upload Proof API
     */
    public function uploadProof(Request $request)
    {
        $request->validate([
            'order_id' => 'required|exists:online_payment_records,order_id',
            'transaction_ref' => 'required|string',
            'proof_file' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        try {
            $record = OnlinePaymentRecord::where('order_id', $request->order_id)->firstOrFail();

            if ($request->hasFile('proof_file')) {
                $path = $request->file('proof_file')->store('payment_proofs', 'public');

                $record->update([
                    'transaction_id' => $request->transaction_ref,
                    'proof_file' => $path,
                    'status' => 'pending_verification',
                    'payment_mode' => 'UPI_APP_UPLOAD'
                ]);

                return response()->json(['success' => true, 'message' => 'Uploaded successfully']);
            }
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    /**
     * Verify Native Payment Result — Server-side verification via gateway API.
     *
     * SECURITY: Never trust client-side payment callbacks alone.
     * Always verify payment status server-side with the gateway before
     * marking as successful and processing fee deposits.
     */
    public function verifyPayment(Request $request)
    {
        $request->validate([
            'order_id' => 'required|string',
            'payment_id' => 'required|string',
            'provider' => 'required|string',
            'razorpay_signature' => 'nullable|string', // Razorpay sends this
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
            $gatewayResult = (new \App\Services\GatewayManager())->forSchool($school);
            $gateway = $gatewayResult['gateway'];

            // Each gateway knows which fields it needs to verify a payment.
            $verificationData = $gateway->verificationPayload($request);

            // Server-side verification with the payment gateway
            $isVerified = $gateway->verifyPayment($verificationData);

            if (!$isVerified) {
                Log::warning("Payment verification FAILED for order {$request->order_id}, provider: {$request->provider}");

                $record->update([
                    'transaction_id' => $request->payment_id,
                    'status' => 'pending_verification',
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Payment verification pending. Do not worry — if payment was deducted, it will be verified shortly.',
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
            return response()->json(['success' => false, 'message' => 'Verification failed. Please contact school admin.'], 400);
        }
    }

    /**
     * Poll M-Pesa STK Push status.
     *
     * Called by the Flutter app and web JS to check if the STK Push
     * has been completed via webhook. Includes stale-record reconciliation
     * that falls back to Safaricom's STK Query API.
     */
    public function mpesaStatus(Request $request): JsonResponse
    {
        $request->validate(['order_id' => 'required|string']);

        $record = OnlinePaymentRecord::with('studentFee.student.school')
            ->where('order_id', $request->order_id)
            ->first();

        if (!$record) {
            return response()->json([
                'status' => 'not_found',
                'message' => 'Payment record not found.',
            ], 404);
        }

        // If already resolved, return immediately
        if (in_array($record->status, ['successful', 'failed', 'expired'])) {
            return response()->json([
                'status' => $record->status,
                'message' => match ($record->status) {
                    'successful' => 'Payment completed successfully.',
                    'failed' => 'Payment was not completed. ' . ($record->admin_note ?? ''),
                    'expired' => 'Payment session expired. Please initiate a new payment.',
                    default => $record->status,
                },
            ]);
        }

        // Stale record reconciliation: if pending > 30 minutes, do a final STK Query
        if ($record->status === 'pending' && $record->created_at->diffInMinutes(now()) > 30) {
            try {
                $school = $record->studentFee->student->school;
                $gatewayResult = (new GatewayManager())->forSchool($school);

                if ($gatewayResult) {
                    $gateway = $gatewayResult['gateway'];
                    $isVerified = $gateway->verifyPayment(['checkout_request_id' => $record->order_id]);

                    if ($isVerified) {
                        DB::transaction(function () use ($record) {
                            $lockedRecord = OnlinePaymentRecord::where('id', $record->id)->lockForUpdate()->first();
                            if ($lockedRecord && $lockedRecord->status === 'pending') {
                                $lockedRecord->update([
                                    'status' => 'successful',
                                    'transaction_id' => $lockedRecord->order_id,
                                ]);
                                (new FeePaymentService())->processPayment(
                                    $lockedRecord->studentFee,
                                    $lockedRecord->amount,
                                    'Online - Mpesa',
                                    now(),
                                    $lockedRecord->order_id
                                );
                            }
                        });
                        return response()->json(['status' => 'successful', 'message' => 'Payment confirmed.']);
                    }
                }
            } catch (\Exception $e) {
                Log::warning("M-Pesa stale check failed for {$record->order_id}: {$e->getMessage()}");
            }

            $record->update(['status' => 'expired']);
            return response()->json([
                'status' => 'expired',
                'message' => 'Payment session expired. Please initiate a new payment.',
            ]);
        }

        // Still pending and within time window
        return response()->json([
            'status' => 'pending',
            'message' => 'Waiting for M-Pesa confirmation...',
        ]);
    }

    /**
     * Generic payment-status poll for ANY gateway (used by the in-app checkout
     * bridge flow). The webhook is the source of truth — it flips the record to
     * successful/failed; this just reports the current state. Mirrors mpesaStatus
     * but without the M-Pesa-specific STK query.
     */
    public function paymentStatus(Request $request): JsonResponse
    {
        $request->validate(['order_id' => 'required|string']);

        $record = OnlinePaymentRecord::where('order_id', $request->order_id)->first();

        if (!$record) {
            return response()->json(['status' => 'not_found', 'message' => 'Payment record not found.'], 404);
        }

        return response()->json([
            'status'  => $record->status,
            'message' => match ($record->status) {
                'successful'           => 'Payment completed successfully.',
                'failed'               => 'Payment was not completed.',
                'expired'              => 'Payment session expired.',
                'pending_verification' => 'Payment received — awaiting confirmation.',
                default                => 'Waiting for payment confirmation...',
            },
        ]);
    }

    /**
     * Stream a SERVER-rendered fee-receipt PDF for one recorded deposit.
     *
     * Receipts are tied to FeeDeposit rows (offline / reconciled payments) and
     * use the school's receipt template. The layout is owned by the backend so
     * it looks identical everywhere; the app only downloads and previews it.
     */
    public function downloadReceipt(Request $request, FeeDeposit $feeDeposit, FeeReceiptPdfService $pdfService)
    {
        $request->validate(['student_id' => 'required|integer|exists:students,id']);

        $student = $this->authorizeStudent($request);

        // The deposit must belong to this child and school.
        $feeDeposit->loadMissing('studentFee');
        abort_unless(
            $feeDeposit->school_id === $student->school_id
                && $feeDeposit->studentFee
                && (int) $feeDeposit->studentFee->student_id === (int) $student->id,
            404,
            'Receipt not found.'
        );

        $binary = $pdfService->portraitPdf($feeDeposit, $student->school);
        $name = 'Fee_Receipt_' . ($feeDeposit->receipt_no ?? $feeDeposit->id) . '.pdf';

        return response($binary, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $name . '"',
        ]);
    }

    /**
     * Resolve the requested child and confirm it belongs to this guardian.
     * Same convention as the other parent API controllers (Exam/PTM/OSM).
     */
    private function authorizeStudent(Request $request): Student
    {
        $studentId = (int) $request->input('student_id');
        $user = $request->user();

        $student = Student::with('school')
            ->where('id', $studentId)
            ->where('school_id', $user->school_id)
            ->where(function ($query) use ($user) {
                $query->where('guardian_email', $user->email)
                      ->orWhere('parent_email', $user->email)
                      ->orWhere('student_email', $user->email);
            })
            ->first();

        abort_unless($student !== null, 403, 'Unauthorized or student not found.');

        return $student;
    }
}
