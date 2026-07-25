<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\ExamResultPublication;
use App\Models\School;
use App\Models\Student;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Backend for the SCHOOL-SCOPED public result portal (Phase 5).
 *
 * SECURITY: these queries run unauthenticated, so the BelongsToSchool global
 * scope does NOT filter. Every query therefore uses withoutGlobalScopes() with
 * an EXPLICIT school_id — cross-tenant leakage is structurally impossible.
 *
 * Lookups are two-factor (admission no + DOB) and return a UNIFORM failure for
 * "not found", "wrong DOB", "withheld", "on hold" and "fee locked" alike, so the
 * portal can never be used to enumerate students or probe their status.
 */
class PublicResultService
{
    public function __construct(
        private ExamGateService $gate,
        private ResultAnalyticsService $analytics,
    ) {
    }

    /**
     * Resolve the school from a slug (preview/embed) or the custom domain.
     */
    public function resolveSchool(?string $slug): School
    {
        if ($slug) {
            $school = School::where('slug', $slug)->where('domain_status', 'active')->first();
        } else {
            $school = config('app.current_school');
        }

        if (!$school) {
            abort(404, 'This results page is not available.');
        }

        return $school;
    }

    /**
     * Exams a school has opted into the public portal.
     */
    public function publicExams(School $school): Collection
    {
        $examIds = ExamResultPublication::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('is_public', true)
            ->where('is_published', true)
            ->pluck('exam_id')->unique();

        return Exam::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->whereIn('id', $examIds)
            ->latest('start_date')
            ->get(['id', 'name', 'start_date']);
    }

    /**
     * Two-factor result lookup. Returns ['ok' => bool, 'result' => ?array,
     * 'reason' => ?string] — `reason` is for server-side logging only and must
     * NOT be shown to the user (no-enumeration).
     */
    public function lookup(School $school, int $examId, string $admissionNo, string $dob): array
    {
        $pub = ExamResultPublication::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('exam_id', $examId)
            ->where('is_public', true)
            ->where('is_published', true)
            ->first();

        if (!$pub) {
            return $this->fail('exam_not_public');
        }

        $exam = Exam::withoutGlobalScopes()
            ->where('school_id', $school->id)->where('id', $examId)->first();
        if (!$exam) {
            return $this->fail('exam_missing');
        }

        $student = Student::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('admission_no', trim($admissionNo))
            ->first();
        if (!$student) {
            return $this->fail('student_not_found');
        }

        // Second factor: date of birth.
        if (!$student->date_of_birth || !$student->date_of_birth->isSameDay(Carbon::parse($dob))) {
            return $this->fail('dob_mismatch');
        }

        // Restriction overlay (withhold / schedule / fee lock / hold).
        $gate = $this->gate->result($student, $exam);
        if ($gate->denied()) {
            return $this->fail('gate:' . $gate->code);
        }

        $snapshot = ExamResult::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('exam_id', $examId)
            ->where('student_id', $student->id)
            ->where('is_current', true)
            ->where('published', true)
            ->first();

        if (!$snapshot) {
            return $this->fail('no_snapshot');
        }

        $rank = $pub->display_rank === 'weighted' ? $snapshot->rank_weighted : $snapshot->rank_total;

        return [
            'ok'     => true,
            'reason' => null,
            'result' => [
                'school'         => $school,
                'exam'           => $exam,
                'student'        => $student,
                'total_obtained' => (float) $snapshot->total_obtained,
                'total_max'      => (float) $snapshot->total_max,
                'percentage'     => (float) $snapshot->percentage,
                'overall_grade'  => $snapshot->overall_grade,
                'division'       => $snapshot->division,
                'result_status'  => $snapshot->result_status,
                'rank'           => $rank,
                'rank_label'     => $pub->display_rank === 'weighted' ? 'Rank (by %)' : 'Rank',
                'subjects'       => $snapshot->subjects_json ?? [],
                'version'        => $snapshot->version,
            ],
        ];
    }

    /**
     * Public aggregate summary for an exam. Toppers (named merit list) only when
     * the school enabled show_public_toppers; aggregate stats always.
     */
    public function summary(School $school, int $examId): ?array
    {
        $pub = ExamResultPublication::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('exam_id', $examId)
            ->where('is_public', true)
            ->where('is_published', true)
            ->first();
        if (!$pub) {
            return null;
        }

        $exam = Exam::withoutGlobalScopes()
            ->where('school_id', $school->id)->where('id', $examId)->first();
        if (!$exam) {
            return null;
        }

        $data = $this->analytics->classAnalytics($exam, null, null, $pub->display_rank === 'weighted' ? 'weighted' : 'total');

        return [
            'exam'         => $exam,
            'summary'      => $data['summary'],
            'division'     => $data['division_spread'],
            'subjects'     => $data['subject_averages'],
            'toppers'      => $pub->show_public_toppers ? $data['merit'] : [],
            'show_toppers' => (bool) $pub->show_public_toppers,
        ];
    }

    private function fail(string $reason): array
    {
        return ['ok' => false, 'reason' => $reason, 'result' => null];
    }
}
