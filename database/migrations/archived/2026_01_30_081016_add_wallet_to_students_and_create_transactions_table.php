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
        // 1. Add wallet_balance to students
        if (!Schema::hasColumn('students', 'wallet_balance')) {
            Schema::table('students', function (Blueprint $table) {
                $table->decimal('wallet_balance', 15, 2)->default(0)->after('status');
            });
        }

        // 2. Create wallet_transactions table
        if (!Schema::hasTable('wallet_transactions')) {
            Schema::create('wallet_transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained()->onDelete('cascade');
                $table->foreignId('student_id')->constrained()->onDelete('cascade');
                $table->string('type'); // 'credit', 'debit'
                $table->decimal('amount', 15, 2);
                $table->string('description')->nullable();
                $table->foreignId('fee_deposit_id')->nullable()->constrained()->onDelete('set null'); // Reference to fee payment (if applicable)
                $table->timestamps();
                
                $table->index(['school_id', 'student_id']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wallet_transactions');

        if (Schema::hasColumn('students', 'wallet_balance')) {
            Schema::table('students', function (Blueprint $table) {
                $table->dropColumn('wallet_balance');
            });
        }
    }
};
