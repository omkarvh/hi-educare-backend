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
        // This column will let each school choose its own mode for fee collection.
        $table->string('payment_mode')->default('sandbox')->after('status');
    });
}

public function down(): void
{
    Schema::table('schools', function (Blueprint $table) {
        $table->dropColumn('payment_mode');
    });
}
};
