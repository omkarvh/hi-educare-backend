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
        Schema::table('visitor_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('student_id')->nullable()->after('school_id');
            $table->unsignedBigInteger('user_id')->nullable()->after('student_id');
            $table->dateTime('appointment_datetime')->nullable()->after('person_to_meet');
            $table->string('status', 30)->default('completed')->after('appointment_datetime'); // scheduled, active_walk_in, completed, cancelled
            $table->string('visit_type', 30)->default('walk_in')->after('status'); // walk_in, appointment
            
            $table->foreign('student_id')->references('id')->on('students')->onDelete('set null');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('visitor_logs', function (Blueprint $table) {
            $table->dropForeign(['student_id']);
            $table->dropForeign(['user_id']);
            $table->dropColumn(['student_id', 'user_id', 'appointment_datetime', 'status', 'visit_type']);
        });
    }
};
