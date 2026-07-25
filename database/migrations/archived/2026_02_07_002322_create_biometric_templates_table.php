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
        Schema::create('biometric_templates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id');
            // Matches biometric_id on Students/Staff tables (e.g., "1001")
            $table->string('user_id'); 
            // 0-9 for fingerprints, >9 for faces usually, dependent on ZKTeco spec
            $table->integer('finger_index'); 
            // The actual template data (Base64 encoded string from SDK)
            $table->longText('template_data'); 
            // e.g., "10.0", "9.0", "FACE"
            $table->string('template_version')->default('10.0'); 
            
            // Sync metadata
            $table->timestamps();
            
            // Unique constraint: One finger per user per school
            // (If you want to support multiple templates for same finger, remove unique)
            $table->unique(['school_id', 'user_id', 'finger_index'], 'unique_user_finger');
            
            $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('biometric_templates');
    }
};
