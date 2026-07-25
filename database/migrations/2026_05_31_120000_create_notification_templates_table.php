<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Editable notification templates — the opt-in layer that sits on top of the
 * existing hardcoded notification messages.
 *
 *  - school_id NULL  → platform-default template (seeded by superadmin).
 *  - school_id set   → that school's override.
 *
 * Resolution order at send time: school template → platform default → none
 * (caller falls back to the legacy hardcoded toXxx() output). This table being
 * empty/dormant changes nothing about current behaviour.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_templates', function (Blueprint $table): void {
            $table->id();

            // NULL school_id = platform default. Nullable FK so defaults survive
            // even though no school owns them.
            $table->foreignId('school_id')->nullable()
                ->constrained('schools')->cascadeOnDelete();

            $table->foreignId('notification_type_id')
                ->constrained('notification_types')->cascadeOnDelete();

            $table->string('channel', 20);          // email | sms | whatsapp | push
            $table->string('language', 10)->default('en');

            // Shared content (placeholders use {{variable}} syntax).
            $table->string('subject')->nullable();  // email subject
            $table->longText('body')->nullable();   // email/sms/whatsapp/push body

            // WhatsApp provider routing + Meta/360dialog template binding.
            $table->string('provider', 30)->nullable();          // custom | sendwapi | meta_cloud | 360dialog
            $table->string('meta_template_name')->nullable();
            $table->string('meta_template_language', 10)->nullable();
            $table->json('meta_components')->nullable();          // variable → positional-slot map

            // India SMS DLT (regulatory) binding.
            $table->string('dlt_template_id')->nullable();
            $table->string('dlt_pe_id')->nullable();
            $table->string('sender_id')->nullable();

            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            // One template per (owner, type, channel, language). NOTE: MySQL treats
            // NULL school_id as distinct, so uniqueness of platform defaults is
            // enforced by the seeder's updateOrCreate, not this index.
            $table->unique(
                ['school_id', 'notification_type_id', 'channel', 'language'],
                'notif_tpl_unique'
            );
            $table->index(['notification_type_id', 'channel', 'is_active'], 'notif_tpl_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_templates');
    }
};
