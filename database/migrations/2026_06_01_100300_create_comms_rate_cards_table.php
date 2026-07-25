<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Superadmin-set pricing for the platform comms path. Category-based from day one:
 *   WhatsApp → utility | marketing | authentication
 *   SMS      → transactional | promotional
 *
 * A `category = null` row acts as the per-channel fallback rate when a template
 * carries no category. Each per-message send debits the matching active rate.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comms_rate_cards', function (Blueprint $table): void {
            $table->id();

            $table->enum('channel', ['whatsapp', 'sms']);
            $table->string('category', 30)->nullable();   // null = per-channel fallback rate
            $table->decimal('rate', 10, 4);               // ₹ charged per message
            $table->boolean('is_active')->default(true);
            $table->date('effective_from')->nullable();

            $table->timestamps();

            $table->index(['channel', 'category', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comms_rate_cards');
    }
};
