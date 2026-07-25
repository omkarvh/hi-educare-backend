<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Per-school timezone so attendance punch times can be rendered in the
     * school's own zone regardless of the staff device clock/timezone.
     */
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            if (!Schema::hasColumn('schools', 'timezone')) {
                $table->string('timezone', 64)->default('Asia/Kolkata')->after('country_code');
            }
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            if (Schema::hasColumn('schools', 'timezone')) {
                $table->dropColumn('timezone');
            }
        });
    }
};
