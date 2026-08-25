<?php

namespace App\Services\Gateways;

use App\Interfaces\PaymentGatewayInterface;
use Illuminate\Http\Request;

/**
 * Base class for every payment gateway.
 *
 * The whole point of this class is to make a gateway *self-describing*.
 * Instead of the credential form, validation, credential mapping, webhook
 * routing and checkout flow all keeping their own hardcoded list of which
 * gateway needs which field, each gateway declares that ONCE via schema().
 *
 * Adding a new gateway therefore becomes: create one class that extends this
 * base (overriding only what differs) plus one seed row. No edits to
 * GatewayManager, WebhookController, or the settings forms are required.
 *
 * Backwards compatibility: the DEFAULT schema below reproduces exactly the
 * credential keys the system already stores (live_key_id, live_key_secret,
 * sandbox_key_id, sandbox_key_secret, webhook_secret), so every existing
 * gateway keeps working with its currently-saved credentials.
 */
abstract class AbstractGateway implements PaymentGatewayInterface
{
    /**
     * Human-facing display name. Defaults to the class name minus "Gateway".
     */
    public static function displayName(): string
    {
        $short = class_basename(static::class);
        return preg_replace('/Gateway$/', '', $short);
    }

    /**
     * The self-describing metadata for this gateway.
     *
     * Shape:
     *  - display_name  string
     *  - region        string   (e.g. "Global", "India", "Africa")
     *  - flow          string   js_modal | redirect | stk | qr | manual
     *  - currencies    string[] (empty = any)
     *  - countries     string[] (empty = any)
     *  - fields        array<array{key,label,help,type,scope,required}>
     *                    scope: live | sandbox | shared
     *                    type:  text | password | textarea
     *  - webhook       array{signature_header: ?string, verify: string}
     *                    verify: hmac | response_hash | header_equals | none
     *  - checkout_script ?string  (JS SDK URL for js_modal flow, optional)
     *  - docs_url      ?string
     *  - setup_steps   string[]   (plain-language instructions for the form)
     *
     * Subclasses typically override this and reuse standardFields() /
     * mergeSchema() so they only spell out what actually differs.
     */
    public static function schema(): array
    {
        return static::mergeSchema([]);
    }

    /**
     * The default (standard key/secret) field set — the historical shape.
     */
    protected static function standardFields(): array
    {
        return [
            ['key' => 'live_key_id',        'label' => 'Live Key ID / API Key',        'help' => '', 'type' => 'text',     'scope' => 'live',    'required' => true],
            ['key' => 'live_key_secret',    'label' => 'Live Key Secret / API Secret', 'help' => '', 'type' => 'password', 'scope' => 'live',    'required' => true],
            ['key' => 'sandbox_key_id',     'label' => 'Sandbox Key ID / API Key',     'help' => '', 'type' => 'text',     'scope' => 'sandbox', 'required' => false],
            ['key' => 'sandbox_key_secret', 'label' => 'Sandbox Key Secret / API Secret','help' => '','type' => 'password', 'scope' => 'sandbox', 'required' => false],
            ['key' => 'webhook_secret',     'label' => 'Webhook Secret',               'help' => 'From your gateway dashboard — used to confirm payments are authentic.', 'type' => 'password', 'scope' => 'shared', 'required' => false],
        ];
    }

    /**
     * Merge subclass overrides on top of sensible defaults so a gateway only
     * declares what differs.
     */
    protected static function mergeSchema(array $overrides): array
    {
        $defaults = [
            'display_name'    => static::displayName(),
            'region'          => 'Global',
            'flow'            => 'js_modal',
            'currencies'      => [],
            'countries'       => [],
            'fields'          => static::standardFields(),
            'webhook'         => ['signature_header' => null, 'verify' => 'hmac'],
            'checkout_script' => null,
            'docs_url'        => null,
            'setup_steps'     => [],
        ];

        return array_merge($defaults, $overrides);
    }

    /**
     * Convenience accessor for the flow type without pulling the whole schema.
     */
    public static function flow(): string
    {
        return static::schema()['flow'] ?? 'js_modal';
    }

    // =====================================================================
    // Credential mapping (schema-driven) — replaces the old hardcoded map.
    // =====================================================================

    /**
     * Turn the school's STORED credentials (keyed by live_, sandbox_ or a
     * shared name) into the RUNTIME credentials a gateway constructor expects (key_id,
     * key_secret, encryption_key, shortcode, passkey, webhook_secret, ...).
     *
     * The runtime key is simply the field key with any live_/sandbox_ prefix
     * stripped. Shared fields (e.g. webhook_secret) pass through unchanged.
     * The active mode is always exposed as `_mode` so flows like M-Pesa STK
     * know which Safaricom host to hit — no name-based special-casing needed.
     */
    public static function runtimeCredentials(array $stored, string $mode): array
    {
        $out = [];

        foreach (static::schema()['fields'] as $field) {
            $key   = $field['key'];
            $scope = $field['scope'] ?? 'shared';

            if ($scope === 'shared') {
                $out[$key] = $stored[$key] ?? null;
            } elseif ($scope === $mode) {
                $runtimeKey = preg_replace('/^(live|sandbox)_/', '', $key);
                $out[$runtimeKey] = $stored[$key] ?? null;
            }
        }

        $out['_mode'] = $mode;

        return $out;
    }

    /**
     * Runtime credential keys that MUST be present for the given mode.
     * Used by the managers to fail fast with a clear message.
     *
     * @return string[]
     */
    public static function requiredRuntimeKeys(string $mode): array
    {
        $keys = [];

        foreach (static::schema()['fields'] as $field) {
            if (empty($field['required'])) {
                continue;
            }
            $scope = $field['scope'] ?? 'shared';
            if ($scope === 'shared') {
                $keys[] = $field['key'];
            } elseif ($scope === $mode) {
                $keys[] = preg_replace('/^(live|sandbox)_/', '', $field['key']);
            }
        }

        return array_values(array_unique($keys));
    }

    // =====================================================================
    // Verification / webhook hooks — overridable per gateway.
    // =====================================================================

    /**
     * May a payment be credited straight from browser-supplied proof?
     *
     * Only true when verifyPayment() checks something the browser CANNOT forge:
     * a gateway signature over our own order id, or a server-to-server lookup.
     * A gateway that merely returns true (manual/QR flows) must never satisfy an
     * instant-verify endpoint — it has to be credited by webhook or by a human.
     *
     * Opt-in by design: the safe answer for an unknown gateway is "no".
     */
    public static function supportsInstantVerify(): bool
    {
        return false;
    }

    /**
     * What the GATEWAY says was actually paid, in major units (rupees, not paise).
     *
     * This is the figure a credit must be checked against — never the amount we
     * stored on our own order, which proves nothing. Null means this gateway
     * cannot report it, in which case the payment must not be credited from a
     * browser-driven path.
     */
    public function fetchPaidAmount(array $paymentData): ?float
    {
        return null;
    }

    /**
     * The gateway-side order/reference id carried by a payment proof, so callers
     * can confirm the proof belongs to THEIR order instead of someone else's.
     * Null means the proof carries no order id we can check.
     */
    public function paymentOrderId(array $paymentData): ?string
    {
        return null;
    }

    /**
     * Build the array passed to verifyPayment() from the parent-portal /app
     * verification request. Default covers the common order_id + payment_id
     * case; gateways with a different shape override this.
     */
    public function verificationPayload(Request $request): array
    {
        return [
            'order_id'   => $request->input('order_id'),
            'payment_id' => $request->input('payment_id'),
        ];
    }

    /**
     * Parse a raw webhook payload into a normalized result so the
     * WebhookController can dispatch it generically:
     *
     *   [
     *     'purpose'    => 'fee_payment' | 'subscription' | 'comms_topup',
     *     'order_id'   => string,
     *     'payment_id' => string,
     *     'amount'     => float,
     *     'currency'   => string,
     *     'status'     => 'success' | 'failed' | 'pending',
     *     'meta'       => array,   // school_id, plan_id, student_fee_id, ...
     *   ]
     *
     * Return null to signal "this gateway has bespoke handling in the
     * controller" (the existing wired gateways) or "ignore this event".
     * New gateways only need to implement THIS method to be fully wired.
     */
    public function normalizeWebhook(array $payload, array $headers): ?array
    {
        return null;
    }
}
