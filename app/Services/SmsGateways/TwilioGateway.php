<?php

declare(strict_types=1);

namespace App\Services\SmsGateways;

use Illuminate\Support\Facades\Log;
use Twilio\Rest\Client;

class TwilioGateway extends AbstractSmsGateway
{
    public static function schema(): array
    {
        return static::mergeSchema([
            'region'      => 'Global',
            'features'    => ['unicode', 'dlr'],
            'docs_url'    => 'https://www.twilio.com/docs/sms',
            'fields'      => [
                ['key' => 'key_id',     'label' => 'Account SID',   'help' => 'From your Twilio Console dashboard.', 'type' => 'text',     'required' => true],
                ['key' => 'key_secret', 'label' => 'Auth Token',    'help' => '', 'type' => 'password', 'required' => true],
                ['key' => 'other',      'label' => '"From" Number', 'help' => 'A Twilio number in E.164 format, e.g. +14155552671.', 'type' => 'text', 'required' => true],
            ],
            'setup_steps' => [
                'Create an account at twilio.com and buy (or verify) a sending number.',
                'Copy the Account SID and Auth Token from the Console dashboard.',
            ],
        ]);
    }

    /**
     * Twilio status callback: form POST with MessageSid + MessageStatus
     * (delivered | undelivered | failed are final; others are ignored).
     */
    public static function parseDlr(\Illuminate\Http\Request $request): array
    {
        $sid = (string) $request->input('MessageSid', '');
        $status = strtolower((string) $request->input('MessageStatus', ''));

        if ($sid === '' || !in_array($status, ['delivered', 'undelivered', 'failed'], true)) {
            return [];
        }

        return [[
            'provider_message_id' => $sid,
            'delivered'           => $status === 'delivered',
            'detail'              => $status . ($request->filled('ErrorCode') ? ' (error ' . $request->input('ErrorCode') . ')' : ''),
        ]];
    }

    public function send(SmsMessage $message): SmsResult
    {
        $sid   = $this->cred('key_id');
        $token = $this->cred('key_secret');
        $from  = $this->cred('other');

        if (!$sid || !$token || !$from) {
            Log::error('Twilio Gateway could not be initialized. Credentials missing.');

            return SmsResult::failed('Twilio credentials missing (Account SID, Auth Token, or From number).');
        }

        try {
            $sent = (new Client($sid, $token))->messages->create($message->to, [
                'from' => $from,
                'body' => $message->body,
            ]);

            $this->lastResponseBody = $sent->sid;
            Log::info("Twilio SMS sent successfully to {$message->to}.", ['sid' => $sent->sid]);

            return SmsResult::sent($sent->sid);
        } catch (\Exception $e) {
            $this->lastResponseBody = $e->getMessage();
            Log::error("Failed to send Twilio SMS to {$message->to}: " . $e->getMessage());

            return SmsResult::failed($e->getMessage());
        }
    }
}
