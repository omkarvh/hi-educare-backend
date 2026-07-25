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
            $table->string('school_receipt_no')->nullable()->after('receipt_no');
            $table->text('special_note')->nullable()->after('school_receipt_no');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('fee_deposits', function (Blueprint $table) {
            $table->dropColumn(['school_receipt_no', 'special_note']);
        });
    }
};
