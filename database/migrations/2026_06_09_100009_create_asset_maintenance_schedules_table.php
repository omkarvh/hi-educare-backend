<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Preventive / planned maintenance schedules. A schedule rolls its
 * next_due_date forward each time a linked work log is completed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_maintenance_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->foreignId('asset_id')->constrained('assets')->onDelete('cascade');

            $table->string('title');
            $table->enum('maintenance_type', ['preventive', 'calibration', 'inspection', 'servicing', 'repair'])->default('preventive');
            $table->enum('frequency', ['one_time', 'weekly', 'monthly', 'quarterly', 'half_yearly', 'yearly', 'custom'])->default('monthly');
            $table->integer('interval_days')->nullable(); // used when frequency = custom

            $table->date('next_due_date');
            $table->date('last_performed_date')->nullable();

            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('vendor_id')->nullable()->constrained('inventory_suppliers')->nullOnDelete();

            $table->decimal('estimated_cost', 14, 2)->nullable();
            $table->integer('reminder_days_before')->default(7);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();

            $table->timestamps();
            $table->index(['next_due_date', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_maintenance_schedules');
    }
};
