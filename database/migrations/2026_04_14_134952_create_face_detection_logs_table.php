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
        Schema::create('face_detection_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id')->index();
            $table->unsignedBigInteger('biometric_device_id')->index();
            $table->string('detected_user_id')->nullable()->index()->comment('Null = unknown/unmatched face');
            $table->string('detected_name')->nullable()->comment('Resolved name at detection time');
            $table->string('detection_type', 10)->default('face')->comment('face or qr');
            $table->float('confidence')->nullable()->comment('Face distance (lower = better match)');
            $table->boolean('is_live')->default(true)->comment('Anti-spoofing liveness check result');
            $table->string('snapshot_path')->nullable()->comment('Relative path to saved JPEG snapshot');
            $table->dateTime('detected_at')->index();
            $table->timestamps();

            $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
            $table->foreign('biometric_device_id')->references('id')->on('biometric_devices')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('face_detection_logs');
    }
};
