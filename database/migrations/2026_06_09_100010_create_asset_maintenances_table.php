<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Maintenance work log — actual events (preventive completions + corrective
 * repairs). Optionally linked to a schedule it fulfils.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_maintenances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->foreignId('asset_id')->constrained('assets')->onDelete('cascade');
            $table->foreignId('asset_maintenance_schedule_id')->nullable()
                ->constrained('asset_maintenance_schedules')->nullOnDelete();

            $table->enum('maintenance_type', ['preventive', 'calibration', 'inspection', 'servicing', 'repair'])->default('servicing');
            $table->enum('status', ['scheduled', 'in_progress', 'completed', 'cancelled'])->default('scheduled');

            $table->date('reported_date');
            $table->date('scheduled_date')->nullable();
            $table->date('completed_date')->nullable();

            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('vendor_id')->nullable()->constrained('inventory_suppliers')->nullOnDelete();
            $table->string('external_provider')->nullable();

            $table->text('problem_description');
            $table->text('action_taken')->nullable();
            $table->decimal('cost', 14, 2)->default(0);
            $table->string('document')->nullable();
            $table->text('remarks')->nullable();

            $table->timestamps();
            $table->index(['asset_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_maintenances');
    }
};
