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
        Schema::create('biometric_device_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('biometric_device_id')->constrained()->onDelete('cascade');
            $table->string('biometric_id'); // The ID on the device (EnrollNumber)
            $table->string('name')->nullable();
            $table->integer('role')->default(0); // 0=User, 3=Admin
            $table->string('card_number')->nullable();
            $table->timestamps();

            // Unique composite key: device + user_id
            $table->unique(['biometric_device_id', 'biometric_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('biometric_device_users');
    }
};
