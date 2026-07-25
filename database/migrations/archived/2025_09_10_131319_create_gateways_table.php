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
    Schema::create('gateways', function (Blueprint $table) {
        $table->id();
        $table->string('name'); // e.g., "Razorpay", "Stripe", "Paystack"
        $table->string('type'); // 'payment' or 'sms'
        $table->json('credentials'); // Store API keys, secrets, etc. as encrypted JSON
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gateways');
    }
};
