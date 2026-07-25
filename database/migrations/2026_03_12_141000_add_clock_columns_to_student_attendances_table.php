<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_attendances', function (Blueprint $table) {
            $table->dateTime('punch_in_time')->nullable()->after('remarks');
            $table->dateTime('punch_out_time')->nullable()->after('punch_in_time');
            $table->unsignedBigInteger('punch_in_biometric_log_id')->nullable()->after('punch_out_time');
            $table->unsignedBigInteger('punch_out_biometric_log_id')->nullable()->after('punch_in_biometric_log_id');

            $table->foreign('punch_in_biometric_log_id')
                ->references('id')->on('biometric_logs')->onDelete('set null');
            $table->foreign('punch_out_biometric_log_id')
                ->references('id')->on('biometric_logs')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('student_attendances', function (Blueprint $table) {
            $table->dropForeign(['punch_in_biometric_log_id']);
            $table->dropForeign(['punch_out_biometric_log_id']);
            $table->dropColumn([
                'punch_in_time',
                'punch_out_time',
                'punch_in_biometric_log_id',
                'punch_out_biometric_log_id',
            ]);
        });
    }
};
