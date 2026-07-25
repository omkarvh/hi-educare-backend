<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Register the `admission_followup_due` notification type on existing installs
 * so schools can toggle the Lead Management follow-up reminder (email/SMS/
 * WhatsApp/push). Idempotent — the seeder covers fresh installs.
 */
return new class extends Migration
{
    public function up(): void
    {
        $exists = DB::table('notification_types')->where('name', 'admission_followup_due')->exists();
        if (!$exists) {
            DB::table('notification_types')->insert([
                'name' => 'admission_followup_due',
                'description' => 'Daily reminder to lead owners about admission follow-up tasks due today or overdue.',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('notification_types')->where('name', 'admission_followup_due')->delete();
    }
};
