<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('notification_types', function (Blueprint $table) {
            $table->string('icon')->nullable()->after('description');
        });

        // Seed default icons and new types
        $icons = [
            'behaviour_incident'      => 'fas fa-shield-alt',
            'bus_proximity_alert'     => 'fas fa-bus',
            'exam_result'             => 'fas fa-poll',
            'fee_reminder_due'        => 'fas fa-clock',
            'fee_submission'          => 'fas fa-receipt',
            'homework_assigned'      => 'fas fa-book-open',
            'library_book_issue'      => 'fas fa-book',
            'live_class_start'        => 'fas fa-video',
            'login_credential'        => 'fas fa-key',
            'online_admission_submit' => 'fas fa-user-plus',
            'online_exam_publish'     => 'fas fa-laptop-code',
            'parent_fee_paid'         => 'fas fa-credit-card',
            'student_absent'          => 'fas fa-user-clock',
            'student_attendance'      => 'fas fa-check-square',
            'student_leave_apply'     => 'fas fa-calendar-times',
            'transport_fees'          => 'fas fa-bus-alt',
        ];

        foreach ($icons as $name => $icon) {
            \Illuminate\Support\Facades\DB::table('notification_types')
                ->where('name', $name)
                ->update(['icon' => $icon]);
        }

        // Add bulk marksheet types
        \Illuminate\Support\Facades\DB::table('notification_types')->insertOrIgnore([
            [
                'name'        => 'bulk_marksheet_ready',
                'description' => 'Sent when a bulk marksheet generation is complete.',
                'icon'        => 'fas fa-file-pdf',
                'is_active'   => 1,
                'created_at'  => now(),
                'updated_at'  => now(),
            ],
            [
                'name'        => 'bulk_marksheet_failed',
                'description' => 'Sent when a bulk marksheet generation fails.',
                'icon'        => 'fas fa-exclamation-triangle',
                'is_active'   => 1,
                'created_at'  => now(),
                'updated_at'  => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::table('notification_types', function (Blueprint $table) {
            $table->dropColumn('icon');
        });

        \Illuminate\Support\Facades\DB::table('notification_types')
            ->whereIn('name', ['bulk_marksheet_ready', 'bulk_marksheet_failed'])
            ->delete();
    }
};
