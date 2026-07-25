<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Timetable enhancement — Phase 1 (foundation).
 *
 * Adds academic-session scoping, a teaching/break type, and an explicit
 * sort order to time slots (periods). See docs/timetable-enhancement-plan.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('time_slots', function (Blueprint $table) {
            if (!Schema::hasColumn('time_slots', 'academic_session_id')) {
                $table->foreignId('academic_session_id')->nullable()->after('school_id')
                    ->constrained('academic_sessions')->nullOnDelete();
            }
            if (!Schema::hasColumn('time_slots', 'type')) {
                // 'teaching' = a real period; 'break' = recess/lunch (not assignable).
                $table->enum('type', ['teaching', 'break'])->default('teaching')->after('name');
            }
            if (!Schema::hasColumn('time_slots', 'sort_order')) {
                $table->unsignedInteger('sort_order')->default(0)->after('end_time');
            }
        });

        // Backfill academic_session_id with each school's current session.
        foreach (DB::table('academic_sessions')->where('is_current', true)->get(['id', 'school_id']) as $session) {
            DB::table('time_slots')
                ->where('school_id', $session->school_id)
                ->whereNull('academic_session_id')
                ->update(['academic_session_id' => $session->id]);
        }

        // Backfill sort_order per school, ordered by start time, so the grid keeps its current order.
        foreach (DB::table('time_slots')->distinct()->pluck('school_id') as $schoolId) {
            $slots = DB::table('time_slots')->where('school_id', $schoolId)->orderBy('start_time')->get(['id']);
            $order = 0;
            foreach ($slots as $slot) {
                DB::table('time_slots')->where('id', $slot->id)->update(['sort_order' => $order++]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('time_slots', function (Blueprint $table) {
            if (Schema::hasColumn('time_slots', 'academic_session_id')) {
                $table->dropConstrainedForeignId('academic_session_id');
            }
            if (Schema::hasColumn('time_slots', 'type')) {
                $table->dropColumn('type');
            }
            if (Schema::hasColumn('time_slots', 'sort_order')) {
                $table->dropColumn('sort_order');
            }
        });
    }
};
