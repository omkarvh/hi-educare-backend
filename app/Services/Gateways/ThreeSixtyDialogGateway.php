<?php
namespace App\Services\Gateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

// RENAMED: Class name now starts with a letter.
class ThreeSixtyDialogGateway
{
    protected ?string $apiKey;
    protected string $apiUrl = 'https://waba.360dialog.io/v1/messages';

    protected ?string $namespace;

    public function __construct(array $credentials)
    {
        $this->apiKey = $credentials['key_id'] ?? null;
        $this->namespace = $credentials['namespace'] ?? null;
    }

    /**
     * Send an approved template message (type:template).
     *
     * @param array<string,list<string>> $components component => ordered text values
     *                                               (e.g. ['body' => ['Aarav','Term 1']])
     */
    public function sendTemplate(string $to, string $name, string $lang, array $components): bool
    {
        if (!$this->apiKey) {
            Log::error('360dialog Gateway could not be initialized. API Key is missing.');
            return false;
        }

        $recipient = preg_replace('/[^0-9]/', '', ltrim($to, '+')) ?? '';
        if ($recipient === '') {
            Log::error('360dialog template send: invalid recipient.');
            return false;
        }

        $template = [
            'name'       => $name,
            'language'   => ['policy' => 'deterministic', 'code' => $lang ?: 'en'],
            'components' => $this->buildComponents($components),
        ];

        // 360dialog v1 requires the WABA namespace for template (HSM) sends.
        if (!empty($this->namespace)) {
            $template['namespace'] = $this->namespace;
        }

        try {
            $response = Http::withHeaders([
                'D360-API-KEY' => $this->apiKey,
                'Content-Type' => 'application/json',
            ])->timeout(15)->post($this->apiUrl, [
                'recipient_type' => 'individual',
                'to'             => $recipient,
                'type'           => 'template',
                'template'       => $template,
            ]);

            if ($response->successful()) {
                Log::info("360dialog template '{$name}' sent to {$recipient}.");
                return true;
            }

            Log::error("360dialog template send failed to {$recipient}.", ['response' => mb_substr($response->body(), 0, 500)]);
            return false;
        } catch (\Exception $e) {
            Log::error("360dialog template Exception for {$recipient}: " . $e->getMessage());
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
                'type'       => $type,
                'parameters' => array_map(
                    static fn ($v) => ['type' => 'text', 'text' => (string) $v],
                    array_values($values)
                ),
            ];
        }

        return $out;
    }

    public function send(string $to, string $message): bool
    {
        if (!$this->apiKey) {
            Log::error('360dialog Gateway could not be initialized. API Key is missing.');
            return false;
        }

        $recipient = ltrim($to, '+');

        try {
            $response = Http::withHeaders([
                'D360-API-KEY' => $this->apiKey,
                'Content-Type' => 'application/json',
            ])->post($this->apiUrl, [
                'recipient_type' => 'individual',
                'to' => $recipient,
                'type' => 'text',
                'text' => [
                    'body' => $message
                ]
            ]);

            if ($response->successful() && $response->status() == 201) {
                Log::info("360dialog WhatsApp message sent successfully to {$recipient}.");
                return true;
            } else {
                Log::error("Failed to send 360dialog WhatsApp message to {$recipient}.", ['response' => $response->body()]);
                return false;
            }

        } catch (\Exception $e) {
            Log::error("360dialog WhatsApp Exception for {$recipient}: " . $e->getMessage());
            return false;
        }
    }
}