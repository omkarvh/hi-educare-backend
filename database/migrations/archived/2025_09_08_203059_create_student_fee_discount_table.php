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
        Schema::create('student_fee_discount', function (Blueprint $table) {
        $table->id();
        $table->foreignId('student_fee_id')->constrained()->onDelete('cascade');
        $table->foreignId('fee_discount_id')->constrained()->onDelete('cascade');
        $table->decimal('amount', 10, 2)->comment('The actual amount discounted at the time of application');
        $table->timestamps();
    });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_fee_discount');
    }
};
