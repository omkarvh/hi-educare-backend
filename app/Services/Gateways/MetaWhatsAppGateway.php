<?php

namespace App\Services\Gateways;

use App\Exceptions\TransientWhatsAppException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * WhatsApp Official Meta Cloud (Graph) API gateway.
 *
 * Sends approved message templates (type:template) and, for the 24h customer-care
 * window, free text (type:text). Errors are classified into transient (retryable)
 * vs permanent (no retry) per docs/notification-templates-plan.md §3:
 *
 *   - transient  → throw TransientWhatsAppException (queue may retry with backoff)
 *   - permanent  → log + return false (never re-hit Meta)
 *
 * The gateway never bubbles an uncaught exception (other than the deliberate
 * TransientWhatsAppException), so a misconfiguration can never 500 a request.
 *
 * Required $cfg keys: phone_number_id, access_token.
 * Optional: api_version (default v21.0), default_country_code (default 91).
 */
class MetaWhatsAppGateway
{
    private const DEFAULT_API_VERSION = 'v21.0';

    /** Meta error codes that are worth retrying. */
    private const TRANSIENT_CODES = [130429, 80007, 131056, 131048];

    /**
     * Send an approved template message.
     *
     * @param array<string,mixed>        $cfg        school Meta config
     * @param string                     $to         recipient phone (any format)
     * @param string                     $name       Meta template name
     * @param string                     $lang       template language code (e.g. en, en_US)
     * @param array<string,list<string>> $components component => ordered text values
     *                                               (e.g. ['body' => ['Aarav','Term 1']])
     *
     * @throws TransientWhatsAppException on a retryable failure
     */
    public function sendTemplate(array $cfg, string $to, string $name, string $lang, array $components): bool
    {
        if (!$this->configReady($cfg, $to, $name)) {
            return false;
        }

        $recipient = $this->normalizeE164($to, $cfg);
        if (!$recipient) {
            Log::error('[MetaWA] invalid recipient phone', $this->ctx($cfg, $to, $name));
            return false;
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'to'                => $recipient,
            'type'              => 'template',
            'template'          => [
                'name'       => $name,
                'language'   => ['code' => $lang ?: 'en'],
                'components' => $this->buildComponents($components),
            ],
        ];

        return $this->post($cfg, $payload, $recipient, $name);
    }

    /**
     * Send a free-text message (only valid inside the 24h customer-care window).
     *
     * @param array<string,mixed> $cfg
     * @throws TransientWhatsAppException
     */
    public function sendText(array $cfg, string $to, string $body): bool
    {
        if (!$this->configReady($cfg, $to, '(text)')) {
            return false;
        }

        $recipient = $this->normalizeE164($to, $cfg);
        if (!$recipient) {
            Log::error('[MetaWA] invalid recipient phone', $this->ctx($cfg, $to, '(text)'));
            return false;
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'to'                => $recipient,
            'type'              => 'text',
            'text'              => ['body' => $body],
        ];

        return $this->post($cfg, $payload, $recipient, '(text)');
    }

    /**
     * Fire the request and classify the outcome.
     *
     * @param array<string,mixed> $cfg
     * @param array<string,mixed> $payload
     * @throws TransientWhatsAppException
     */
    private function post(array $cfg, array $payload, string $recipient, string $name): bool
    {
        $version = $cfg['api_version'] ?? self::DEFAULT_API_VERSION;
        $url = "https://graph.facebook.com/{$version}/{$cfg['phone_number_id']}/messages";

        try {
            // Retries are handled at the queue level, not here.
            $res = Http::withToken($cfg['access_token'])
                ->timeout(15)
                ->retry(0)
                ->acceptJson()
                ->post($url, $payload);

            if ($res->successful()) {
                $messageId = $res->json('messages.0.id');
                Log::info('[MetaWA] sent', [
                    'to'         => $this->mask($recipient),
                    'template'   => $name,
                    'message_id' => $messageId,
                ]);

                return true;
            }

            $err = $res->json('error', []) ?: [];

            if ($this->isTransient($res->status(), $err)) {
                throw new TransientWhatsAppException(
                    $err['message'] ?? "HTTP {$res->status()}",
                    $err
                );
            }

            Log::error('[MetaWA] permanent failure', $this->ctx($cfg, $recipient, $name, $err) + [
                'http_status' => $res->status(),
            ]);

            return false;
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            // Network failure is transient by nature.
            throw new TransientWhatsAppException($e->getMessage());
        } catch (TransientWhatsAppException $e) {
            throw $e;
        } catch (\Throwable $e) {
            // Never bubble an uncaught error into the caller / queue worker.
            Log::error('[MetaWA] unexpected', [
                'msg'      => $e->getMessage(),
                'template' => $name,
            ]);

            return false;
        }
    }

    /**
     * @param array<string,list<string>> $components
     * @return list<array<string,mixed>>
     */
    private function buildComponents(array $components): array
    {
        $out = [];

        foreach ($components as $type => $values) {
            if (!is_array($values) || $values === []) {
                continue;
            }

            $out[] = [
                'type'       => $type, // body | header | button
                'parameters' => array_map(
                    static fn ($v) => ['type' => 'text', 'text' => (string) $v],
                    array_values($values)
                ),
            ];
        }

        return $out;
    }

    /**
     * @param array<string,mixed> $cfg
     */
    private function configReady(array $cfg, string $to, string $name): bool
    {
        if (empty($cfg['phone_number_id']) || empty($cfg['access_token'])) {
            Log::warning('[MetaWA] skipped: missing phone_number_id/access_token', [
                'to'       => $this->mask($to),
                'template' => $name,
            ]);

            return false;
        }

        return true;
    }

    /**
     * @param array<string,mixed> $err
     */
    private function isTransient(int $status, array $err): bool
    {
        if ($status === 429 || $status >= 500) {
            return true;
        }

        $code = isset($err['code']) ? (int) $err['code'] : null;

        return $code !== null && in_array($code, self::TRANSIENT_CODES, true);
    }

    /**
     * Normalize to E.164 digits (no '+'). Reuses the app's existing heuristic:
     * strip non-digits, drop a leading 0, and prepend a country code when the
     * number is a bare local 10-digit number.
     *
     * @param array<string,mixed> $cfg
     */
    private function normalizeE164(string $to, array $cfg): ?string
    {
        $digits = preg_replace('/[^0-9]/', '', $to) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = ltrim($digits, '0');
        }

        if (strlen($digits) <= 10) {
            $cc = (string) ($cfg['default_country_code'] ?? '91');
            $digits = $cc . $digits;
        }

        return strlen($digits) >= 10 ? $digits : null;
    }

    private function mask(string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone) ?? '';
        if (strlen($digits) < 4) {
            return 'XXXX';
        }

        return '+' . substr($digits, 0, 2) . str_repeat('X', max(0, strlen($digits) - 6)) . substr($digits, -4);
    }

    /**
     * Structured, privacy-safe log context.
     *
     * @param array<string,mixed> $cfg
     * @param array<string,mixed> $err
     * @return array<string,mixed>
     */
    private function ctx(array $cfg, string $to, string $name, array $err = []): array
    {
        return [
            'phone_number_id' => $cfg['phone_number_id'] ?? null,
            'template'        => $name,
            'to'              => $this->mask($to),
            'error_code'      => $err['code'] ?? null,
            'error_subcode'   => $err['error_subcode'] ?? null,
            'error_message'   => $err['message'] ?? null,
            'fbtrace_id'      => $err['fbtrace_id'] ?? null,
        ];
    }
}
