<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\SubscriptionOrder;
use Illuminate\Http\Request;
use Razorpay\Api\Api;
use Razorpay\Api\Errors\SignatureVerificationError;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use App\Services\SubscriptionService;

class RazorpayWebhookController extends Controller
{
    protected $subscriptionService;

    public function __construct(SubscriptionService $subscriptionService)
    {
        $this->subscriptionService = $subscriptionService;
    }
    public function handle(Request $request)
    {
        $webhookSecret = env('RAZORPAY_WEBHOOK_SECRET');

        try {
            $api = new Api(env('RAZORPAY_KEY_ID'), env('RAZORPAY_KEY_SECRET'));
            $api->utility->verifyWebhookSignature($request->getContent(), $request->header('X-Razorpay-Signature'), $webhookSecret);
        } catch (SignatureVerificationError $e) {
            \Log::error('Razorpay Webhook Signature Verification Failed: ' . $e->getMessage());
            return response()->json(['status' => 'error'], 400);
        }

        $payload = $request->input('payload.order.entity');
        $event = $request->input('event');

        if ($event === 'order.paid') {
            $razorpayOrderId = $payload['id'];
            $razorpayPaymentId = $request->input('payload.payment.entity.id');

            // 1. Find our internal order record using the Provider Order ID
            // NOTE: Column renamed from razorpay_order_id to provider_order_id
            $order = SubscriptionOrder::where('provider_order_id', $razorpayOrderId)->first();

            if ($order) {
                try {
                    // SECURITY: Verify the amount paid (Razorpay amount is in paise)
                    $paidAmount = $request->input('payload.payment.entity.amount') / 100;

                    $this->subscriptionService->activateSubscription(
                        $order,
                        $razorpayPaymentId,
                        'webhook',
                        $payload,
                        $paidAmount
                    );
                    \Log::info("Webhook processed for Order {$order->id}");
                } catch (\Exception $e) {
                    \Log::error("Webhook Activation Failed for Order {$order->id}: " . $e->getMessage());
                    return response()->json(['status' => 'error', 'message' => 'Activation failed'], 500);
                }
            } else {
                \Log::error("Webhook Error: Could not find an internal order record for Provider Order ID {$razorpayOrderId}.");
            }
        }

        return response()->json(['status' => 'success']);
    }
}
