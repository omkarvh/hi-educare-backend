<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Timetable enhancement — Phase 5.1 (Period Sets / Shifts).
 *
 * Until now every class in a school shared ONE flat list of time slots (periods),
 * so a school could not run a morning shift alongside an evening shift, nor give
 * pre-primary classes different period timings than seniors.
 *
 * This migration introduces a `period_sets` table (a named collection of periods —
 * a "shift" / "timetable group"), links each `time_slot` to a set, and lets each
 * `school_class` point at the set it follows (NULL = the school's default set).
 *
 * Backfill creates one "Default" set per school that already has periods and
 * attaches every existing slot to it, so behaviour is unchanged on upgrade.
 * See docs/timetable-enhancement-plan.md §9.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('period_sets')) {
            Schema::create('period_sets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->string('name');                       // e.g. "Morning Shift", "Primary Wing"
                $table->string('description')->nullable();
                $table->boolean('is_default')->default(false); // the fallback set for classes with none assigned
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();

                $table->index(['school_id', 'sort_order']);
            });
        }

        Schema::table('time_slots', function (Blueprint $table) {
            if (!Schema::hasColumn('time_slots', 'period_set_id')) {
                $table->foreignId('period_set_id')->nullable()->after('academic_session_id')
                    ->constrained('period_sets')->nullOnDelete();
            }
        });

        Schema::table('school_classes', function (Blueprint $table) {
            if (!Schema::hasColumn('school_classes', 'period_set_id')) {
                // NULL = follow the school's default set. A class opts into a specific
                // shift by pointing here.
                $table->foreignId('period_set_id')->nullable()->after('coordinator_id')
                    ->constrained('period_sets')->nullOnDelete();
            }
        });

        $this->backfill();
    }

    /**
     * Give every school that already has periods a "Default" set and attach all of
     * its existing slots. Schools with no slots get nothing (a set is created on
     * demand when they first use the Period Sets manager / wizard).
     */
    private function backfill(): void
    {
        $schoolIds = DB::table('time_slots')
            ->whereNull('period_set_id')
            ->distinct()
            ->pluck('school_id');

        foreach ($schoolIds as $schoolId) {
            // Reuse an existing default set for this school if one somehow exists.
            $setId = DB::table('period_sets')
                ->where('school_id', $schoolId)
                ->where('is_default', true)
                ->value('id');

            if (!$setId) {
                $setId = DB::table('period_sets')->insertGetId([
                    'school_id'   => $schoolId,
                    'name'        => 'Default',
                    'description' => 'Default period set (auto-created from existing periods).',
                    'is_default'  => true,
                    'sort_order'  => 0,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            }

            DB::table('time_slots')
                ->where('school_id', $schoolId)
                ->whereNull('period_set_id')
                ->update(['period_set_id' => $setId]);
        }
    }

    public function down(): void
    {
        Schema::table('school_classes', function (Blueprint $table) {
            if (Schema::hasColumn('school_classes', 'period_set_id')) {
                $table->dropConstrainedForeignId('period_set_id');
            }
        });

        Schema::table('time_slots', function (Blueprint $table) {
            if (Schema::hasColumn('time_slots', 'period_set_id')) {
                $table->dropConstrainedForeignId('period_set_id');
            }
        });

        Schema::dropIfExists('period_sets');
    }
};
