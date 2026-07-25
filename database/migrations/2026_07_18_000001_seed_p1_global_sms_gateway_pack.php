<?php

use App\Models\SmsGateway;
use App\Services\SmsGateways\SmsGatewayRegistry;
use Illuminate\Database\Migrations\Migration;

/**
 * P1 global SMS gateway pack: seed one inactive row for every gateway class
 * registered in app/Services/SmsGateways that doesn't have a row yet. Field
 * defaults from each gateway's schema() pre-fill the credentials array so
 * the superadmin form opens with sensible values (routes, endpoints).
 *
 * Idempotent: re-running skips existing rows (case-insensitive on name).
 */
return new class extends Migration {
    /** The P1 pack — used by down() so we never delete the original six. */
    private const P1_NAMES = [
        'Vonage', 'Plivo', 'Infobip', 'Sinch', 'MessageBird', 'ClickSend', 'Telnyx',
        'Fast2SMS', 'TextLocal', 'Kaleyra', 'TwoFactor',
        'Termii', 'Clickatell', 'BulkSMS', 'Hubtel', 'Beem',
        'BulkSMSBD', 'NotifyLk', 'SparrowSMS',
        'Msegat', 'Unifonic',
        'Semaphore', 'Zenziva', 'OneWaySMS',
        'Zenvia', 'SMSAPI',
    ];

    public function up(): void
    {
        $existing = SmsGateway::pluck('name')
            ->map(fn ($name) => strtolower($name))
            ->all();

        foreach (SmsGatewayRegistry::all() as $name => $schema) {
            if (in_array(strtolower($name), $existing, true)) {
                continue;
            }

            // Pre-fill credentials with the schema's field defaults.
            $credentials = [];
            foreach ($schema['fields'] as $field) {
                $credentials[$field['key']] = (string) ($field['default'] ?? '');
            }

            SmsGateway::create([
                'name'                => $name,
                'credentials'         => $credentials,
                'is_active'           => false,
                'is_platform_default' => false,
            ]);
        }
    }

    public function down(): void
    {
        // Remove only the P1 pack rows, and never an active platform default.
        SmsGateway::whereIn('name', self::P1_NAMES)
            ->where('is_platform_default', false)
            ->delete();
    }
};
