<?php

declare(strict_types=1);

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Models\CommsCreditTransaction;
use App\Models\NotificationDeliverabilityLog;
use App\Services\Comms\CommsWalletService;
use App\Services\SmsGateways\SmsGatewayRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Delivery-report (DLR) webhook for SMS providers: /webhooks/sms/{provider}.
 *
 * Each DLR-capable gateway class parses its own callback format (parseDlr)
 * into normalized events; this controller matches them to deliverability
 * logs by provider_message_id and:
 *   - confirmed delivery  → status 'delivered' (+ delivered_at)
 *   - confirmed failure   → status 'failed' + auto-REFUND of the wallet
 *     debit tied to the log (idempotent — a replayed webhook can't refund twice)
 *
 * The URL carries a per-provider token derived from APP_KEY (the endpoint is
 * public; the token keeps random POSTs from touching delivery state). Copy
 * the exact URL from the superadmin SMS-gateways page into the provider's
 * delivery-report/callback setting.
 */
class SmsDlrController extends Controller
{
    /**
     * The signed token expected on this provider's webhook URL.
     */
    public static function tokenFor(string $provider): string
    {
        return hash_hmac('sha256', 'sms-dlr:' . strtolower($provider), (string) config('app.key'));
    }

    /**
     * The full webhook URL (with token) to paste into the provider dashboard.
     */
    public static function urlFor(string $provider): string
    {
        return route('webhooks.sms-dlr', ['provider' => $provider]) . '?token=' . self::tokenFor($provider);
    }

    public function handle(Request $request, string $provider)
    {
        if (!hash_equals(self::tokenFor($provider), (string) $request->query('token', ''))) {
            Log::warning('[SMS DLR] rejected callback with bad token.', ['provider' => $provider, 'ip' => $request->ip()]);
            return response('Forbidden', 403);
        }

        $class = SmsGatewayRegistry::classFor($provider);
        if (!$class) {
            return response('Unknown provider', 404);
        }

        try {
            $events = $class::parseDlr($request);
        } catch (\Throwable $e) {
            Log::error("[SMS DLR] {$provider} payload parse failed: " . $e->getMessage());
            return response('OK'); // never make the provider retry-storm us
        }

        foreach ($events as $event) {
            $this->apply($provider, $event);
        }

        return response('OK');
    }

    /**
     * Apply one normalized DLR event to its deliverability log.
     *
     * @param array{provider_message_id:string, delivered:bool, detail:?string} $event
     */
    private function apply(string $provider, array $event): void
    {
        $log = NotificationDeliverabilityLog::where('provider_message_id', $event['provider_message_id'])
            ->where('channel', 'sms')
            ->latest('id')
            ->first();

        if (!$log) {
            // Normal for sends outside the wallet path (no log row) or test sends.
            Log::info("[SMS DLR] {$provider}: no log for message id.", ['id' => $event['provider_message_id']]);
            return;
        }

        if ($event['delivered']) {
            // Only upgrade — never resurrect a failed/refunded send to delivered.
            if (in_array($log->status, ['pending', 'sent'], true)) {
                $log->update(['status' => 'delivered', 'delivered_at' => now()]);
            }
            return;
        }

        // Confirmed non-delivery. Never downgrade a confirmed delivery.
        if ($log->status === 'delivered') {
            Log::warning("[SMS DLR] {$provider}: failure report after confirmed delivery ignored.", ['log_id' => $log->id]);
            return;
        }

        $log->update([
            'status' => 'failed',
            'reason' => 'DLR: ' . ($event['detail'] ?? 'undelivered'),
        ]);

        // Refund the wallet debit tied to this log, if any (refund() is
        // idempotent on the reference, so webhook replays are safe).
        $debit = CommsCreditTransaction::where('reference_type', CommsCreditTransaction::REF_DELIVERABILITY)
            ->where('reference_id', $log->id)
            ->where('type', CommsCreditTransaction::TYPE_DEBIT)
            ->first();

        if ($debit && $log->school) {
            app(CommsWalletService::class)->refund(
                $log->school,
                $debit,
                'refund: carrier reported non-delivery (' . ($event['detail'] ?? 'DLR') . ')'
            );
            Log::info("[SMS DLR] {$provider}: refunded debit #{$debit->id} for log #{$log->id}.");
        }
    }
}
