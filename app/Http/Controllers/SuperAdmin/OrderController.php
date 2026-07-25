<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionOrder;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf; // <-- Add this import

class OrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = SubscriptionOrder::with(['school', 'plan']);

        // --- Status tab ---
        $status = $request->query('status');
        if (in_array($status, ['paid', 'pending', 'pending_verification'], true)) {
            $query->where('status', $status);
        } elseif ($status === 'failed') {
            $query->whereNotIn('status', ['paid', 'pending', 'pending_verification']);
        } else {
            $status = 'all';
        }

        // --- Search: school name, transaction id, or order id ---
        if ($request->filled('search')) {
            $term = trim((string) $request->query('search'));
            $query->where(function ($q) use ($term) {
                $q->where('provider_payment_id', 'like', "%{$term}%")
                  ->orWhereHas('school', fn ($s) => $s->where('name', 'like', "%{$term}%"));
                if (ctype_digit($term)) {
                    $q->orWhere('id', (int) $term);
                }
            });
        }

        // --- Sort ---
        match ($request->query('sort')) {
            'oldest'      => $query->oldest(),
            'amount_high' => $query->orderByDesc('amount'),
            'amount_low'  => $query->orderBy('amount'),
            default       => $query->latest(),
        };

        $orders = $query->paginate(15)->withQueryString();

        $counts = [
            'all'                  => SubscriptionOrder::count(),
            'paid'                 => SubscriptionOrder::where('status', 'paid')->count(),
            'pending'              => SubscriptionOrder::where('status', 'pending')->count(),
            'pending_verification' => SubscriptionOrder::where('status', 'pending_verification')->count(),
            'failed'               => SubscriptionOrder::whereNotIn('status', ['paid', 'pending', 'pending_verification'])->count(),
        ];

        return view('superadmin.orders.index', compact('orders', 'counts', 'status'));
    }

    /**
     * =========================================================================
     * NEW: Download an invoice for a specific order.
     * =========================================================================
     */
    public function downloadInvoice(SubscriptionOrder $order)
    {
        // Fetch platform settings
        $settings = \App\Models\Setting::all()->pluck('value', 'key');

        // Data to be passed to the invoice view
        $data = [
            'order' => $order,
            'settings' => $settings
        ];

        // Load the shared invoice view we created earlier
        $pdf = Pdf::loadView('school.subscription.invoice', $data);

        // Create a dynamic filename and force download
        $filename = 'invoice-SA-' . $order->id . '-' . $order->school->name . '.pdf';
        return $pdf->download($filename);
    }

    /**
     * Show verification details for an order.
     */
    public function verify(SubscriptionOrder $order)
    {
        $order->load(['school', 'plan']);
        return view('superadmin.orders.verify', compact('order'));
    }

    /**
     * Approve a payment and activate subscription.
     */
    public function approve(SubscriptionOrder $order)
    {
        if ($order->status !== 'pending_verification' && $order->status !== 'pending') {
            return back()->with('error', 'Order is not in a verifiable state.');
        }

        try {
            // Use the SubscriptionService to activate
            $subscriptionService = app(\App\Services\SubscriptionService::class);

            // We use the transaction_ref from provider_payment_id as the payment ID
            $paymentId = $order->provider_payment_id ?? 'MANUAL_' . time();

            $subscriptionService->activateSubscription(
                $order,
                $paymentId,
                'manual_admin_approval',
                $order->payload ?? []
            );

            return redirect()->route('superadmin.orders.index')->with('success', 'Subscription activated successfully!');
        } catch (\Exception $e) {
            return back()->with('error', 'Activation failed: ' . $e->getMessage());
        }
    }

    /**
     * Reject a payment.
     */
    public function reject(SubscriptionOrder $order, Request $request)
    {
        $order->update([
            'status' => 'failed', // or rejected
            // detailed reason in payload if needed
        ]);

        return redirect()->route('superadmin.orders.index')->with('success', 'Order marked as rejected.');
    }
}
