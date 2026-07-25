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
        Schema::table('fee_group_fee_type', function (Blueprint $table) {
        $table->date('due_date')->nullable()->after('amount'); 
        $table->string('fine_type')->default('none')->after('due_date'); // 'none', 'fixed', 'percentage'
        $table->decimal('fine_amount', 10, 2)->default(0)->after('fine_type');
    });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('fee_group_fee_type', function (Blueprint $table) {
            //
        });
    }
};
