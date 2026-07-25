<?php

declare(strict_types=1);

namespace App\Services\WhatsAppGateways;

use Illuminate\Support\Facades\Log;

/**
 * Base class for every WhatsApp provider — the WhatsApp twin of
 * AbstractSmsGateway. A provider is self-describing via schema(); the school
 * settings form, validation, and WhatsAppChannel all read from it.
 *
 * Two send surfaces:
 *  - sendText():     free-text / session messages (every provider)
 *  - sendTemplate(): pre-approved template messages (only providers listing
 *                    'template' in schema()['supports'] override this) — may
 *                    throw TransientWhatsAppException per the Meta retry
 *                    policy; callers on the template path must handle it.
 *
 * Adding a WhatsApp provider = one subclass here. No channel edits.
 */
abstract class AbstractWhatsAppGateway
{
    /** Raw body of the last provider response — surfaced by the test tools. */
    public ?string $lastResponseBody = null;

    public function __construct(protected array $credentials = [])
    {
    }

    /**
     * Send one free-text (session) message.
     */
    abstract public function sendText(WhatsAppMessage $message): WhatsAppResult;

    /**
     * Send a pre-approved template message. Default: unsupported.
     *
     * @param array<string,list<string>> $components component => ordered text values
     */
    public function sendTemplate(string $to, string $name, string $lang, array $components): WhatsAppResult
    {
        return WhatsAppResult::failed(static::displayName() . ' does not support template sends.');
    }

    public static function displayName(): string
    {
        return preg_replace('/Gateway$/', '', class_basename(static::class));
    }

    /**
     * Schema shape:
     *  - display_name string
     *  - region       string
     *  - supports     string[] subset of: free_text, template
     *  - fields       array<array{key,label,help,type,required,default?,options?}>
     *  - docs_url     ?string
     *  - setup_steps  string[]
     */
    public static function schema(): array
    {
        return static::mergeSchema([]);
    }

    protected static function mergeSchema(array $overrides): array
    {
        return array_merge([
            'display_name' => static::displayName(),
            'region'       => 'Global',
            'supports'     => ['free_text'],
            'fields'       => [],
            'docs_url'     => null,
            'setup_steps'  => [],
        ], $overrides);
    }

    protected function cred(string $key, mixed $default = null): mixed
    {
        $value = $this->credentials[$key] ?? null;

        return ($value === null || $value === '') ? $default : $value;
    }

    /**
     * Guard for required credentials — failed result naming what's missing,
     * or null when everything is present.
     */
    protected function missingCredentials(string ...$keys): ?WhatsAppResult
    {
        $missing = array_values(array_filter($keys, fn ($key) => $this->cred($key) === null));

        if ($missing === []) {
            return null;
        }

        $label = static::displayName();
        Log::error("{$label} WhatsApp gateway could not be initialized. Credentials missing.", ['missing' => $missing]);

        return WhatsAppResult::failed("{$label} credentials missing: " . implode(', ', $missing) . '.');
    }

    protected function digitsOnly(string $to): string
    {
        return preg_replace('/\D+/', '', $to) ?? '';
    }

    /**
     * The panel-gateway number heuristic the channel has always used:
     * strip non-digits, drop a leading 0, and when the number is a bare
     * local one, borrow the country prefix from the configured sender.
     */
    protected function normalizeWithSenderPrefix(string $to, string $sender): string
    {
        $digits = $this->digitsOnly($to);

        if (str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        if (strlen($digits) <= 10 && $sender !== '') {
            $digits = substr($this->digitsOnly($sender), 0, 2) . $digits;
        }

        return $digits;
    }
}
