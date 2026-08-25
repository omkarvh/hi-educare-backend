<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * `schools.school_code` becomes unique.
 *
 * This is where the platform's multi-tenant number guarantee belongs. Admission
 * numbers, challans and inventory invoices are all built as
 * {PREFIX}/{school_code}/… — if two schools share a code, their numbers collide,
 * and because `students.admission_no` is globally unique AND the student login is
 * derived from it, the collision surfaces as a raw database error mid-admission.
 *
 * Deliberately NOT touched: schools that already have no code keep none. MySQL
 * allows any number of NULLs under a unique index, and inventing codes for live
 * schools would change a value they may already print on documents.
 *
 * @see backend-web/docs/admission-form-live-validation-plan.md §3 item 12
 */
return new class extends Migration
{
    public function up(): void
    {
        // Blank strings would collide with each other under the index; NULL is
        // the honest representation of "not set" and unique-index-friendly.
        DB::table('schools')->where('school_code', '')->update(['school_code' => null]);

        // De-duplicate whatever is already in there, oldest school keeps the code.
        $duplicates = DB::table('schools')
            ->select('school_code')
            ->whereNotNull('school_code')
            ->groupBy('school_code')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('school_code');

        foreach ($duplicates as $code) {
            $ids = DB::table('schools')
                ->where('school_code', $code)
                ->orderBy('id')
                ->pluck('id')
                ->slice(1);

            $suffix = 1;
            foreach ($ids as $id) {
                do {
                    $candidate = $code . '-' . (++$suffix);
                } while (DB::table('schools')->where('school_code', $candidate)->exists());

                DB::table('schools')->where('id', $id)->update(['school_code' => $candidate]);
            }
        }

        Schema::table('schools', function (Blueprint $table) {
            $table->unique('school_code', 'schools_school_code_unique');
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropUnique('schools_school_code_unique');
        });
    }
};
