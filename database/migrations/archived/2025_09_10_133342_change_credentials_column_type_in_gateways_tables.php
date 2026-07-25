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
        // Change the 'credentials' column in the 'gateways' table
        Schema::table('gateways', function (Blueprint $table) {
            // Change the column type from JSON to TEXT
            $table->text('credentials')->nullable()->change();
        });

        // Change the 'credentials' column in the 'school_gateway' table
        Schema::table('school_gateway', function (Blueprint $table) {
            // Change the column type from JSON to TEXT
            $table->text('credentials')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Define how to reverse the change (optional but good practice)
        Schema::table('gateways', function (Blueprint $table) {
            $table->json('credentials')->nullable()->change();
        });

        Schema::table('school_gateway', function (Blueprint $table) {
            $table->json('credentials')->nullable()->change();
        });
    }
};