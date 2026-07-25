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
        if (!Schema::hasColumn('incomes', 'school_bank_account_id')) {
            Schema::table('incomes', function (Blueprint $table) {
                $table->unsignedBigInteger('school_bank_account_id')->nullable()->after('amount');
            });
        }

        if (!Schema::hasColumn('expenses', 'school_bank_account_id')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->unsignedBigInteger('school_bank_account_id')->nullable()->after('amount');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('incomes', function (Blueprint $table) {
            $table->dropForeign(['school_bank_account_id']);
            $table->dropColumn('school_bank_account_id');
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->dropForeign(['school_bank_account_id']);
            $table->dropColumn('school_bank_account_id');
        });
    }
};
