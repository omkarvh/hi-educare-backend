<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Register the `lead_application_request` notification type on existing installs
 * so schools can toggle the "complete your application" link (email/SMS/
 * WhatsApp). Idempotent — NotificationTypeSeeder covers fresh installs.
 */
return new class extends Migration
{
    public function up(): void
    {
        $exists = DB::table('notification_types')->where('name', 'lead_application_request')->exists();

        if (!$exists) {
            DB::table('notification_types')->insert([
                'name' => 'lead_application_request',
                'description' => 'Asks an applicant to complete their admission application on the public self-service page.',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('notification_types')->where('name', 'lead_application_request')->delete();
    }
};
