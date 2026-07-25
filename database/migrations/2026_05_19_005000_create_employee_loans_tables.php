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
        // 1. Create staff_loans table
        Schema::create('staff_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained()->cascadeOnDelete();
            
            $table->decimal('loan_amount', 12, 2);
            $table->decimal('interest_rate', 5, 2)->default(0.00);
            $table->integer('repayment_term_months');
            $table->decimal('monthly_emi', 12, 2);
            $table->decimal('remaining_balance', 12, 2);
            
            $table->string('status', 20)->default('pending'); // 'pending', 'approved', 'active', 'rejected', 'fully_paid'
            $table->text('reason')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            
            $table->timestamp('disbursed_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        // 2. Create staff_loan_repayments table
        Schema::create('staff_loan_repayments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_loan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payroll_item_id')->nullable()->constrained()->nullOnDelete();
            
            $table->decimal('amount_paid', 12, 2);
            $table->date('payment_date');
            $table->string('payment_method', 30)->default('payroll_deduction'); // 'payroll_deduction', 'cash', 'bank_transfer'
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        // 3. Add loan_emi_deduction column to payroll_items
        Schema::table('payroll_items', function (Blueprint $table) {
            $table->decimal('loan_emi_deduction', 12, 2)->default(0.00)->after('attendance_deduction');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payroll_items', function (Blueprint $table) {
            $table->dropColumn('loan_emi_deduction');
        });

        Schema::dropIfExists('staff_loan_repayments');
        Schema::dropIfExists('staff_loans');
    }
};
