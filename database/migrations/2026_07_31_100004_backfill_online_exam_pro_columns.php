<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * P0 backfill — translate every legacy row into the new shape so the grading
 * engine has exactly one code path to read.
 *
 * Three jobs:
 *
 *  1. Legacy MCQ  ->  content / answer_key. The legacy option keys ('A'..'D')
 *     are REUSED VERBATIM as the new choice ids. That is deliberate: the old
 *     online_exam_answers.submitted_answer column stores those same keys, so
 *     every historical answer stays gradable against the new answer_key without
 *     touching a single answer row.
 *
 *  2. A per-school `code` for every question (que_xxxxxxxxxxx).
 *
 *  3. online_exams.academic_session_id, inferred from the exam's start_time
 *     falling inside a session's date window, falling back to the school's
 *     current session.
 *
 * Idempotent throughout — it only ever touches rows whose target column is
 * still NULL, so a re-run is a no-op and a partial failure can be resumed.
 * The legacy `options` / `correct_answer` columns are left untouched and keep
 * being dual-written for one release, which is what makes this reversible.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->backfillQuestionPayloads();
        $this->backfillQuestionCodes();
        $this->backfillExamSessions();
    }

    private function backfillQuestionPayloads(): void
    {
        if (!Schema::hasTable('question_banks') || !Schema::hasColumn('question_banks', 'content')) {
            return;
        }

        DB::table('question_banks')
            ->whereNull('content')
            ->orderBy('id')
            ->chunkById(500, function ($rows) {
                foreach ($rows as $row) {
                    $options = $this->decodeOptions($row->options ?? null);

                    if ($options === []) {
                        // Nothing to translate — a malformed legacy row. Leave
                        // content NULL and let the bank surface it as needing
                        // attention rather than inventing choices for it.
                        continue;
                    }

                    $choices = [];
                    foreach ($options as $key => $html) {
                        $choices[] = [
                            'id'   => (string) $key,   // 'A' … keeps old answers valid
                            'html' => (string) $html,
                        ];
                    }

                    $correct = (string) ($row->correct_answer ?? '');

                    DB::table('question_banks')->where('id', $row->id)->update([
                        'content'    => json_encode(['choices' => $choices]),
                        'answer_key' => json_encode(['choice' => $correct]),
                    ]);
                }
            });
    }

    private function backfillQuestionCodes(): void
    {
        if (!Schema::hasTable('question_banks') || !Schema::hasColumn('question_banks', 'code')) {
            return;
        }

        DB::table('question_banks')
            ->whereNull('code')
            ->orderBy('id')
            ->chunkById(500, function ($rows) {
                foreach ($rows as $row) {
                    DB::table('question_banks')
                        ->where('id', $row->id)
                        ->update(['code' => 'que_' . Str::lower(Str::random(11))]);
                }
            });
    }

    private function backfillExamSessions(): void
    {
        if (!Schema::hasTable('online_exams') || !Schema::hasColumn('online_exams', 'academic_session_id')) {
            return;
        }

        // Primary pass: the session whose date window contains the exam's start.
        DB::statement('
            UPDATE online_exams oe
            INNER JOIN academic_sessions s
                    ON s.school_id = oe.school_id
                   AND s.deleted_at IS NULL
                   AND s.start_date IS NOT NULL
                   AND s.end_date IS NOT NULL
                   AND DATE(oe.start_time) BETWEEN s.start_date AND s.end_date
            SET oe.academic_session_id = s.id
            WHERE oe.academic_session_id IS NULL
        ');

        // Fallback: exams scheduled outside every window (or in schools whose
        // sessions have no dates) inherit the current session.
        DB::statement('
            UPDATE online_exams oe
            INNER JOIN academic_sessions s
                    ON s.school_id = oe.school_id
                   AND s.deleted_at IS NULL
                   AND s.is_current = 1
            SET oe.academic_session_id = s.id
            WHERE oe.academic_session_id IS NULL
        ');
    }

    /**
     * The legacy `options` column is a JSON object keyed A/B/C/D. It is stored
     * in a longtext with a binary collation, and has been written by three
     * different code paths over time, so decode defensively.
     *
     * @return array<string, string>
     */
    private function decodeOptions(mixed $raw): array
    {
        if (is_array($raw)) {
            return $raw;
        }

        if (!is_string($raw) || $raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        // Double-encoded JSON has been seen in bulk-uploaded rows.
        if (is_string($decoded)) {
            $decoded = json_decode($decoded, true);
        }

        if (!is_array($decoded)) {
            return [];
        }

        return array_filter(
            $decoded,
            static fn ($v) => $v !== null && $v !== ''
        );
    }

    public function down(): void
    {
        // Reversing the backfill only means clearing the derived columns; the
        // legacy source columns were never modified. The whole point of
        // dual-writing is that this direction loses nothing.
        if (Schema::hasTable('question_banks') && Schema::hasColumn('question_banks', 'content')) {
            DB::table('question_banks')->update([
                'content'    => null,
                'answer_key' => null,
                'code'       => null,
            ]);
        }

        if (Schema::hasTable('online_exams') && Schema::hasColumn('online_exams', 'academic_session_id')) {
            DB::table('online_exams')->update(['academic_session_id' => null]);
        }
    }
};
