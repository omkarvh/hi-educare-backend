<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fee_deposits', function (Blueprint $table) {
            $table->foreignId('collected_by_user_id')
                ->nullable()
                ->after('school_bank_account_id')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('fee_deposits', function (Blueprint $table) {
            $table->dropForeign(['collected_by_user_id']);
            $table->dropColumn('collected_by_user_id');
        });
    }
};
