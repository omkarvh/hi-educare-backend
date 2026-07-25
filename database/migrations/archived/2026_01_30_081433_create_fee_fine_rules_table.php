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
        Schema::create('fee_fine_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->foreignId('fee_group_id')->constrained()->onDelete('cascade');
            $table->integer('day_range_start')->comment('Days after due date to start applying this rule');
            $table->integer('day_range_end')->nullable()->comment('Days after due date to end applying this rule');
            $table->string('fine_type')->default('fixed'); // fixed, percentage
            $table->decimal('fine_amount', 10, 2);
            $table->timestamps();
            
            $table->index(['school_id', 'fee_group_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fee_fine_rules');
    }
};
