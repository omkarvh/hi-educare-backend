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
        if (!Schema::hasColumn('fee_deposits', 'school_bank_account_id')) {
            Schema::table('fee_deposits', function (Blueprint $table) {
                $table->foreignId('school_bank_account_id')->nullable()->constrained('school_bank_accounts')->onDelete('set null');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('fee_deposits', function (Blueprint $table) {
            $table->dropForeign(['school_bank_account_id']);
            $table->dropColumn('school_bank_account_id');
        });
    }
};
