<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds a recipient "audience" dimension to a class/section survey target so a
 * survey can be addressed to the STUDENTS in a class or to their PARENTS
 * (guardians). Null/`students` = the students' own login accounts (the existing
 * behaviour); `parents` = the guardian User accounts (matched by guardian_email).
 * Role/User targets ignore this column.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('survey_targets', function (Blueprint $table) {
            $table->string('audience', 20)->nullable()->after('targetable_id');
        });
    }

    public function down(): void
    {
        Schema::table('survey_targets', function (Blueprint $table) {
            $table->dropColumn('audience');
        });
    }
};
