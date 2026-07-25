<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Models\Gateway;
use App\Models\School;
use App\Models\SubscriptionOrder;
use App\Models\Subscription;
use App\Models\Plan;
use App\Models\CommsTopupOrder;
use App\Services\GatewayManager;
use App\Services\GatewayRegistry;
use App\Services\PlatformGatewayManager;
use App\Services\Comms\CommsTopupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class WebhookController extends Controller
{
    public function __construct(private CommsTopupService $commsTopupService)
    {
    }

    /**
     * Unified Webhook Handler.
     * Standardizes how we identify schools and verify payments across providers.
     */
    public function handle(Request $request, string $provider)
    {
        Log::info("Incoming Webhook from {$provider}");

        // 1. Instantiate the Gateway
        $platformManager = new PlatformGatewayManager();
        $gatewayData = $platformManager->getInstanceByName(ucfirst($provider));

        if (!$gatewayData) {
            Log::error("Webhook Error: Unsupported or inactive provider {$provider}");
            return response()->json(['error' => 'Provider not found'], 404);
        }

        $gateway = $gatewayData['gateway'];
        $payload = $request->getContent();

        // 2. Resolve the signature header + verification strategy from the
        //    gateway's own schema — no hardcoded per-provider list.
        $webhookMeta = GatewayRegistry::metaFor($provider)['webhook'] ?? ['signature_header' => null, 'verify' => 'hmac'];
        $signatureHeader = $webhookMeta['signature_header'] ?? null;
        $signature = $signatureHeader ? ($request->header($signatureHeader) ?? '') : '';
        $verifyStrategy = $webhookMeta['verify'] ?? 'hmac';

        // 3. Verify signature, unless the gateway uses a different model
        //    (PayU verifies via response hash; M-Pesa has no HMAC signature).
        if (!in_array($verifyStrategy, ['none', 'response_hash'], true)
            && !$gateway->verifyWebhookSignature($payload, $signature)) {
            return response()->json(['error' => 'Invalid signature'], 400);
        }

        // 4. Extract metadata and process.
        $data = $request->all();

        // Bespoke handlers for the originally-wired gateways.
        $handled = match ($provider) {
            'stripe' => $this->handleStripeEvent($data),
            'razorpay' => $this->handleRazorpayEvent($data),
            'payumoney' => $this->handlePayuEvent($data, $gateway),
            'cashfree' => $this->handleCashfreeEvent($data),
            'mpesa' => $this->handleMpesaEvent($data),
            default => null,
        };

        if ($handled !== null) {
            return $handled;
        }

        // Generic path: any gateway that implements normalizeWebhook() is fully
        // wired with no controller changes. This is how NEW gateways plug in.
        $normalized = $gateway->normalizeWebhook($data, $request->headers->all());
        if ($normalized) {
            return $this->dispatchNormalized($normalized, $gatewayData['name']);
        }

        return response()->json(['status' => 'ignored']);
    }

    /**
     * Dispatch a gateway-normalized webhook result to the right processor.
     * Lets a new gateway support fee, subscription and top-up payments just
     * by returning a normalized array from normalizeWebhook().
     */
    protected function dispatchNormalized(array $n, string $providerName)
    {
        if (($n['status'] ?? 'success') !== 'success') {
            return response()->json(['status' => 'received']);
        }

        $purpose = $n['purpose'] ?? 'fee_payment';
        $meta = $n['meta'] ?? [];

        if ($purpose === 'subscription') {
            return $this->processSubscriptionPayment(
                $meta['school_id'] ?? null,
                $meta['plan_id'] ?? null,
                $n['order_id'] ?? null,
                $n['payment_id'] ?? null,
                $providerName,
                $n['amount'] ?? null
            );
        }

        if ($purpose === 'comms_topup') {
            return $this->processCommsTopup(
                $n['order_id'] ?? null,
                $n['payment_id'] ?? null,
                $providerName,
                $n['amount'] ?? null
            );
        }

        return $this->processFeeWebhook($n, $providerName);
    }

    /**
     * Generic fee-payment webhook processing (idempotent + amount-checked),
     * mirroring the bespoke Cashfree/M-Pesa handlers.
     */
    protected function processFeeWebhook(array $n, string $providerName)
    {
        $orderId = $n['order_id'] ?? null;
        $amount = $n['amount'] ?? null;

        if (!$orderId) {
            return response()->json(['status' => 'ignored']);
        }

        return DB::transaction(function () use ($orderId, $amount, $n, $providerName) {
            $record = \App\Models\OnlinePaymentRecord::where('order_id', $orderId)->lockForUpdate()->first();

            if (!$record) {
                Log::error("{$providerName} webhook: no OnlinePaymentRecord for order {$orderId}.");
                return response()->json(['status' => 'not_found'], 404);
            }

            if ($record->status === 'successful') {
                return response()->json(['status' => 'already_processed']);
            }

            if ($amount !== null && abs($record->total_amount - (float) $amount) > 0.01) {
                Log::critical("SECURITY: {$providerName} webhook amount mismatch for order {$orderId}. Expected {$record->total_amount}, got {$amount}.");
                return response()->json(['error' => 'Amount mismatch'], 400);
            }

            $record->update([
                'transaction_id' => $n['payment_id'] ?? $orderId,
                'status' => 'successful',
            ]);

            (new \App\Services\FeePaymentService())->processPayment(
                $record->studentFee,
                $record->amount,
                'Online - ' . $providerName,
                now(),
                $n['payment_id'] ?? $orderId
            );

            Log::info("{$providerName} webhook: fee payment processed for order {$orderId}.");
            return response()->json(['status' => 'success']);
        });
    }

    protected function handleStripeEvent(array $data)
    {
        if ($data['type'] === 'checkout.session.completed') {
            $session = $data['data']['object'];
            $metadata = $session['metadata'];

            if (($metadata['type'] ?? '') === 'subscription') {
                // SECURITY: Verify the amount paid matches the plan price
                $plan = \App\Models\Plan::find($metadata['plan_id']);
                $expectedAmount = $plan ? (($session['amount_total'] / 100) == $plan->price_monthly || ($session['amount_total'] / 100) == $plan->price_yearly) : false;

                if (!$expectedAmount) {
                    Log::critical("Security Alert: Stripe Webhook Amount Mismatch. Order: " . ($session['id'] ?? 'N/A'));
                    return response()->json(['error' => 'Amount mismatch'], 400);
                }

                return $this->processSubscriptionPayment(
                    $metadata['school_id'],
                    $metadata['plan_id'],
                    $session['id'],
                    $session['payment_intent'] ?? $session['id'],
                    'Stripe',
                    ($session['amount_total'] / 100)
                );
            }

            if (($metadata['type'] ?? '') === 'comms_topup') {
                return $this->processCommsTopup(
                    $session['id'],
                    $session['payment_intent'] ?? $session['id'],
                    'Stripe',
                    ($session['amount_total'] / 100)
                );
            }
        }
        return response()->json(['status' => 'received']);
    }

    protected function handleRazorpayEvent(array $data)
    {
        if ($data['event'] === 'order.paid') {
            $payload = $data['payload']['order']['entity'];
            $payment = $data['payload']['payment']['entity'];
            $notes = $payload['notes'];

            if (($notes['type'] ?? '') === 'subscription') {
                // SECURITY: Verify the amount paid (Razorpay amount is in paise)
                $plan = \App\Models\Plan::find($notes['plan_id']);
                $paidAmount = $payment['amount'] / 100;
                $expectedAmount = $plan ? ($paidAmount == $plan->price_monthly || $paidAmount == $plan->price_yearly) : false;

                if (!$expectedAmount) {
                    Log::critical("Security Alert: Razorpay Webhook Amount Mismatch. Order: " . ($payload['id'] ?? 'N/A'));
                    return response()->json(['error' => 'Amount mismatch'], 400);
                }

                return $this->processSubscriptionPayment(
                    $notes['school_id'],
                    $notes['plan_id'],
                    $payload['id'],
                    $payment['id'] ?? null,
                    'Razorpay',
                    $paidAmount
                );
            }

            if (($notes['type'] ?? '') === 'comms_topup') {
                return $this->processCommsTopup(
                    $payload['id'],
                    $payment['id'] ?? null,
                    'Razorpay',
                    $payment['amount'] / 100
                );
            }
        }
        return response()->json(['status' => 'received']);
    }

    /**
     * Handle PayU Money webhook/callback events.
     */
    protected function handlePayuEvent(array $data, $gateway)
    {
        // Verify the response hash
        if (!$gateway->verifyResponseHash($data)) {
            Log::error('PayU Webhook: Response hash verification failed.', ['txnid' => $data['txnid'] ?? 'unknown']);
            return response()->json(['error' => 'Hash verification failed'], 400);
        }

        $status = $data['status'] ?? '';
        $txnId = $data['txnid'] ?? '';
        $payuId = $data['mihpayid'] ?? '';
        $amount = (float) ($data['amount'] ?? 0);

        if ($status === 'success') {
            // Check if this is a subscription payment (udf3 = 'subscription')
            $type = $data['udf3'] ?? 'fee_payment';

            if ($type === 'subscription') {
                $schoolId = $data['udf2'] ?? null;
                $planId = $data['udf4'] ?? null; // If stored in udf4

                if ($schoolId && $planId) {
                    return $this->processSubscriptionPayment(
                        $schoolId,
                        $planId,
                        $txnId,
                        $payuId,
                        'PayuMoney',
                        $amount
                    );
                }
            }

            if ($type === 'comms_topup') {
                return $this->processCommsTopup($txnId, $payuId, 'PayuMoney', $amount);
            }

            // Fee payment — handled via the callback route in FeeController
            Log::info("PayU Webhook: Successful payment for txnid {$txnId}, amount {$amount}");
        } else {
            Log::warning("PayU Webhook: Payment status '{$status}' for txnid {$txnId}");
        }

        return response()->json(['status' => 'received']);
    }

    /**
     * Handle Cashfree webhook events.
     */
    protected function handleCashfreeEvent(array $data)
    {
        $eventType = $data['type'] ?? '';

        if ($eventType === 'PAYMENT_SUCCESS_WEBHOOK' || $eventType === 'ORDER_PAID') {
            $orderData = $data['data']['order'] ?? [];
            $paymentData = $data['data']['payment'] ?? [];

            $orderId = $orderData['order_id'] ?? '';
            $orderAmount = (float) ($orderData['order_amount'] ?? 0);
            $paymentId = $paymentData['cf_payment_id'] ?? '';
            $tags = $orderData['order_tags'] ?? [];

            $type = $tags['type'] ?? 'fee_payment';

            if ($type === 'subscription') {
                $schoolId = $tags['school_id'] ?? null;
                $planId = $tags['plan_id'] ?? null;

                if ($schoolId && $planId) {
                    return $this->processSubscriptionPayment(
                        $schoolId,
                        $planId,
                        $orderId,
                        (string) $paymentId,
                        'Cashfree',
                        $orderAmount
                    );
                }
            }

            if ($type === 'comms_topup') {
                return $this->processCommsTopup($orderId, (string) $paymentId, 'Cashfree', $orderAmount);
            }

            // Fee payment webhook — process the payment
            $studentFeeId = $tags['student_fee_id'] ?? null;
            if ($studentFeeId) {
                $record = \App\Models\OnlinePaymentRecord::where('order_id', $orderId)->first();
                if ($record && $record->status !== 'successful') {
                    // Verify amount matches
                    if (abs($record->total_amount - $orderAmount) > 0.01) {
                        Log::critical("Security Alert: Cashfree Webhook Amount Mismatch. Order: {$orderId}");
                        return response()->json(['error' => 'Amount mismatch'], 400);
                    }

                    $record->update([
                        'transaction_id' => (string) $paymentId,
                        'status' => 'successful',
                    ]);

                    (new \App\Services\FeePaymentService())->processPayment(
                        $record->studentFee,
                        $record->amount,
                        'Online - Cashfree',
                        now(),
                        (string) $paymentId
                    );

                    Log::info("Cashfree Webhook: Fee payment processed for order {$orderId}");
                }
            }
        }

        return response()->json(['status' => 'received']);
    }

    /**
     * Core logic to update subscription after successful payment.
     */
    protected function processSubscriptionPayment($schoolId, $planId, $orderId, $paymentId, $gateway, $verifiedAmount = null)
    {
        return DB::transaction(function () use ($schoolId, $planId, $orderId, $paymentId, $gateway, $verifiedAmount) {
            $school = School::findOrFail($schoolId);
            $plan = Plan::findOrFail($planId);

            // 1. Update/Create the Order
            $order = SubscriptionOrder::where('provider_order_id', $orderId)->first();
            if ($order) {
                $order->update([
                    'status' => 'paid',
                    'provider_payment_id' => $paymentId,
                    'gateway_name' => $gateway,
                ]);
            }

            // 2. Create the Subscription Record (History)
            Subscription::create([
                'school_id' => $schoolId,
                'plan_id' => $planId,
                'starts_at' => now(),
                'ends_at' => now()->addDays(30), // Should be dynamic based on billing cycle if stored
                'status' => 'active',
                'provider_payment_id' => $paymentId,
                'verification_method' => 'webhook',
                'amount' => $verifiedAmount, // Track the actual amount verified
            ]);

            // 3. Update School State
            $school->update([
                'plan_id' => $planId,
                'subscription_ends_at' => now()->addDays(30),
                'status' => 'active',
            ]);

            Log::info("Subscription activated for School ID: {$schoolId}, Plan: {$plan->name}");
            return response()->json(['status' => 'success']);
        });
    }

    /**
     * Credit a Communication Wallet top-up from a verified gateway webhook. Backup
     * path to the instant-verify endpoint; creditTopup() is idempotent and re-checks
     * the amount, so a duplicate webhook + verify cannot double-credit.
     */
    protected function processCommsTopup($providerOrderId, $paymentId, $gateway, $verifiedAmount = null)
    {
        $order = CommsTopupOrder::where('provider_order_id', $providerOrderId)->first();

        if (!$order) {
            Log::error("Comms webhook: no top-up order found for provider_order_id {$providerOrderId}");
            return response()->json(['status' => 'ignored']);
        }

        $this->commsTopupService->creditTopup($order, (string) $paymentId, 'webhook', null, $verifiedAmount !== null ? (float) $verifiedAmount : null);

        return response()->json(['status' => 'success']);
    }

    /**
     * Handle M-Pesa STK Push callback.
     *
     * Safaricom posts a JSON callback with the STK Push result.
     * Structure: { Body: { stkCallback: { MerchantRequestID, CheckoutRequestID, ResultCode, ResultDesc, CallbackMetadata } } }
     */
    protected function handleMpesaEvent(array $data)
    {
        try {
            $stkCallback = $data['Body']['stkCallback'] ?? null;

            if (!$stkCallback) {
                Log::error('M-Pesa webhook: Invalid callback structure — missing Body.stkCallback.', [
                    'received_keys' => array_keys($data),
                ]);
                return response()->json(['error' => 'Invalid callback structure'], 400);
            }

            $checkoutRequestId = $stkCallback['CheckoutRequestID'] ?? null;
            $resultCode        = (int) ($stkCallback['ResultCode'] ?? -1);
            $resultDesc        = $stkCallback['ResultDesc'] ?? 'No description';

            if (!$checkoutRequestId) {
                Log::error('M-Pesa webhook: Missing CheckoutRequestID in callback.');
                return response()->json(['error' => 'Missing CheckoutRequestID'], 400);
            }

            Log::info("M-Pesa webhook received for {$checkoutRequestId}: ResultCode={$resultCode}, Desc={$resultDesc}");

            return DB::transaction(function () use ($checkoutRequestId, $resultCode, $resultDesc, $stkCallback) {
                $record = \App\Models\OnlinePaymentRecord::where('order_id', $checkoutRequestId)
                    ->lockForUpdate()
                    ->first();

                if (!$record) {
                    Log::error("M-Pesa webhook: No OnlinePaymentRecord for CheckoutRequestID {$checkoutRequestId}.");
                    return response()->json(['status' => 'not_found'], 404);
                }

                // Idempotency: already processed
                if ($record->status === 'successful') {
                    Log::info("M-Pesa webhook: Already processed {$checkoutRequestId}.");
                    return response()->json(['status' => 'already_processed']);
                }

                if ($resultCode !== 0) {
                    // Payment failed / cancelled / timed out
                    $record->update([
                        'status' => 'failed',
                        'admin_note' => "M-Pesa: {$resultDesc} (Code: {$resultCode})",
                    ]);
                    Log::info("M-Pesa webhook: Payment FAILED for {$checkoutRequestId}. Code={$resultCode}, Desc={$resultDesc}");
                    return response()->json(['status' => 'received']);
                }

                // ResultCode === 0: Payment successful
                // Extract amount from CallbackMetadata
                $callbackAmount = null;
                $mpesaReceiptNumber = null;
                $metadata = $stkCallback['CallbackMetadata']['Item'] ?? [];

                foreach ($metadata as $item) {
                    if (($item['Name'] ?? '') === 'Amount') {
                        $callbackAmount = (float) ($item['Value'] ?? 0);
                    }
                    if (($item['Name'] ?? '') === 'MpesaReceiptNumber') {
                        $mpesaReceiptNumber = $item['Value'] ?? null;
                    }
                }

                // Security: amount verification
                if ($callbackAmount !== null && abs($record->total_amount - $callbackAmount) > 0.01) {
                    Log::critical("SECURITY: M-Pesa amount mismatch for {$checkoutRequestId}. Expected: {$record->total_amount}, Got: {$callbackAmount}");
                    $record->update([
                        'status' => 'failed',
                        'admin_note' => "SECURITY: Amount mismatch. Expected {$record->total_amount}, received {$callbackAmount}.",
                    ]);
                    return response()->json(['error' => 'Amount mismatch'], 400);
                }

                // Mark as successful
                $record->update([
                    'transaction_id' => $mpesaReceiptNumber ?? $checkoutRequestId,
                    'status' => 'successful',
                ]);

                // Process the actual fee payment
                (new \App\Services\FeePaymentService())->processPayment(
                    $record->studentFee,
                    $record->amount,
                    'Online - Mpesa',
                    now(),
                    $mpesaReceiptNumber ?? $checkoutRequestId
                );

                Log::info("M-Pesa webhook: Payment PROCESSED for {$checkoutRequestId}. Receipt: {$mpesaReceiptNumber}");
                return response()->json(['status' => 'success']);
            });
        } catch (\Throwable $e) {
            Log::critical("M-Pesa webhook UNHANDLED ERROR: {$e->getMessage()}", [
                'exception' => $e,
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }
}
