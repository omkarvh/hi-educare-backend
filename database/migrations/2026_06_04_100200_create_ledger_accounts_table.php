<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ledger_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->foreignId('account_group_id')->constrained('account_groups')->cascadeOnDelete();
            $table->string('name'); // "Cash in Hand", "Tuition Fees"
            $table->string('code')->nullable(); // "1001" — unique per school when set
            $table->enum('nature', ['asset', 'liability', 'income', 'expense', 'equity']);
            $table->boolean('is_system')->default(false);
            $table->boolean('is_bank_account')->default(false);
            // Links a ledger to an existing cash/bank account so balances stay in sync.
            $table->foreignId('school_bank_account_id')->nullable()->constrained('school_bank_accounts')->nullOnDelete();
            $table->decimal('opening_balance', 15, 2)->default(0);
            $table->decimal('current_balance', 15, 2)->default(0); // denormalized natural balance
            $table->timestamps();

            $table->unique(['school_id', 'code'], 'ledger_accounts_school_code_unique');
            $table->index(['school_id', 'nature'], 'ledger_accounts_school_nature_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_accounts');
    }
};
