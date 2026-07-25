<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_years', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->string('name'); // "FY 2026-27"
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_current')->default(false);
            $table->boolean('is_locked')->default(false);
            $table->timestamps();

            $table->unique(['school_id', 'name'], 'financial_years_school_name_unique');
            $table->index(['school_id', 'start_date', 'end_date'], 'financial_years_school_range_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_years');
    }
};
