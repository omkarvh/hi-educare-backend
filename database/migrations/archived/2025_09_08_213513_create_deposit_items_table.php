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
        Schema::create('deposit_items', function (Blueprint $table) {
    $table->id();
    $table->foreignId('fee_deposit_id')->constrained()->onDelete('cascade');
    $table->foreignId('student_fee_item_id')->constrained()->onDelete('cascade');
    $table->decimal('amount', 10, 2);
    // We can add discount/fine breakdown here later if needed
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deposit_items');
    }
};
