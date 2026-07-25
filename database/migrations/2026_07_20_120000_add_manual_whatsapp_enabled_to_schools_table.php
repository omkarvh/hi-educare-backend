<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-school on/off switch for the manual "click-to-chat" WhatsApp buttons
 * (Due Fees / All Transactions etc). Independent of whatsapp_enabled, which
 * gates the automated API gateway — this only controls the wa.me buttons
 * staff click by hand. Defaults to true: the feature needs no setup, so it
 * should just work until a school explicitly turns it off.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->boolean('manual_whatsapp_enabled')->default(true)->after('whatsapp_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn('manual_whatsapp_enabled');
        });
    }
};
