<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->foreignId('financial_year_id')->constrained('financial_years')->cascadeOnDelete();
            // Broad enum so later phases (sales/purchase/contra) need no schema change.
            $table->enum('voucher_type', ['receipt', 'payment', 'journal', 'contra', 'sales', 'purchase']);
            $table->string('voucher_number'); // RCT/26-27/0001
            $table->date('voucher_date');
            $table->string('narration')->nullable();
            // Polymorphic link back to the originating record (fee_deposit, income, expense, ...).
            $table->string('source_type')->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->boolean('is_posted')->default(true);
            $table->boolean('is_reversed')->default(false);
            $table->foreignId('reversed_by')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['school_id', 'voucher_number'], 'journal_entries_school_voucher_unique');
            $table->index(['school_id', 'voucher_date'], 'journal_entries_school_date_idx');
            $table->index(['source_type', 'source_id'], 'journal_entries_source_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_entries');
    }
};
