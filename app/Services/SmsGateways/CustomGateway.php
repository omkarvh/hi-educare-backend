<?php

declare(strict_types=1);

namespace App\Services\SmsGateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Generic HTTP gateway for any provider without a built-in class: the raw
 * API URL carries placeholders that are substituted per message.
 */
class CustomGateway extends AbstractSmsGateway
{
    public static function displayName(): string
    {
        return 'Custom (HTTP URL)';
    }

    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'Global',
            'features'    => ['dlt'],
            'fields'      => [
                ['key' => 'http_method', 'label' => 'HTTP Method', 'help' => '', 'type' => 'select', 'required' => true, 'default' => 'GET', 'options' => ['GET' => 'GET', 'POST' => 'POST']],
                ['key' => 'api_url',     'label' => 'API URL',     'help' => 'Placeholders: [app_number], [app_message], [dlt_template_id], [dlt_pe_id], [sender_id].', 'type' => 'textarea', 'required' => true],
            ],
            'setup_steps' => [
                'Paste the full send-SMS URL from your provider panel.',
                'Replace the recipient with [app_number] and the text with [app_message].',
                'DLT panels: put [dlt_template_id] / [dlt_pe_id] / [sender_id] where the panel expects them.',
            ],
        ]);
    }

    /**
     * Send SMS by replacing URL placeholders and firing an HTTP request.
     */
    public function send(SmsMessage $message): SmsResult
    {
        $apiUrl     = (string) $this->cred('api_url', '');
        $httpMethod = strtoupper((string) $this->cred('http_method', 'GET'));

        if ($apiUrl === '') {
            Log::error('Custom SMS Gateway: API URL is not configured.');

            return SmsResult::failed('Custom SMS gateway: API URL is not configured.');
        }

        // Replace placeholders in the URL
        $url = str_replace(
            ['[app_number]', '[app_message]', '[dlt_template_id]', '[dlt_pe_id]', '[sender_id]'],
            [
                rawurlencode($message->to),
                rawurlencode($message->body),
                rawurlencode($message->dltTemplateId),
                rawurlencode($message->dltPeId),
                rawurlencode($message->senderId),
            ],
            $apiUrl
        );

        try {
            $response = ($httpMethod === 'POST')
                ? Http::withoutVerifying()->timeout(15)->post($url)
                : Http::withoutVerifying()->timeout(15)->get($url);

            $this->lastResponseBody = $response->body();

            if ($response->successful()) {
                // Many SMS panels answer HTTP 200 even when the send FAILED and
                // report the real outcome in a JSON body (e.g. {"status":"error",
                // "message":"Template ID Missing or Invalid"}). Treat those as
                // failures instead of logging a false "sent".
                if ($this->bodyIndicatesError($response->body())) {
                    Log::error("Custom SMS Gateway: provider rejected the message for {$message->to}.", [
                        'body' => mb_substr($response->body(), 0, 500),
                    ]);

                    return SmsResult::failed('Provider rejected the message.', $response->body());
                }

                // Body logged too: DLT panels return a message-id here, which is
                // the only handle for delivery-report lookups when a "sent" SMS
                // never arrives (operator-level scrubbing).
                Log::info("Custom SMS Gateway: Message sent to {$message->to}.", [
                    'status' => $response->status(),
                    'body'   => mb_substr($response->body(), 0, 300),
                ]);

                return SmsResult::sent(null, $response->body());
            }

            Log::error("Custom SMS Gateway: Failed to send to {$message->to}.", [
                'status' => $response->status(),
                'body'   => mb_substr($response->body(), 0, 500),
            ]);

            return SmsResult::failed("HTTP {$response->status()} from provider.", $response->body());
        } catch (\Exception $e) {
            $this->lastResponseBody = $e->getMessage();
            Log::error('Custom SMS Gateway Exception: ' . $e->getMessage(), [
                'to' => $message->to,
            ]);

            return SmsResult::failed($e->getMessage());
        }
    }

    /**
     * Detect provider-level failure hidden inside an HTTP 200 JSON body.
     * Conservative: non-JSON bodies keep the legacy HTTP-status behaviour.
     */
    private function bodyIndicatesError(string $body): bool
    {
        $json = json_decode(trim($body), true);

        if (!is_array($json)) {
            return false;
        }

        foreach (['status', 'Status', 'type', 'result', 'Result'] as $key) {
            if (isset($json[$key]) && is_string($json[$key])
                && in_array(strtolower($json[$key]), ['error', 'failed', 'fail', 'failure'], true)) {
                return true;
            }
        }

        if (array_key_exists('success', $json)
            && in_array($json['success'], [false, 'false', 0, '0'], true)) {
            return true;
        }

        return false;
    }
}
