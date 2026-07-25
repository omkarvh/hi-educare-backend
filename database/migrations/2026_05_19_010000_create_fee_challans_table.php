<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_challans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->foreignId('student_id')->constrained()->onDelete('cascade');
            $table->string('challan_number')->unique();
            $table->enum('challan_type', ['fee_payment', 'wallet_topup', 'miscellaneous'])->default('fee_payment');
            $table->enum('status', ['pending', 'paid', 'cancelled', 'expired'])->default('pending');
            $table->decimal('total_amount', 15, 2);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->string('payment_mode')->nullable();
            $table->date('payment_date')->nullable();
            $table->string('transaction_id')->nullable();
            $table->foreignId('school_bank_account_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('fee_deposit_id')->nullable()->constrained()->onDelete('set null');
            $table->date('due_date');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->foreignId('paid_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            $table->index(['school_id', 'status']);
            $table->index(['school_id', 'student_id']);
            $table->index(['school_id', 'due_date']);
        });

        Schema::create('fee_challan_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('fee_challan_id')->constrained()->onDelete('cascade');
            $table->foreignId('student_fee_item_id')->nullable()->constrained()->onDelete('set null');
            $table->string('description');
            $table->decimal('amount', 15, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_challan_items');
        Schema::dropIfExists('fee_challans');
    }
};
