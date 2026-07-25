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
    Schema::create('subscription_orders', function (Blueprint $table) {
        $table->id();
        $table->foreignId('school_id')->constrained()->cascadeOnDelete();
        $table->foreignId('plan_id')->constrained();
        $table->string('razorpay_order_id')->unique(); // The Razorpay order ID
        $table->string('razorpay_payment_id')->nullable()->unique(); // This will be filled by the webhook
        $table->decimal('amount', 10, 2);
        $table->string('currency', 3);
        $table->string('status')->default('pending'); // <-- Default to 'pending'
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscription_orders');
    }
};
