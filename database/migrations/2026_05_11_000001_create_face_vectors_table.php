<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('face_vectors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->json('vector')->comment('128-d Float64 array from face-api.js');
            $table->string('model_version', 20)->default('faceapi-0.22');
            $table->enum('source', ['app', 'web', 'cron'])->default('app');
            $table->string('snapshot_path', 255)->nullable()->comment('Enrollment photo for audit');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['school_id', 'is_active'], 'idx_school_active');
            $table->index('user_id', 'idx_user');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('face_vectors');
    }
};
