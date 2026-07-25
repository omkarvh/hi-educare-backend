<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\SmsGateway;

return new class extends Migration {
    public function up(): void
    {
        // Only insert if it doesn't already exist
        if (!SmsGateway::where('name', 'Africastalking')->exists()) {
            SmsGateway::create([
                'name'                => 'Africastalking',
                'credentials'         => [
                    'key_id'     => '',
                    'key_secret' => '',
                    'other'      => '',
                ],
                'is_active'           => false,
                'is_platform_default' => false,
            ]);
        }
    }

    public function down(): void
    {
        SmsGateway::where('name', 'Africastalking')->delete();
    }
};
