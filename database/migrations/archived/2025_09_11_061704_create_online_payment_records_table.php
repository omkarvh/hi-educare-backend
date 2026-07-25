<?php

    use Illuminate\Database\Migrations\Migration;
    use Illuminate\Database\Schema\Blueprint;
    use Illuminate\Support\Facades\Schema;

    return new class extends Migration
    {
        public function up(): void
        {
            Schema::create('online_payment_records', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained()->onDelete('cascade');
                $table->foreignId('student_fee_id')->constrained()->onDelete('cascade');
                $table->string('order_id')->unique(); // The Razorpay Order ID
                $table->string('transaction_id')->nullable(); // The Razorpay Payment ID
                $table->decimal('amount', 10, 2);
                $table->decimal('gateway_charge', 10, 2)->default(0);
                $table->decimal('total_amount', 10, 2);
                $table->string('currency', 5);
                $table->enum('status', ['pending', 'successful', 'failed'])->default('pending');
                $table->timestamps();
            });
        }

        public function down(): void
        {
            Schema::dropIfExists('online_payment_records');
        }
    };
    
