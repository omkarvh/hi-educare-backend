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
        Schema::table('biometric_device_users', function (Blueprint $table) {
            $table->unsignedBigInteger('student_id')->nullable()->after('biometric_id');
            $table->unsignedBigInteger('staff_id')->nullable()->after('student_id');

            $table->foreign('student_id')->references('id')->on('students')->onDelete('set null');
            $table->foreign('staff_id')->references('id')->on('staff')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('biometric_device_users', function (Blueprint $table) {
            $table->dropForeign(['student_id']);
            $table->dropForeign(['staff_id']);
            $table->dropColumn(['student_id', 'staff_id']);
        });
    }
};
