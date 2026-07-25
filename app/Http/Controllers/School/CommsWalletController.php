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

        // Active platform gateways for the top-up payment-method picker.
        $paymentGateways = [];
        try {
            $paymentGateways = $this->gatewayManager->getActivePlatformGateways()
                ->pluck('name')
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
            $activeGateways = $this->gatewayManager->getActivePlatformGateways();
            if ($activeGateways->isEmpty()) {
                Log::error('Comms top-up: no active platform gateway configured.');
                return back()->with('error', 'Online payment is currently unavailable. Please contact support.');
            }

            // The school may pick any ACTIVE platform gateway; anything else
            // (or no choice) falls back to the first active one.
            $gateway = $activeGateways->first();
            if ($request->filled('gateway')) {
                $chosen = $activeGateways->first(
                    fn ($g) => strcasecmp($g->name, (string) $request->gateway) === 0
                );
                if ($chosen) {
                    $gateway = $chosen;
                }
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

        // Redirect-based gateways (Stripe Checkout, Flutterwave, etc.)
        if (!empty($gatewayOrder['checkout_url'])) {
            return redirect()->away($gatewayOrder['checkout_url']);
        }

        // Standard JS checkout (Razorpay-style): need the public key_id.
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
        ]);
    }

    /**
     * Instant verification (JS callback) — verify the payment and credit the wallet.
     */
    public function verify(Request $request)
    {
        $request->validate([
            'provider'     => 'required',
            'order_id'     => 'required',
            'payment_data' => 'required|array',
        ]);

        try {
            $gatewayData = $this->gatewayManager->getInstanceByName(ucfirst($request->provider));
            if (!$gatewayData) {
                return response()->json(['success' => false, 'message' => 'Gateway not found'], 404);
            }

            $gateway = $gatewayData['gateway'];
            if (!$gateway->verifyPayment($request->payment_data)) {
                return response()->json(['success' => false, 'message' => 'Verification failed'], 400);
            }

            $order = CommsTopupOrder::where('provider_order_id', $request->order_id)
                ->where('school_id', Auth::user()->school_id)
                ->firstOrFail();

            // Order-swap guard: payment proof must belong to THIS order.
            if ($request->provider === 'razorpay') {
                $paymentOrderId = $request->payment_data['razorpay_order_id'] ?? null;
                if ($paymentOrderId !== $order->provider_order_id) {
                    Log::critical("Security Alert: Comms top-up order ID mismatch. School: {$order->school_id}, Expected: {$order->provider_order_id}, Got: {$paymentOrderId}");
                    return response()->json(['success' => false, 'message' => 'Invalid Payment Data: Order ID Mismatch'], 400);
                }
            }
            if ($request->provider === 'stripe') {
                $sessionId = $request->payment_data['session_id'] ?? null;
                if ($sessionId !== $order->provider_order_id) {
                    return response()->json(['success' => false, 'message' => 'Invalid Payment Data: Session ID Mismatch'], 400);
                }
            }

            $paymentId = $request->payment_data['razorpay_payment_id'] ?? $request->payment_data['session_id'] ?? 'unknown_' . time();

            $this->topupService->creditTopup($order, $paymentId, 'instant', $request->payment_data, (float) $order->amount);

            return response()->json(['success' => true, 'message' => 'Wallet topped up successfully!']);
        } catch (\Exception $e) {
            Log::error('Comms top-up verification error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Internal error'], 500);
        }
    }

    /**
     * Callback from redirect-based gateways (Flutterwave, etc.).
     */
    public function handleGatewayCallback(Request $request)
    {
        $status = $request->status ?? null;
        $txRef = $request->tx_ref ?? null;     // our provider_order_id
        $txId = $request->transaction_id ?? null;

        if (!$status || !$txRef) {
            return redirect()->route('school.comms.index')->with('error', 'Invalid callback data.');
        }
        if ($status !== 'successful') {
            return redirect()->route('school.comms.index')->with('error', 'Payment was cancelled or failed.');
        }

        try {
            $order = CommsTopupOrder::where('provider_order_id', $txRef)->firstOrFail();
            if ($order->status === CommsTopupOrder::STATUS_PAID) {
                return redirect()->route('school.comms.index')->with('message', 'Top-up already credited.');
            }

            $gatewayData = $this->gatewayManager->getInstanceByName($order->gateway_name);
            if (!$gatewayData) {
                throw new \Exception("Gateway {$order->gateway_name} not configured.");
            }

            if ($gatewayData['gateway']->verifyPayment(['transaction_id' => $txId, 'tx_ref' => $txRef])) {
                $this->topupService->creditTopup($order, (string) $txId, 'online_redirect', $request->all(), (float) $order->amount);
                return redirect()->route('school.comms.index')->with('success', 'Payment successful! Wallet credited.');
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
