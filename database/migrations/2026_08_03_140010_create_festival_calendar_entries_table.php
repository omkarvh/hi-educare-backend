<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A seeded date table for festivals — deliberately NOT an algorithm. Indian
 * festival dates are astronomical and regionally variable; a wrong Diwali date
 * is worse than no feature. Platform-seeded master rows carry school_id = null
 * (Diwali, Holi, Eid, Christmas, Pongal, Onam, …); a school's own days
 * (Founder's Day, Annual Day) carry its school_id. Movable feasts get an
 * explicit per-year date list in `observed_dates`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('festival_calendar_entries', function (Blueprint $table) {
            $table->id();
            // Nullable: null = platform-seeded master festival shared by all schools.
            $table->foreignId('school_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->date('date')->nullable();               // fixed-date festivals
            $table->string('lunar_rule')->nullable();        // human note only — never computed in code
            $table->json('observed_dates')->nullable();      // movable feasts: explicit per-year date list
            $table->string('region', 8)->nullable();         // PB, TN, KL, ALL … nullable = all
            $table->foreignId('default_template_id')->nullable()->constrained('ready_templates')->nullOnDelete();
            $table->boolean('is_active')->default(true);     // a school can mute a festival
            $table->timestamps();

            $table->index(['school_id', 'is_active']);
            $table->index('region');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('festival_calendar_entries');
    }
};
