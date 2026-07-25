<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add is_default and is_active columns to school_bank_accounts.
     * The table was already created in 2026_01_30_063000.
     */
    public function up(): void
    {
        Schema::table('school_bank_accounts', function (Blueprint $table) {
            if (!Schema::hasColumn('school_bank_accounts', 'is_default')) {
                $table->boolean('is_default')->default(false)->after('current_balance');
            }
            if (!Schema::hasColumn('school_bank_accounts', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('is_default');
            }
        });
    }

    public function down(): void
    {
        Schema::table('school_bank_accounts', function (Blueprint $table) {
            $table->dropColumn(['is_default', 'is_active']);
        });
    }
};
