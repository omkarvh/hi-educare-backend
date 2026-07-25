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
        Schema::table('students', function (Blueprint $table) {
            $table->string('biometric_id')->nullable()->index()->after('user_id');
        });

        Schema::table('staff', function (Blueprint $table) {
            $table->string('biometric_id')->nullable()->index()->after('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('biometric_id');
        });

        Schema::table('staff', function (Blueprint $table) {
            $table->dropColumn('biometric_id');
        });
    }
};
