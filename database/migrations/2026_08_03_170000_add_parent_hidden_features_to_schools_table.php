<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-audience module visibility for the parent app.
 *
 * `disabled_modules` is school-wide: it is read by CheckModuleAccess, RoleMenuPayload,
 * ChatService and BuildMenuListener alike, so switching a module off there removes it
 * from staff as well. Schools legitimately want "Lesson Planner is for our teachers,
 * parents shouldn't see it" — this column expresses exactly that and nothing more.
 *
 * SUBTRACTIVE ONLY. It can hide a module the school owns; it can never reveal one the
 * plan excludes. See School::isParentFeatureVisible().
 */
return new class extends Migration
{
    public function up(): void
    {
        // Guarded: this project has had migrations re-run against databases at
        // differing states, and archived/ migrations are never loaded.
        if (Schema::hasColumn('schools', 'parent_hidden_features')) {
            return;
        }

        Schema::table('schools', function (Blueprint $table) {
            $table->json('parent_hidden_features')
                ->nullable()
                ->after('disabled_modules');
        });
    }

    public function down(): void
    {
        if (!Schema::hasColumn('schools', 'parent_hidden_features')) {
            return;
        }

        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn('parent_hidden_features');
        });
    }
};
