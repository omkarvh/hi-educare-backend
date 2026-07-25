<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            // Add these new columns after the existing 'address' column
            $table->string('school_code')->nullable()->after('address');
            $table->string('affiliated_by')->nullable()->after('school_code');
            $table->string('principal_name')->nullable()->after('affiliated_by');
            $table->string('currency_symbol')->default('₹')->after('principal_name');
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn(['school_code', 'affiliated_by', 'principal_name', 'currency_symbol']);
        });
    }
};