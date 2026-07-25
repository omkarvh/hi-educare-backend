<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
public function up(): void {
    Schema::create('school_gateway', function (Blueprint $table) {
        $table->foreignId('school_id')->constrained()->cascadeOnDelete();
        $table->foreignId('gateway_id')->constrained()->cascadeOnDelete();
        $table->json('credentials')->nullable(); // School-specific credentials
        $table->boolean('is_active')->default(true);
        $table->primary(['school_id', 'gateway_id']);
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('school_gateway');
    }
};
