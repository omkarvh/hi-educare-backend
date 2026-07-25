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
        // Student Fees
        Schema::table('student_fees', function (Blueprint $table) {
            $table->index(['school_id', 'student_id']);
            $table->index('status');
        });

        // Student Fee Items
        Schema::table('student_fee_items', function (Blueprint $table) {
            $table->index(['student_fee_id', 'fee_type_id']);
            $table->index('due_date');
            $table->index('status');
        });

        // Fee Deposits
        Schema::table('fee_deposits', function (Blueprint $table) {
            $table->index(['school_id', 'student_fee_id']);
            $table->index('payment_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('student_fees', function (Blueprint $table) {
            $table->dropIndex(['school_id', 'student_id']);
            $table->dropIndex(['status']);
        });

        Schema::table('student_fee_items', function (Blueprint $table) {
            $table->dropIndex(['student_fee_id', 'fee_type_id']);
            $table->dropIndex(['due_date']);
            $table->dropIndex(['status']);
        });

        Schema::table('fee_deposits', function (Blueprint $table) {
            $table->dropIndex(['school_id', 'student_fee_id']);
            $table->dropIndex(['payment_date']);
        });
    }
};
