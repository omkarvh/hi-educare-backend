<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Custody / allocation records. Polymorphic `assignable` lets an asset be held
 * by a Staff member, Department, Class/Room (or Student, later). One asset has
 * at most one row with status = 'active' (enforced in AssetAssignmentService).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->foreignId('asset_id')->constrained('assets')->onDelete('cascade');

            // Polymorphic holder (Staff / Department / SchoolClass / Student).
            $table->morphs('assignable');
            $table->string('assignee_name'); // frozen snapshot, survives renames/deletes

            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('assigned_date');
            $table->date('expected_return_date')->nullable();
            $table->date('returned_date')->nullable();
            $table->foreignId('received_back_by')->nullable()->constrained('users')->nullOnDelete();

            $table->enum('condition_on_assign', ['new', 'good', 'fair', 'poor', 'damaged'])->default('good');
            $table->enum('condition_on_return', ['new', 'good', 'fair', 'poor', 'damaged'])->nullable();

            $table->enum('status', ['active', 'returned', 'transferred', 'lost'])->default('active');
            $table->text('remarks')->nullable();

            $table->timestamps();
            $table->index(['asset_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_assignments');
    }
};
