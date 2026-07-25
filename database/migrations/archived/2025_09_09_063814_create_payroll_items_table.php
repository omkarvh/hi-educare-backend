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
        Schema::create('payroll_items', function (Blueprint $table) {
    $table->id();
    $table->foreignId('payroll_id')->constrained()->onDelete('cascade');
    $table->foreignId('staff_id')->constrained()->onDelete('cascade');
    $table->decimal('basic_salary', 10, 2);
    $table->json('earnings'); // snapshot of earnings for that month
    $table->json('deductions'); // snapshot of deductions for that month
    $table->decimal('total_earnings', 10, 2);
    $table->decimal('total_deductions', 10, 2);
    $table->decimal('net_salary', 10, 2);
    $table->string('status')->default('unpaid'); // unpaid, paid
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payroll_items');
    }
};
