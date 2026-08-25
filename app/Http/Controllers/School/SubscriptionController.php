<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Setting;
use App\Models\SubscriptionOrder;
use App\Models\Subscription;
use App\Models\School;
use App\Services\PlatformGatewayManager;
use App\Services\GatewayManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Services\SubscriptionService;

class SubscriptionController extends Controller
{
    protected $subscriptionService;
    protected $gatewayManager;

    public function __construct(SubscriptionService $subscriptionService, PlatformGatewayManager $gatewayManager)
    {
        $this->subscriptionService = $subscriptionService;
        $this->gatewayManager = $gatewayManager;

        // Ensure only verified users can manage subscriptions if verification is enabled
        $this->middleware('verified');
    }
    /**
     * Display the subscription management page.
     */
    public function index()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $school = $user->school()->with('plan')->first();
        $plans = Plan::all();

        $platformSettings = Cache::remember('platform_settings_all', 3600, fn() => Setting::all()->pluck('value', 'key'));
        $platformCurrencySymbol = $platformSettings->get('currency_symbol', '$');

        // Check for any pending verification orders
        $pendingOrder = SubscriptionOrder::where('school_id', $school->id)
            ->where('status', 'pending_verification')
            ->latest()
            ->first();

        return view('school.subscription.index', compact('school', 'plans', 'platformCurrencySymbol', 'pendingOrder'));
    }

    /**
     * Create a payment order and direct the user to the correct checkout flow.
     * Used when a default platform gateway is active.
     */
    public function createOrder(Request $request)
    {
        $request->validate([
            'plan_id' => 'required|exists:plans,id',
            'type' => 'required|in:monthly,yearly',
        ]);

        $plan = Plan::findOrFail($request->plan_id);
        $school = Auth::user()->school;
        $user = Auth::user();
        $amount = ($request->type === 'monthly') ? $plan->price_monthly : $plan->price_yearly;

        $platformSettings = Cache::remember('platform_settings_all', 3600, fn() => Setting::all()->pluck('value', 'key'));
        $platformCurrencyCode = $platformSettings->get('currency_code', 'USD');
        $platformCurrencySymbol = $platformSettings->get('currency_symbol', '$');

        try {
            $gatewayManager = $this->gatewayManager;
            $activeGateways = $gatewayManager->getActivePlatformGateways();

            if ($activeGateways->isEmpty()) {
                Log::error("CRITICAL: No active global platform gateway is configured.");
                return back()->with('error', 'The online payment system is currently unavailable.');
            }

            // Default to the first active gateway if not specified
            $gateway = $activeGateways->first();
            $gatewayData = $gatewayManager->getInstanceByName($gateway->name);

            if (!$gatewayData) {
                return back()->with('error', 'Payment gateway configuration error.');
            }

            return $this->initiatePayment($gatewayData, $plan, $school, $user, $amount, $platformCurrencyCode, $platformCurrencySymbol);
        } catch (\Exception $e) {
            Log::error("Subscription Order Creation Failed: " . $e->getMessage());
            return back()->with('error', 'Could not create payment order.');
        }
    }

    /**
     * Internal helper to initiate payment after gateway is selected/resolved.
     */
    protected function initiatePayment($gatewayData, $plan, $school, $user, $amount, $currency, $symbol)
    {
        $paymentGateway = $gatewayData['gateway'];
        $gatewayName = $gatewayData['name'];
        $credentials = $gatewayData['credentials'];

        $receiptId = 'SUB_' . $school->id . '_' . time();
        $notes = [
            'type' => 'subscription',
            'school_id' => $school->id,
            'plan_id'   => $plan->id,
            'description' => "Subscription for {$plan->name}",
        ];

        $gatewayOrder = $paymentGateway->createOrder($amount, $currency, $receiptId, $notes);

        // Store active keys/config in payload if needed, or just specific response data
        $payload = [
            'gateway_response' => $gatewayOrder,
            'payment_mode' => $gatewayData['mode'] ?? 'unknown'
        ];

        // Create the local record
        $order = SubscriptionOrder::create([
            'school_id' => $school->id,
            'plan_id'   => $plan->id,
            'provider_order_id' => $gatewayOrder['order_id'],
            'amount'    => $amount,
            'currency'  => $currency,
            'gateway_name' => $gatewayName,
            'billing_cycle' => ($amount == $plan->price_monthly) ? 'monthly' : 'yearly',
            'status'    => 'pending',
            'payload'   => $payload,
        ]);

        // Post-Redirect-Get: Redirect to the checkout page
        return redirect()->route('school.subscription.checkout.show', ['order' => $order->id]);
    }

    /**
     * Display the checkout page for a specific order.
     */
    public function showCheckout(Request $request, $orderId)
    {
        $order = SubscriptionOrder::where('id', $orderId)->where('school_id', Auth::user()->school_id)->firstOrFail();

        if ($order->status === 'paid') {
            return redirect()->route('school.subscription.success');
        }

        $plan = $order->plan;
        $user = Auth::user();
        $school = $order->school;

        $gatewayName = $order->gateway_name;
        $payload = $order->payload ?? [];
        $gatewayOrder = $payload['gateway_response'] ?? [];

        // Re-fetch platform settings for symbol
        $platformSettings = Cache::remember('platform_settings_all', 3600, fn() => Setting::all()->pluck('value', 'key'));
        $platformCurrencySymbol = $platformSettings->get('currency_symbol', '$');

        // Handle UPI QR View
        if ($gatewayName === 'UpiQr' && isset($gatewayOrder['qr_url'])) {
            return view('school.subscription.checkout_upi', [
                'plan' => $plan,
                'user' => $user,
                'school' => $school,
                'orderId' => $order->provider_order_id, // This is usually the receipt/reference
                'dbOrderId' => $order->id, // Pass DB ID for upload proof form
                'amount' => $order->amount,
                'qrUrl' => $gatewayOrder['qr_url'],
                'upiString' => $gatewayOrder['upi_string'] ?? '',
                'currencySymbol' => $platformCurrencySymbol,
            ]);
        }

        // Redirect-based gateways (Stripe Checkout, Flutterwave, ...). Note the
        // !empty rather than isset: Cashfree returns checkout_url => null, and
        // isset(null) is false, so it used to slip past here into the Razorpay
        // block below and render a Razorpay modal keyed with Cashfree credentials.
        if (!empty($gatewayOrder['checkout_url'])) {
            return redirect()->away($gatewayOrder['checkout_url']);
        }

        // Everything else needs a gateway-specific script partial — same
        // convention as the Communication Wallet, so a gateway wired for one is
        // wired for both.
        $scriptPartial = self::checkoutPartialFor($gatewayName);

        if (!$scriptPartial) {
            Log::warning("Subscription checkout: no checkout partial for gateway {$gatewayName} (order {$order->id}).");

            return redirect()->route('school.subscription.index')->with(
                'error',
                "{$gatewayName} can't be used to pay for a plan yet. Please choose another payment method."
            );
        }

        $keyId = null;
        try {
            $gatewayData = $this->gatewayManager->getInstanceByName($gatewayName);
            $keyId = $gatewayData['credentials']['key_id'] ?? null;
        } catch (\Exception $e) {
            Log::warning("Could not fetch key_id for checkout: " . $e->getMessage());
        }

        return view('school.subscription.checkout', [
            'plan' => $plan,
            'user' => $user,
            'school' => $school,
            'orderId' => $order->provider_order_id,
            'amountInPaise' => $gatewayOrder['amount'] ?? ($order->amount * 100),
            'keyId' => $keyId,
            'currencyCode' => $order->currency,
            'currencySymbol' => $platformCurrencySymbol,
            'gatewayName' => $gatewayName,
            'scriptPartial' => $scriptPartial,
            // Raw createOrder() response so each partial reads its own extras
            // (Cashfree's payment_session_id, PayU's params, ...).
            'gatewayOrder' => $gatewayOrder,
        ]);
    }

    /**
     * The Blade partial driving this gateway's client-side checkout, or null when
     * we have none. Dropping a partial into school/subscription/checkout-scripts/
     * is all it takes to enable a gateway here — no branch per provider.
     */
    private static function checkoutPartialFor(string $gatewayName): ?string
    {
        $partial = 'school.subscription.checkout-scripts.' . strtolower($gatewayName);

        return view()->exists($partial) ? $partial : null;
    }

    /**
     * Can a plan actually be paid for with this gateway? Redirect gateways hand
     * off to a hosted page, UPI QR has the proof-upload flow, and anything else
     * needs a checkout partial.
     */
    private static function supportsSubscriptionCheckout(string $gatewayName): bool
    {
        $className = "App\\Services\\Gateways\\{$gatewayName}Gateway";

        if (!class_exists($className)) {
            return false;
        }

        return $className::flow() === 'redirect'
            || $gatewayName === 'UpiQr' // rendered by checkout_upi + uploadProof
            || self::checkoutPartialFor($gatewayName) !== null;
    }

    /**
     * Instant Verification Endpoint.
     * Called from Web JS callback or Flutter SDK success callback.
     */
    public function verify(Request $request)
    {
        $request->validate([
            'provider' => 'required',
            'order_id' => 'required', // provider_order_id
            'payment_data' => 'required|array',
        ]);

        Log::info("Instant Verification Request received for order: {$request->order_id}");

        try {
            // Use injected manager
            $gatewayData = $this->gatewayManager->getInstanceByName(ucfirst($request->provider));

            if (!$gatewayData) {
                return response()->json(['success' => false, 'message' => 'Gateway not found'], 404);
            }

            $gateway = $gatewayData['gateway'];

            // A browser-supplied proof may only activate a plan when the gateway
            // can actually prove it: a signature over our own order, or a
            // server-to-server lookup. Manual/QR gateways are approved by a human
            // through uploadProof() instead.
            if (!$gateway::supportsInstantVerify()) {
                Log::warning("Subscription: instant verify refused for gateway {$gatewayData['name']} (not signature-backed).");
                return response()->json([
                    'success' => false,
                    'message' => 'This payment method is confirmed manually. Your subscription activates once the payment is checked.',
                ], 422);
            }

            if (!$gateway->verifyPayment($request->payment_data)) {
                return response()->json(['success' => false, 'message' => 'Verification failed'], 400);
            }

            // Payment verified! Activate subscription instantly via Service.
            // Note: The migration renamed razorpay_order_id to provider_order_id, checking usage below.
            $order = SubscriptionOrder::where('provider_order_id', $request->order_id)->firstOrFail();

            // Ensure the payment data actually belongs to THIS order. Prevents
            // "order swap" — valid proof for a cheap order activating an expensive
            // one. Asked of the gateway now, so new gateways are covered too.
            $proofOrderId = $gateway->paymentOrderId($request->payment_data);
            if ($proofOrderId === null || $proofOrderId !== $order->provider_order_id) {
                Log::critical("Security Alert: Payment verification attempt with mismatched order ID. School: " . ($order->school_id ?? 'N/A') . " Expected: {$order->provider_order_id}, Got: " . var_export($proofOrderId, true));
                return response()->json(['success' => false, 'message' => 'Invalid Payment Data: Order ID Mismatch'], 400);
            }

            // Ask the GATEWAY what was paid. This used to pass $order->amount,
            // which made the downstream amount check compare a value with itself.
            $paidAmount = $gateway->fetchPaidAmount($request->payment_data);
            if ($paidAmount === null) {
                Log::error("Subscription: {$gatewayData['name']} could not confirm the paid amount for order {$order->id}.");
                return response()->json([
                    'success' => false,
                    'message' => 'We could not confirm the payment amount. If money was debited your plan will activate shortly.',
                ], 400);
            }

            $paymentId = $request->payment_data['razorpay_payment_id'] ?? $request->payment_data['session_id'] ?? 'unknown_' . time();

            $this->subscriptionService->activateSubscription(
                $order,
                $paymentId,
                'instant',
                $request->payment_data,
                $paidAmount
            );

            return response()->json(['success' => true, 'message' => 'Subscription active!']);
        } catch (\Exception $e) {
            Log::error("Instant Verification Error: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Internal error'], 500);
        }
    }

    /**
     * Handle callback from Redirect-based Gateways (Flutterwave, etc).
     */
    public function handleGatewayCallback(Request $request)
    {
        Log::info("Gateway Callback Received", $request->all());

        // Flutterwave specific:
        // Success: ?status=successful&tx_ref=SUB_1_172...&transaction_id=123456
        // Cancelled: ?status=cancelled&tx_ref=...

        $status = $request->status ?? null;
        $txRef = $request->tx_ref ?? null; // This is our 'provider_order_id' (receipt)
        $txId = $request->transaction_id ?? null;

        if (!$status || !$txRef) {
            Log::warning("Callback missing status or tx_ref");
            return redirect()->route('school.subscription.index')->with('error', 'Invalid callback data.');
        }

        if ($status !== 'successful') {
            return redirect()->route('school.subscription.index')->with('error', 'Payment was cancelled or failed.');
        }

        try {
            // Find order by provider_order_id (which we stored as receipt)
            // Note: Flutterwave 'tx_ref' matches our 'provider_order_id'
            $order = SubscriptionOrder::where('provider_order_id', $txRef)->firstOrFail();

            if ($order->status === 'paid') {
                return redirect()->route('school.subscription.success')->with('message', 'Subscription already active.');
            }

            // Verify with Gateway
            // We need to instantiate the gateway used for this order.
            // Since we don't know exactly which gateway from the callback URL alone (unless we segregate URLs),
            // we rely on the order's stored 'gateway_name'.
            $gatewayName = $order->gateway_name; // e.g., 'Flutterwave'

            $gatewayData = $this->gatewayManager->getInstanceByName($gatewayName);
            if (!$gatewayData) {
                throw new \Exception("Gateway {$gatewayName} not configured.");
            }

            $gateway = $gatewayData['gateway'];

            // Prepare validation data
            // FlutterwaveGateway::verifyPayment expects 'transaction_id'
            $verificationData = [
                'transaction_id' => $txId,
                'tx_ref' => $txRef
            ];

            if ($gateway->verifyPayment($verificationData)) {
                // Success!
                $this->subscriptionService->activateSubscription(
                    $order,
                    $txId, // Use provider's transaction ID as payment ref
                    'online_redirect',
                    $request->all(),
                    $order->amount // Verified by gateway redirect logic above
                );

                return redirect()->route('school.subscription.success')->with('message', 'Payment successful! Subscription active.');
            } else {
                return redirect()->route('school.subscription.index')->with('error', 'Payment verification failed.');
            }
        } catch (\Exception $e) {
            Log::error("Gateway Callback Error: " . $e->getMessage());
            return redirect()->route('school.subscription.index')->with('error', 'Error processing payment.');
        }
    }

    /**
     * Step 2: Process the subscription payment with a chosen gateway.
     */
    public function processSubscriptionPayment(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'plan_id' => 'required|exists:plans,id',
            'type' => 'required|in:monthly,yearly',
            'gateway_id' => 'required|exists:gateways,id',
        ]);

        if ($validator->fails()) {
            Log::error("processSubscriptionPayment validation failed", $validator->errors()->toArray());
            return back()->withErrors($validator)->withInput();
        }

        $plan = Plan::findOrFail($request->plan_id);
        $school = Auth::user()->school;
        $user = Auth::user();
        $amount = ($request->type === 'monthly') ? $plan->price_monthly : $plan->price_yearly;

        $platformSettings = Cache::remember('platform_settings_all', 3600, fn() => Setting::all()->pluck('value', 'key'));
        $platformCurrencyCode = $platformSettings->get('currency_code', 'USD');
        $platformCurrencySymbol = $platformSettings->get('currency_symbol', '$');
        $mode = $platformSettings->get('platform_payment_mode', 'sandbox');

        try {
            $gatewayData = (new GatewayManager())->getInstanceById($request->gateway_id, $mode);
            if (!$gatewayData) throw new \Exception("Instance failed");

            return $this->initiatePayment($gatewayData, $plan, $school, $user, $amount, $platformCurrencyCode, $platformCurrencySymbol);
        } catch (\Exception $e) {
            Log::error("Process Subscription Failed: " . $e->getMessage());

            // Redirect explicitly to options with params to avoid validation error loop
            return redirect()->route('school.subscription.options', [
                'plan_id' => $request->plan_id,
                'type' => $request->type
            ])->with('error', 'Could not process payment. ' . $e->getMessage());
        }
    }

    public function paymentSuccess()
    {
        return view('school.subscription.success', ['message' => 'Your subscription is now active!']);
    }

    public function paymentHistory()
    {
        $orders = SubscriptionOrder::where('school_id', Auth::user()->school_id)
            ->with('plan')
            ->latest()
            ->get(); // Changed from paginate to get for Client-side DataTable

        // Currency Map for display
        $currencyMap = [
            'USD' => '$',
            'INR' => '₹',
            'EUR' => '€',
            'GBP' => '£',
            'AUD' => 'A$',
            'CAD' => 'C$',
            'SGD' => 'S$',
            'JPY' => '¥',
        ];

        $platformCurrencySymbol = Cache::remember('currency_symbol', 3600, fn() => Setting::where('key', 'currency_symbol')->value('value') ?? '$');

        return view('school.subscription.history', compact('orders', 'platformCurrencySymbol', 'currencyMap'));
    }

    public function showSubscriptionOptions(Request $request)
    {
        Log::info("User accessed subscription options: " . Auth::user()->email . " | Verified: " . (Auth::user()->hasVerifiedEmail() ? 'YES' : 'NO'));
        Log::info("showSubscriptionOptions called", $request->all());

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'plan_id' => 'required|exists:plans,id',
            'type' => 'required|in:monthly,yearly',
        ]);

        if ($validator->fails()) {
            Log::warning("Validation failed for showSubscriptionOptions", $validator->errors()->toArray());
            return redirect()->route('school.subscription.index')
                ->withErrors($validator)
                ->withInput();
        }

        Log::info("Validation passed for plan {$request->plan_id}");

        $plan = Plan::findOrFail($request->plan_id);
        $amount = ($request->type === 'monthly') ? $plan->price_monthly : $plan->price_yearly;

        // Only gateways checkout can actually drive: a hosted redirect page, a
        // script partial, or the UPI QR proof-upload flow. Listing all 43 meant
        // picking one of the rest dead-ended on a Razorpay modal.
        $activeGateways = $this->gatewayManager->getActivePlatformGateways()
            ->filter(fn ($g) => self::supportsSubscriptionCheckout($g->name))
            ->values();

        Log::info("Active gateways count: " . $activeGateways->count());

        if ($activeGateways->isEmpty()) {
            Log::warning("No active gateways found. Redirecting to subscription index.");
            return redirect()->route('school.subscription.index')->with('error', 'No payment methods available.');
        }

        $platformSettings = Cache::remember('platform_settings_all', 3600, fn() => Setting::all()->pluck('value', 'key'));
        $platformCurrencySymbol = $platformSettings->get('currency_symbol', '$');

        return view('school.subscription.select-gateway', compact('plan', 'amount', 'activeGateways', 'platformCurrencySymbol') + ['billingType' => $request->type]);
    }

    /**
     * Handle manual proof upload for offline/UPI QR payments.
     */
    public function uploadProof(Request $request)
    {
        Log::info("uploadProof called", $request->all());

        $request->validate([
            'db_order_id' => 'required|exists:subscription_orders,id',
            'transaction_ref' => 'required|string|max:50',
            'proof_file' => 'required|image|mimes:jpeg,png,jpg,pdf|max:5120',
        ]);

        try {
            $order = SubscriptionOrder::findOrFail($request->db_order_id);
            Log::info("Order found: {$order->id}, Current Status: {$order->status}");

            if ($order->status === 'paid') {
                return redirect()->route('school.subscription.index')->with('message', 'This subscription is already active.');
            }

            if ($request->hasFile('proof_file')) {
                $fileName = time() . '_' . $request->file('proof_file')->getClientOriginalName();
                $path = $request->file('proof_file')->storeAs('subscription_proofs', $fileName, 'public');

                $payload = $order->payload ?? [];
                $payload['proof_file'] = $path;
                $payload['payment_mode'] = 'manual_verification';

                $order->update([
                    'provider_payment_id' => $request->transaction_ref,
                    'status' => 'pending', // Keep as pending but add metadata, or stick to 'pending' as default.
                    // Ideally we'd have 'pending_verification' but enum might restrict it?
                    // Let's check status enum in migration.
                    // Migration 2025_09_10_085115: $table->string('status')->default('pending');
                    // So string is fine.
                    'status' => 'pending_verification',
                    'payload' => $payload
                ]);

                return redirect()->route('school.subscription.index')
                    ->with('success', 'Payment proof uploaded successfully! Your subscription will be activated after admin verification.');
            }
        } catch (\Illuminate\Database\QueryException $e) {
            if ($e->errorInfo[1] == 1062) { // Duplicate entry code
                Log::warning("Duplicate Transaction ID used: " . $request->transaction_ref);
                return back()->with('error', 'This Transaction ID is already recorded for another order. Please do not pay twice. If unsure, contact support.');
            }
            Log::error("Subscription Proof Upload Database Error: " . $e->getMessage());
            return back()->with('error', 'Database Error: Could not save proof.');
        } catch (\Exception $e) {
            Log::error("Subscription Proof Upload Failed: " . $e->getMessage());
            return back()->with('error', 'Upload Error: ' . $e->getMessage());
        }

        return back()->with('error', 'File upload failed.');
    }

    /**
     * Download the invoice for a specific order.
     */
    public function downloadInvoice($orderId)
    {
        $order = SubscriptionOrder::where('id', $orderId)
            ->where('school_id', Auth::user()->school_id)
            ->firstOrFail();

        if ($order->status !== 'paid') {
            return back()->with('error', 'Invoice is available only for paid orders.');
        }

        // Fetch platform settings
        $settings = \App\Models\Setting::all()->pluck('value', 'key');

        $data = [
            'order' => $order,
            'settings' => $settings
        ];

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('school.subscription.invoice', $data);

        return $pdf->download('invoice-' . $order->id . '.pdf');
    }
}
