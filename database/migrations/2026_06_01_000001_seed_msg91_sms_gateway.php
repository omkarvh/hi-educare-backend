<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\SmsGateway;

return new class extends Migration {
    public function up(): void
    {
        // Only insert if it doesn't already exist
        if (!SmsGateway::where('name', 'MSG91')->exists()) {
            SmsGateway::create([
                'name'                => 'MSG91',
                'credentials'         => [
                    'auth_key'        => '',
                    'sender_id'       => '',
                    'route'           => '4',
                    'country'         => '91',
                    'dlt_template_id' => '',
                ],
                'is_active'           => false,
                'is_platform_default' => false,
            ]);
        }
    }

    public function down(): void
    {
        SmsGateway::where('name', 'MSG91')->delete();
    }
};
