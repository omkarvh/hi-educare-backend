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
        Schema::create('staff_salaries', function (Blueprint $table) {
    $table->id();
    $table->foreignId('school_id')->constrained()->onDelete('cascade');
    $table->foreignId('staff_id')->unique()->constrained()->onDelete('cascade'); // Each staff has only one salary record
    $table->decimal('basic_salary', 10, 2);
    $table->json('earnings')->nullable(); // To store allowances like {"HRA": 5000, "Transport": 1000}
    $table->json('deductions')->nullable(); // To store deductions like {"PF": 1800, "Tax": 500}
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('staff_salaries');
    }
};
