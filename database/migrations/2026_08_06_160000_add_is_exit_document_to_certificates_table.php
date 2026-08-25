<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * TC & Exit Management — Slice 2.
 *
 * The document archive could not tell a Transfer Certificate from a bonafide:
 * `generated_documents.document_type` was set from `certificates.type`, which is
 * `student`|`staff` — WHO the template is for, not WHAT it is. Every archived
 * certificate therefore stored the literal string "student".
 *
 * This flag is the missing "what". It is deliberately NOT a new value in
 * `certificates.category`: that column already drives the ID-card / certificate /
 * engagement list splits, and a new enum value would make templates surface in
 * lists they do not belong in.
 *
 * Defaults to false, so nothing changes for any existing template until a school
 * ticks the box in the editor.
 *
 * @see docs/student-exit-tc-plan.md §3
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->boolean('is_exit_document')->default(false)->after('category')->index();
        });

        // Convenience only: the seeded TC designs ship with unambiguous names, so
        // tick them rather than making every school hunt down five templates. The
        // flag affects a reporting queue, never how anything prints, so a wrong
        // guess costs a checkbox — and the editor can clear it.
        DB::table('certificates')
            ->where(function ($q) {
                $q->where('name', 'like', '%transfer certificate%')
                  ->orWhere('name', 'like', '%leaving certificate%')
                  ->orWhere('name', 'like', '%migration certificate%');
            })
            ->update(['is_exit_document' => true]);
    }

    public function down(): void
    {
        Schema::table('certificates', function (Blueprint $table) {
            $table->dropIndex(['is_exit_document']);
            $table->dropColumn('is_exit_document');
        });
    }
};
