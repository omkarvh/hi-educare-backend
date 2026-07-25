<?php

declare(strict_types=1);

namespace App\Services\Osm;

use App\Models\ExamMark;
use App\Models\ExamMarkDistribution;
use App\Models\OsmSession;
use Illuminate\Support\Facades\DB;

/**
 * Syncs finalized OSM scores into the existing offline-exam pipeline.
 *
 * `exam_marks` does not key on exam+subject directly — it hangs off an
 * `ExamMarkDistribution(exam_id, school_class_id, subject_id, exam_type_id)`.
 * So this service resolves (or creates) the matching distribution, then upserts
 * one `exam_marks` row per finalized sheet. Idempotent — re-running just updates.
 */
class ExamMarksSync
{
    /**
     * @return array{ok:bool, reason?:string, synced?:int, skipped?:int}
     */
    public function sync(OsmSession $session): array
    {
        if (!$session->sync_to_report_card) {
            return ['ok' => false, 'reason' => 'disabled'];
        }
        if (!$session->exam_id || !$session->exam_type_id || !$session->subject_id || !$session->school_class_id) {
            return ['ok' => false, 'reason' => 'missing_mapping'];
        }

        // Finalized sheets carry the authoritative score. (If the session uses no
        // moderation, "evaluated" is already final.)
        $finalStatuses = $session->moderation_level >= 1 ? ['finalized'] : ['evaluated', 'finalized'];
        $sheets = $session->answerSheets()
            ->whereIn('status', $finalStatuses)
            ->whereNotNull('total_score')
            ->get(['id', 'student_id', 'total_score']);

        if ($sheets->isEmpty()) {
            return ['ok' => false, 'reason' => 'no_finalized_sheets'];
        }

        $maxMarks = (float) ($session->total_marks ?: $session->questions()->sum('max_marks'));

        $synced = 0;
        DB::transaction(function () use ($session, $sheets, $maxMarks, &$synced) {
            $distribution = ExamMarkDistribution::firstOrCreate(
                [
                    'exam_id'         => $session->exam_id,
                    'school_class_id' => $session->school_class_id,
                    'subject_id'      => $session->subject_id,
                    'exam_type_id'    => $session->exam_type_id,
                ],
                [
                    'school_id'     => $session->school_id,
                    'max_marks'     => $maxMarks ?: 100,
                    'passing_marks' => 0,
                ]
            );

            foreach ($sheets as $sheet) {
                ExamMark::updateOrCreate(
                    [
                        'exam_mark_distribution_id' => $distribution->id,
                        'student_id'                => $sheet->student_id,
                    ],
                    [
                        'school_id'         => $session->school_id,
                        'marks_obtained'    => $sheet->total_score,
                        'attendance_status' => 'present',
                        'notes'             => 'Synced from Digital Evaluation (OSM)',
                    ]
                );
                $synced++;
            }
        });

        return ['ok' => true, 'synced' => $synced, 'skipped' => 0];
    }
}
