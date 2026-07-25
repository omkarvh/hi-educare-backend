<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds a `category` to notification templates so the Communication Wallet can price
 * a platform send. For Meta this is the WhatsApp template category
 * (utility|marketing|authentication); for SMS the DLT category
 * (transactional|promotional). Additive + nullable — dormant for the existing
 * free-text/own-gateway path.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notification_templates', function (Blueprint $table): void {
            $table->string('category', 30)->nullable()->after('sender_id');
        });

        // Backfill a sensible default category for the platform-default templates
        // (school_id IS NULL) so the rate lookup has something to match. Schools'
        // own templates stay null (they don't use the priced platform path).
        DB::table('notification_templates')
            ->whereNull('school_id')
            ->where('channel', 'whatsapp')
            ->whereNull('category')
            ->update(['category' => 'utility']);

        DB::table('notification_templates')
            ->whereNull('school_id')
            ->where('channel', 'sms')
            ->whereNull('category')
            ->update(['category' => 'transactional']);
    }

    public function down(): void
    {
        Schema::table('notification_templates', function (Blueprint $table): void {
            $table->dropColumn('category');
        });
    }
};
