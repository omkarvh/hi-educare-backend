<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds an OPTIONAL class-targeting list to subjects.
 *
 * NULL / empty  = the subject is available to every class (the historical
 * behaviour — existing rows are untouched and keep showing in all columns of
 * the Assign Subjects grid). When populated, it's a JSON array of school_class
 * ids and the grid only offers the subject to those classes. It is purely a
 * presentation filter — no other feature reads it, and assignments are never
 * removed because the grid always still shows already-assigned subjects.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subjects', function (Blueprint $table) {
            $table->json('applicable_class_ids')->nullable()->after('elective_group_name');
        });
    }

    public function down(): void
    {
        Schema::table('subjects', function (Blueprint $table) {
            $table->dropColumn('applicable_class_ids');
        });
    }
};
