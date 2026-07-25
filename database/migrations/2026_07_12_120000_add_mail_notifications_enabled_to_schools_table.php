<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-school gate for sending notification email through the PLATFORM SMTP.
 *
 * Mirrors sms_notifications_enabled: the flag gates the platform mailer only —
 * a school's own SMTP (mail_enabled + mail_config) always unlocks email via
 * School::canSendEmail(). Auth-critical mail (password reset, OTP, login
 * credentials) is never gated.
 *
 * Default TRUE so existing schools keep sending exactly as before; the
 * superadmin can switch new/abusive schools off from the school edit page.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table): void {
            $table->boolean('mail_notifications_enabled')->default(true)->after('sms_notifications_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table): void {
            $table->dropColumn('mail_notifications_enabled');
        });
    }
};
