<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * HOD-routing layer. Keyed by the existing free-text `staff.department` value
 * (no risky migration of existing staff) → the head who reviews that
 * department's lesson plans. Absence of a row means "skip to principal".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('department_heads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('department');
            $table->foreignId('head_staff_id')->constrained('staff')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['school_id', 'department']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('department_heads');
    }
};
