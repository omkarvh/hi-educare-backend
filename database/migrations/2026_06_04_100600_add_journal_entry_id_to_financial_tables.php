<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Links money-movement records to the journal entry they posted, so each
 * receipt/payment can be traced to its double-entry voucher and reversed.
 */
return new class extends Migration
{
    private array $tables = ['fee_deposits', 'incomes', 'expenses'];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            if (Schema::hasColumn($table, 'journal_entry_id')) {
                continue;
            }
            Schema::table($table, function (Blueprint $t) {
                $t->foreignId('journal_entry_id')->nullable()->after('id')
                    ->constrained('journal_entries')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            if (!Schema::hasColumn($table, 'journal_entry_id')) {
                continue;
            }
            Schema::table($table, function (Blueprint $t) {
                $t->dropConstrainedForeignId('journal_entry_id');
            });
        }
    }
};
