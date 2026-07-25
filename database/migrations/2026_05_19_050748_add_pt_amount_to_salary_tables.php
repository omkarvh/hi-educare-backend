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
        Schema::table('salary_templates', function (Blueprint $table) {
            $table->decimal('pt_amount', 12, 2)->default(0.00)->after('pt_state');
        });

        Schema::table('staff_salaries', function (Blueprint $table) {
            $table->decimal('pt_amount', 12, 2)->default(0.00)->after('pt_state');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('salary_templates', function (Blueprint $table) {
            $table->dropColumn('pt_amount');
        });

        Schema::table('staff_salaries', function (Blueprint $table) {
            $table->dropColumn('pt_amount');
        });
    }
};
