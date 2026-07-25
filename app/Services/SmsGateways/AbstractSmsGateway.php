<?php

declare(strict_types=1);

namespace App\Services\SmsGateways;

use Illuminate\Support\Facades\Log;

/**
 * Base class for every SMS gateway — the SMS twin of the payment side's
 * AbstractGateway. A gateway is *self-describing*: schema() declares its
 * display name, region, and credential fields ONCE, and the superadmin
 * forms, validation, and class resolution all read from it.
 *
 * Adding a new SMS gateway = one subclass here + one row in sms_gateways.
 * No edits to SmsGatewayManager, SmsGatewayController, or the blades.
 *
 * Backwards compatibility: field keys in each schema match exactly the
 * credential keys already stored encrypted in sms_gateways.credentials
 * (key_id / key_secret / other for the legacy trio), so every existing
 * row keeps working untouched.
 */
abstract class AbstractSmsGateway
{
    /** Raw body of the last provider response — surfaced by the test tools. */
    public ?string $lastResponseBody = null;

    public function __construct(protected array $credentials = [])
    {
    }

    /**
     * Send one SMS. Implementations must set $lastResponseBody when they get
     * a provider response, and must never throw for provider-level failures —
     * return SmsResult::failed() instead.
     */
    abstract public function send(SmsMessage $message): SmsResult;

    /**
     * Human-facing display name. Defaults to the class name minus "Gateway".
     */
    public static function displayName(): string
    {
        return preg_replace('/Gateway$/', '', class_basename(static::class));
    }

    /**
     * The self-describing metadata for this gateway.
     *
     * Shape:
     *  - display_name string
     *  - channel      string   sms | whatsapp (what the provider transports)
     *  - region       string   e.g. "Global", "India", "Africa"
     *  - countries    string[] ISO-3166 alpha-2 hints (empty = any)
     *  - features     string[] subset of: dlt, unicode, bulk, dlr
     *  - fields       array<array{key,label,help,type,required,default?,options?}>
     *                   type: text | password | textarea | select
     *  - docs_url     ?string
     *  - setup_steps  string[] plain-language instructions for the form
     */
    public static function schema(): array
    {
        return static::mergeSchema([]);
    }

    /**
     * The legacy key_id / key_secret / other trio most early gateways stored.
     */
    protected static function standardFields(): array
    {
        return [
            ['key' => 'key_id',     'label' => 'API Key / Account SID',      'help' => '', 'type' => 'text',     'required' => true],
            ['key' => 'key_secret', 'label' => 'API Secret / Auth Token',    'help' => '', 'type' => 'password', 'required' => true],
            ['key' => 'other',      'label' => '"From" Number / Sender ID',  'help' => '', 'type' => 'text',     'required' => false],
        ];
    }

    /**
     * Merge subclass overrides on top of defaults so a gateway only declares
     * what differs.
     */
    protected static function mergeSchema(array $overrides): array
    {
        return array_merge([
            'display_name' => static::displayName(),
            'channel'      => 'sms',
            'region'       => 'Global',
            'countries'    => [],
            'features'     => [],
            'fields'       => static::standardFields(),
            'docs_url'     => null,
            'setup_steps'  => [],
        ], $overrides);
    }

    /**
     * Read one credential, treating '' as absent.
     */
    protected function cred(string $key, mixed $default = null): mixed
    {
        $value = $this->credentials[$key] ?? null;

        return ($value === null || $value === '') ? $default : $value;
    }

    /**
     * Guard for required credentials: returns a failed SmsResult naming the
     * missing keys (and logs it), or null when everything is present.
     * Usage: if ($fail = $this->missingCredentials('api_key', 'sender')) return $fail;
     */
    protected function missingCredentials(string ...$keys): ?SmsResult
    {
        $missing = array_values(array_filter($keys, fn ($key) => $this->cred($key) === null));

        if ($missing === []) {
            return null;
        }

        $label = static::displayName();
        Log::error("{$label} Gateway could not be initialized. Credentials missing.", ['missing' => $missing]);

        return SmsResult::failed("{$label} credentials missing: " . implode(', ', $missing) . '.');
    }

    /**
     * Strip a number down to digits (many providers reject the leading '+').
     */
    protected function digitsOnly(string $to): string
    {
        return preg_replace('/\D+/', '', $to) ?? '';
    }

    // =====================================================================
    // Delivery reports (DLR)
    // =====================================================================

    /**
     * Parse a delivery-report webhook from this provider into normalized
     * events. Override in gateways that support DLR callbacks; the webhook
     * endpoint is /webhooks/sms/{gateway-name} (see SmsDlrController, which
     * appends a signed token to the URL shown in the superadmin UI).
     *
     * @return list<array{provider_message_id:string, delivered:bool, detail:?string}>
     *         one event per reported message; [] when the payload is not a
     *         final-status report (intermediate statuses are ignored).
     */
    public static function parseDlr(\Illuminate\Http\Request $request): array
    {
        return [];
    }

    /**
     * Whether this gateway class actually implements DLR parsing (i.e.
     * overrides parseDlr). Drives the superadmin webhook-URL listing.
     */
    public static function supportsDlr(): bool
    {
        return (new \ReflectionMethod(static::class, 'parseDlr'))
            ->getDeclaringClass()->getName() !== self::class;
    }
}
