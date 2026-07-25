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
        Schema::table('fee_deposits', function (Blueprint $table) {
            if (!Schema::hasColumn('fee_deposits', 'school_bank_account_id')) {
                $table->unsignedBigInteger('school_bank_account_id')->nullable()->after('payment_mode');
                $table->foreign('school_bank_account_id')->references('id')->on('school_bank_accounts')->onDelete('set null');
            }
        });

        Schema::table('student_fee_items', function (Blueprint $table) {
            if (!Schema::hasColumn('student_fee_items', 'demand_date')) {
                $table->date('demand_date')->nullable()->after('due_date');
            }
        });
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

        Schema::table('student_fee_items', function (Blueprint $table) {
            $table->dropColumn('demand_date');
        });
    }
};
