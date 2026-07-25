<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Append-only lifecycle ledger. Every custody / location / status / maintenance
 * / disposal event writes one row, optionally linked (polymorphically) to the
 * source record that caused it. Seeded from Phase 1 (the "registered" event).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->foreignId('asset_id')->constrained('assets')->onDelete('cascade');

            $table->enum('movement_type', [
                'registered', 'assigned', 'returned', 'transferred',
                'location_change', 'status_change', 'maintenance_out',
                'maintenance_in', 'depreciation', 'disposed', 'audit_verified',
            ]);

            $table->string('from_location')->nullable();
            $table->string('to_location')->nullable();
            $table->string('from_label')->nullable(); // custody snapshot
            $table->string('to_label')->nullable();

            // Polymorphic link back to the source row (assignment/maintenance/...).
            $table->nullableMorphs('reference');

            $table->foreignId('moved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('moved_at');
            $table->text('remarks')->nullable();

            $table->timestamps();
            $table->index(['asset_id', 'moved_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_movements');
    }
};
