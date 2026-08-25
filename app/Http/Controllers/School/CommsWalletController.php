<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\CommsCreditTransaction;
use App\Models\CommsTopupOrder;
use App\Models\Setting;
use App\Services\Comms\CommsTopupService;
use App\Services\Comms\CommsWalletService;
use App\Services\PlatformGatewayManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * School-facing Communication Wallet: balance, top-up (reusing the platform payment
 * gateways), transaction history, and low-balance alert settings. Channel-source
 * opt-in (use platform WhatsApp/SMS) is wired in W4.
 */
class CommsWalletController extends Controller
{
    public function __construct(
        private CommsWalletService $walletService,
        private CommsTopupService $topupService,
        private PlatformGatewayManager $gatewayManager
    ) {
    }

    public function index()
    {
        $school = Auth::user()->school;
        $wallet = $this->walletService->getOrCreateWallet($school);

        $transactions = CommsCreditTransaction::where('school_id', $school->id)
            ->latest()
            ->limit(100)
            ->get();

        $symbol = $this->currencySymbol();

        // Calculate KPIs
        $thirtyDaysAgo = \Carbon\Carbon::now()->subDays(30);
        
        $totalSpent30d = CommsCreditTransaction::where('school_id', $school->id)
            ->where('type', 'debit')
            ->where('created_at', '>=', $thirtyDaysAgo)
            ->sum('amount');

        $totalRecharge = CommsCreditTransaction::where('school_id', $school->id)
            ->whereIn('type', ['credit', 'refund'])
            ->sum('amount');

        $messagesSent = \App\Models\NotificationDeliverabilityLog::where('school_id', $school->id)
            ->where('status', 'sent')
            ->count();

        // Active platform gateways for the top-up payment-method picker — limited
        // to the ones a top-up can actually be completed with. Listing all 43
        // meant picking Cashfree/UPI QR/M-Pesa led to a dead checkout page.
        $paymentGateways = [];
        try {
            $paymentGateways = $this->gatewayManager->getActivePlatformGateways()
                ->pluck('name')
                ->filter(fn (string $name) => $this->supportsWalletTopup($name))
                ->values()
                ->all();
        } catch (\Throwable $e) {
            Log::warning('Comms wallet: could not list platform gateways: ' . $e->getMessage());
        }

        return view('school.comms.index', compact('school', 'wallet', 'transactions', 'symbol', 'totalSpent30d', 'totalRecharge', 'messagesSent', 'paymentGateways'));
    }

    /**
     * Create a gateway order for a wallet top-up and route to checkout.
     */
    public function createOrder(Request $request)
    {
        $request->validate([
            'amount'  => 'required|numeric|min:10|max:100000',
            'gateway' => 'nullable|string|max:50',
        ]);

        $school = Auth::user()->school;
        $amount = round((float) $request->amount, 2);

        $currencyCode = platform_currency_code();

        try {
            // Only gateways a top-up can actually be completed with — the same
            // filter the picker uses, re-applied here so a hand-crafted POST
            // can't start an order that dead-ends at checkout.
            $activeGateways = $this->gatewayManager->getActivePlatformGateways()
                ->filter(fn ($g) => $this->supportsWalletTopup($g->name))
                ->values();

            if ($activeGateways->isEmpty()) {
                Log::error('Comms top-up: no active platform gateway supports wallet top-up.');
                return back()->with('error', 'Online payment is currently unavailable. Please contact support.');
            }

            // The school may pick any supported gateway; anything else
            // (or no choice) falls back to the first supported one.
            $gateway = $activeGateways->first();
            if ($request->filled('gateway')) {
                $chosen = $activeGateways->first(
                    fn ($g) => strcasecmp($g->name, (string) $request->gateway) === 0
                );
                if (!$chosen) {
                    return back()->with('error', 'That payment method is not available for wallet top-ups. Please choose another.');
                }
                $gateway = $chosen;
            }
            $gatewayData = $this->gatewayManager->getInstanceByName($gateway->name);
            if (!$gatewayData) {
                return back()->with('error', 'Payment gateway configuration error.');
            }

            $paymentGateway = $gatewayData['gateway'];
            $receiptId = 'COMMS_' . $school->id . '_' . time();
            $notes = [
                'type'      => 'comms_topup',
                'school_id' => $school->id,
                // Gateways that leave the page must come back HERE, not to the
                // subscription success page. {order_id} is substituted by the
                // gateway where it supports the placeholder.
                'return_url' => route('school.comms.callback', ['order_id' => '{order_id}']),
            ];

            $gatewayOrder = $paymentGateway->createOrder($amount, $currencyCode, $receiptId, $notes);

            $order = $this->topupService->createOrder(
                $school,
                $amount,
                $gateway->name,
                $currencyCode,
                $gatewayOrder['order_id'],
                ['gateway_response' => $gatewayOrder]
            );

            return redirect()->route('school.comms.checkout.show', ['order' => $order->id]);
        } catch (\Exception $e) {
            Log::error('Comms top-up order creation failed: ' . $e->getMessage());
            return back()->with('error', 'Could not start the top-up. ' . $e->getMessage());
        }
    }

    /**
     * Render checkout for a pending top-up order.
     */
    public function showCheckout($orderId)
    {
        $order = CommsTopupOrder::where('id', $orderId)
            ->where('school_id', Auth::user()->school_id)
            ->firstOrFail();

        if ($order->status === CommsTopupOrder::STATUS_PAID) {
            return redirect()->route('school.comms.index')->with('message', 'This top-up is already credited.');
        }

        $school = $order->school;
        $user = Auth::user();
        $payload = $order->payload ?? [];
        $gatewayOrder = $payload['gateway_response'] ?? [];

        // Redirect-based gateways (Stripe Checkout, Flutterwave, etc.) hand us a
        // URL to send the browser to. Checked first because it is flow-agnostic.
        if (!empty($gatewayOrder['checkout_url'])) {
            return redirect()->away($gatewayOrder['checkout_url']);
        }

        // Everything else needs a gateway-specific script partial. This page used
        // to load the Razorpay SDK for EVERY gateway, so a Cashfree/UPI/M-Pesa
        // order rendered a Razorpay modal keyed with the wrong credentials.
        $scriptPartial = self::checkoutPartialFor($order->gateway_name);

        if (!$scriptPartial) {
            Log::warning("Comms checkout: no checkout partial for gateway {$order->gateway_name} (order {$order->id}).");

            return redirect()->route('school.comms.index')->with(
                'error',
                "{$order->gateway_name} can't be used for wallet top-ups yet. Please choose another payment method."
            );
        }

        $keyId = null;
        try {
            $gatewayData = $this->gatewayManager->getInstanceByName($order->gateway_name);
            $keyId = $gatewayData['credentials']['key_id'] ?? null;
        } catch (\Exception $e) {
            Log::warning('Comms checkout: could not fetch key_id: ' . $e->getMessage());
        }

        return view('school.comms.checkout', [
            'order'          => $order,
            'school'         => $school,
            'user'           => $user,
            'orderId'        => $order->provider_order_id,
            'amountInPaise'  => $gatewayOrder['amount'] ?? ($order->amount * 100),
            'keyId'          => $keyId,
            'currencyCode'   => $order->currency,
            'currencySymbol' => $this->currencySymbol(),
            'gatewayName'    => $order->gateway_name,
            'scriptPartial'  => $scriptPartial,
            // The raw createOrder() response, so each partial can read its own
            // extras (Cashfree's payment_session_id, PayU's params, ...) without
            // the controller growing a branch per gateway.
            'gatewayOrder'   => $gatewayOrder,
        ]);
    }

    /**
     * The Blade partial that drives this gateway's client-side checkout, or null
     * when we have none. Self-describing on purpose: dropping a new partial into
     * school/comms/checkout-scripts/ is all it takes to enable a gateway here,
     * and a gateway with no partial is filtered out of the picker upstream.
     */
    private static function checkoutPartialFor(string $gatewayName): ?string
    {
        $partial = 'school.comms.checkout-scripts.' . strtolower($gatewayName);

        return view()->exists($partial) ? $partial : null;
    }

    /**
     * Can a top-up actually be completed with this gateway? Redirect gateways
     * hand off to a hosted page; anything else needs a checkout partial.
     */
    private function supportsWalletTopup(string $gatewayName): bool
    {
        $className = "App\\Services\\Gateways\\{$gatewayName}Gateway";

        if (!class_exists($className)) {
            return false;
        }

        return $className::flow() === 'redirect' || self::checkoutPartialFor($gatewayName) !== null;
    }

    /**
     * Instant verification (JS callback) — verify the payment and credit the wallet.
     */
    public function verify(Request $request)
    {
        $request->validate([
            'order_id'     => 'required',
            'payment_data' => 'required|array',
        ]);

        try {
            // Resolve the order FIRST, then take the gateway from the ORDER — never
            // from the request. Trusting a caller-supplied `provider` let anyone
            // nominate a lenient gateway to validate a payment it never handled.
            $order = CommsTopupOrder::where('provider_order_id', $request->order_id)
                ->where('school_id', Auth::user()->school_id)
                ->firstOrFail();

            $gatewayData = $this->gatewayManager->getInstanceByName($order->gateway_name);
            if (!$gatewayData) {
                return response()->json(['success' => false, 'message' => 'Gateway not found'], 404);
            }

            $gateway = $gatewayData['gateway'];

            // Everything below arrives from the browser and is forgeable. Only a
            // gateway that checks a signature over our own order, or does a
            // server-to-server lookup, may credit from here. Manual/QR gateways
            // are credited by a human instead — see the wallet admin screen.
            if (!$gateway::supportsInstantVerify()) {
                Log::warning("Comms top-up: instant verify refused for gateway {$gatewayData['name']} (not signature-backed).");
                return response()->json([
                    'success' => false,
                    'message' => 'This payment method is confirmed manually. Your top-up will be credited once the payment is checked.',
                ], 422);
            }

            if (!$gateway->verifyPayment($request->payment_data)) {
                return response()->json(['success' => false, 'message' => 'Verification failed'], 400);
            }

            // Order-swap guard, asked of the gateway rather than hardcoded per
            // provider — a new gateway is covered the day it is added.
            $proofOrderId = $gateway->paymentOrderId($request->payment_data);
            if ($proofOrderId === null || $proofOrderId !== $order->provider_order_id) {
                Log::critical("Security Alert: Comms top-up order ID mismatch. School: {$order->school_id}, Expected: {$order->provider_order_id}, Got: " . var_export($proofOrderId, true));
                return response()->json(['success' => false, 'message' => 'Invalid Payment Data: Order ID Mismatch'], 400);
            }

            // Ask the GATEWAY what was actually paid. Passing $order->amount here
            // is what made the downstream amount check a no-op.
            $paidAmount = $gateway->fetchPaidAmount($request->payment_data);
            if ($paidAmount === null) {
                Log::error("Comms top-up: {$gatewayData['name']} could not confirm the paid amount for order {$order->id}.");
                return response()->json([
                    'success' => false,
                    'message' => 'We could not confirm the payment amount. If money was debited it will be credited automatically shortly.',
                ], 400);
            }

            $paymentId = $request->payment_data['razorpay_payment_id'] ?? $request->payment_data['session_id'] ?? 'unknown_' . time();

            if (!$this->topupService->creditTopup($order, $paymentId, 'instant', $request->payment_data, $paidAmount)) {
                return response()->json(['success' => false, 'message' => 'Payment could not be credited. Support has been notified.'], 400);
            }

            return response()->json(['success' => true, 'message' => 'Wallet topped up successfully!']);
        } catch (\Exception $e) {
            Log::error('Comms top-up verification error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Internal error'], 500);
        }
    }

    /**
     * Return landing for any gateway that leaves the page (Flutterwave's
     * status/tx_ref, Cashfree's order_id, ...).
     *
     * Deliberately shape-agnostic: the reference is whichever of the known
     * parameters is present, and everything after that is decided server-side.
     * The old version only understood Flutterwave, so a Cashfree return simply
     * fell through as "Invalid callback data".
     */
    public function handleGatewayCallback(Request $request)
    {
        $reference = $request->input('tx_ref')
            ?? $request->input('order_id')
            ?? $request->input('cf_order_id');

        if (!$reference) {
            return redirect()->route('school.comms.index')->with('error', 'Invalid callback data.');
        }

        // Only an explicit failure is treated as one. A missing status is normal
        // for gateways that just bounce the browser back — those are settled by
        // the server-side check below, not by the query string.
        $status = $request->input('status');
        if ($status !== null && !in_array(strtolower($status), ['successful', 'success', 'paid', 'ok'], true)) {
            return redirect()->route('school.comms.index')->with('error', 'Payment was cancelled or failed.');
        }

        $txId = $request->input('transaction_id') ?? $reference;

        try {
            $order = CommsTopupOrder::where('provider_order_id', $reference)->firstOrFail();
            if ($order->status === CommsTopupOrder::STATUS_PAID) {
                return redirect()->route('school.comms.index')->with('message', 'Top-up already credited.');
            }

            $gatewayData = $this->gatewayManager->getInstanceByName($order->gateway_name);
            if (!$gatewayData) {
                throw new \Exception("Gateway {$order->gateway_name} not configured.");
            }

            // A redirect callback is just a URL the browser was sent to — its query
            // string proves nothing on its own. Re-verify server-side, then take the
            // amount from the gateway, never from our own order row.
            $proof = ['transaction_id' => $txId, 'tx_ref' => $reference, 'order_id' => $reference];

            if ($gatewayData['gateway']->verifyPayment($proof)) {
                $paidAmount = $gatewayData['gateway']->fetchPaidAmount($proof);

                if ($paidAmount === null) {
                    // Verified as successful but the amount is unconfirmed. The
                    // signed webhook is the backup path and creditTopup() is
                    // idempotent, so waiting is safe — inventing a figure is not.
                    Log::warning("Comms top-up: {$order->gateway_name} verified order {$order->id} but could not report the amount; leaving it to the webhook.");
                    return redirect()->route('school.comms.index')
                        ->with('message', 'Payment received. Your balance will update as soon as the payment is confirmed.');
                }

                if ($this->topupService->creditTopup($order, (string) $txId, 'online_redirect', $request->all(), $paidAmount)) {
                    return redirect()->route('school.comms.index')->with('success', 'Payment successful! Wallet credited.');
                }

                return redirect()->route('school.comms.index')->with('error', 'Payment could not be credited. Please contact support.');
            }

            return redirect()->route('school.comms.index')->with('error', 'Payment verification failed.');
        } catch (\Exception $e) {
            Log::error('Comms top-up callback error: ' . $e->getMessage());
            return redirect()->route('school.comms.index')->with('error', 'Error processing payment.');
        }
    }

    /**
     * Save low-balance alert preferences.
     */
    public function updateSettings(Request $request)
    {
        $request->validate([
            'low_balance_threshold' => 'required|numeric|min:0',
            'auto_block'            => 'nullable|boolean',
        ]);

        $school = Auth::user()->school;
        $wallet = $this->walletService->getOrCreateWallet($school);
        $wallet->update([
            'low_balance_threshold' => round((float) $request->low_balance_threshold, 2),
            'auto_block'            => (bool) $request->boolean('auto_block'),
        ]);

        return back()->with('success', 'Wallet alert settings saved.');
    }

    /**
     * Set the per-channel sending source: school's own gateway vs platform (wallet).
     */
    public function updateChannelSource(Request $request)
    {
        $request->validate([
            'use_platform_whatsapp' => 'nullable|boolean',
            'use_platform_sms'      => 'nullable|boolean',
        ]);

        $school = Auth::user()->school;
        $wallet = $this->walletService->getOrCreateWallet($school);
        $wallet->update([
            'use_platform_whatsapp' => $request->boolean('use_platform_whatsapp'),
            'use_platform_sms'      => $request->boolean('use_platform_sms'),
        ]);

        return back()->with('success', 'Sending source updated. Platform sends use your wallet balance.');
    }

    public function paymentSuccess()
    {
        return redirect()->route('school.comms.index')->with('success', 'Your wallet has been topped up!');
    }

    private function currencySymbol(): string
    {
        return platform_currency_symbol();
    }

    private function setting(string $key, string $default): string
    {
        $settings = Cache::remember('platform_settings_all', 3600, fn() => Setting::all()->pluck('value', 'key'));
        return $settings->get($key, $default);
    }
}
