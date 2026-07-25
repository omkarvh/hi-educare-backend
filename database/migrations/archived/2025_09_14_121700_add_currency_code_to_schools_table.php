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
    Schema::table('schools', function (Blueprint $table) {
        // Add currency_code after currency_symbol. Default to INR as a sensible starting point.
        $table->string('currency_code', 10)->default('INR')->after('currency_symbol');
    });
}

public function down(): void
{
    Schema::table('schools', function (Blueprint $table) {
        $table->dropColumn('currency_code');
    });
}
};
