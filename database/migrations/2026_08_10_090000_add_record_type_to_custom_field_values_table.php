<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * custom_field_values.record_id held "the student id or the staff id" with no
 * way to tell the two apart, so students and staff shared one id space: staff
 * #5 rendered student #5's answers on its profile (and would keep doing so for
 * every overlapping id). This adds the missing discriminator.
 *
 * The owner was always recoverable from the field definition — a value can only
 * exist for a field that belongs to students or to staff — so the backfill is
 * exact, not a guess.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('custom_field_values', function (Blueprint $table) {
            $table->string('record_type', 20)->nullable()->after('custom_field_id')
                ->comment('student|staff — which table record_id points at');
        });

        DB::statement(
            'UPDATE custom_field_values SET record_type = ('
            . 'SELECT belongs_to FROM custom_fields WHERE custom_fields.id = custom_field_values.custom_field_id'
            . ')'
        );

        Schema::table('custom_field_values', function (Blueprint $table) {
            $table->index(['record_type', 'record_id'], 'cfv_record_type_record_id_index');
        });
    }

    public function down(): void
    {
        Schema::table('custom_field_values', function (Blueprint $table) {
            $table->dropIndex('cfv_record_type_record_id_index');
            $table->dropColumn('record_type');
        });
    }
};
