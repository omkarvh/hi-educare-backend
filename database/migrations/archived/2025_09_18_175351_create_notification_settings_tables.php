<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Table for the Superadmin to define what notifications exist.
        Schema::create('notification_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique(); // e.g., 'parent_fee_paid', 'student_absent_alert'
            $table->string('description');
            $table->boolean('is_active')->default(true); // Superadmin master switch
            $table->timestamps();
        });

        // Pivot table for School Admins to configure their settings for each type.
        Schema::create('school_notification_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->foreignId('notification_type_id')->constrained()->onDelete('cascade');
            $table->boolean('send_email')->default(false);
            $table->boolean('send_sms')->default(false);
            // You can add 'send_whatsapp' here later
            $table->timestamps();
            
            // =========================================================================
            // THE FIX: Manually specify a shorter name for the unique index.
            // =========================================================================
            $table->unique(['school_id', 'notification_type_id'], 'school_notification_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_notification_settings');
        Schema::dropIfExists('notification_types');
    }
};