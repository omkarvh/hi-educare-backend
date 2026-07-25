<?php

declare(strict_types=1);

namespace App\Services\SmsGateways;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SinchGateway extends AbstractSmsGateway
{
    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'Global',
            'features'    => ['unicode', 'dlr', 'bulk'],
            'docs_url'    => 'https://developers.sinch.com/docs/sms',
            'fields'      => [
                ['key' => 'service_plan_id', 'label' => 'Service Plan ID', 'help' => 'From Sinch dashboard → SMS → APIs.', 'type' => 'text', 'required' => true],
                ['key' => 'api_token',       'label' => 'API Token',       'help' => '', 'type' => 'password', 'required' => true],
                ['key' => 'sender',          'label' => 'From (number or sender ID)', 'help' => '', 'type' => 'text', 'required' => true],
                ['key' => 'api_region',      'label' => 'API Region',      'help' => 'Must match the region of your service plan.', 'type' => 'select', 'required' => true, 'default' => 'us', 'options' => ['us' => 'US', 'eu' => 'EU', 'au' => 'AU', 'br' => 'BR', 'ca' => 'CA']],
            ],
        ]);
    }

    public function send(SmsMessage $message): SmsResult
    {
        if ($fail = $this->missingCredentials('service_plan_id', 'api_token', 'sender')) {
            return $fail;
        }

        $region = (string) $this->cred('api_region', 'us');
        $plan   = $this->cred('service_plan_id');
        $url    = "https://{$region}.sms.api.sinch.com/xms/v1/{$plan}/batches";

        try {
            $response = Http::withToken((string) $this->cred('api_token'))
                ->timeout(15)
                ->post($url, [
                    'from' => $message->senderId !== '' ? $message->senderId : $this->cred('sender'),
                    'to'   => [$this->digitsOnly($message->to)],
                    'body' => $message->body,
                ]);

            $this->lastResponseBody = $response->body();

            if ($response->successful()) {
                $id = $response->json('id');
                Log::info("Sinch SMS sent successfully to {$message->to}.", ['batch_id' => $id]);

                return SmsResult::sent($id, $response->body());
            }

            Log::error("Sinch SMS failed for {$message->to}.", ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 500)]);

            return SmsResult::failed($response->json('text') ?? "HTTP {$response->status()} from Sinch.", $response->body());
        } catch (\Exception $e) {
            $this->lastResponseBody = $e->getMessage();
            Log::error("Sinch SMS Exception for {$message->to}: " . $e->getMessage());

            return SmsResult::failed($e->getMessage());
        }
    }
}
