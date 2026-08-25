<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 3 — promote the two "hot" India student fields to real columns.
 *
 * apaar_id and sr_number are declared storage=column in IndiaCbsePack because
 * they need indexing and duplicate/format validation (the P4 validator flags
 * duplicate APAAR / missing APAAR). Everything else stays in the EAV
 * (compliance_field_values), so this is the ONLY per-country column addition.
 *
 * Nullable + toggle-able: an international school never sees them (GenericPack
 * hides them via the field layer), and uninstalling the India pack keeps the
 * data — consistent with the module's "uninstall never destroys" rule.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            if (!Schema::hasColumn('students', 'apaar_id')) {
                $table->string('apaar_id', 20)->nullable()->after('pen_number');
                $table->index(['school_id', 'apaar_id']);
            }
            if (!Schema::hasColumn('students', 'sr_number')) {
                $table->string('sr_number', 40)->nullable()->after('apaar_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            if (Schema::hasColumn('students', 'apaar_id')) {
                $table->dropIndex(['school_id', 'apaar_id']);
                $table->dropColumn('apaar_id');
            }
            if (Schema::hasColumn('students', 'sr_number')) {
                $table->dropColumn('sr_number');
            }
        });
    }
};
