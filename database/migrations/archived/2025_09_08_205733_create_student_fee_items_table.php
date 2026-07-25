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
        Schema::create('student_fee_items', function (Blueprint $table) {
    $table->id();
    $table->foreignId('school_id')->constrained()->onDelete('cascade');
    $table->foreignId('student_fee_id')->constrained()->onDelete('cascade'); // Link to the summary table
    $table->foreignId('fee_type_id')->constrained()->onDelete('cascade');
    $table->date('due_date');
    $table->decimal('amount', 10, 2);
    $table->decimal('paid_amount', 10, 2)->default(0);
    $table->decimal('discount_amount', 10, 2)->default(0);
    $table->decimal('fine_amount', 10, 2)->default(0);
    $table->decimal('due_amount', 10, 2);
    $table->string('status')->default('unpaid'); // unpaid, partial, paid
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_fee_items');
    }
};
