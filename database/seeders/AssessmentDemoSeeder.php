<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\Assessment;
use App\Models\AssessmentOccurrence;
use App\Models\AssessmentResult;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Models\Student;
use App\Models\StudentSession;
use App\Models\Subject;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Realistic demo data for the Assessment module — varied tests, multiple dated
 * sittings (so analytics trends look real), per-student ability with a gentle
 * upward trend, a few absences, and a mix of published / grading status to
 * exercise the parent visibility gate.
 *
 * Run:  php artisan db:seed --class=AssessmentDemoSeeder
 *
 * Safe & idempotent: removes any previous "DEMO — Assessment" rows first.
 * NOTE: seeders run without an authenticated user, so SchoolScope is inactive —
 * every read is filtered by school_id and every write sets it explicitly.
 */
class AssessmentDemoSeeder extends Seeder
{
    private const TITLE_PREFIX = 'DEMO — Assessment';

    public function run(): void
    {
        $school = School::first();
        if (!$school) {
            $this->command->warn('No schools found — nothing to seed.');
            return;
        }

        $schoolStudentIds = Student::where('school_id', $school->id)->pluck('id');
        if ($schoolStudentIds->isEmpty()) {
            $this->command->warn("School #{$school->id} has no students — nothing to seed.");
            return;
        }

        $sessionId = AcademicSession::where('school_id', $school->id)->where('is_current', true)->value('id')
            ?? AcademicSession::where('school_id', $school->id)->orderByDesc('id')->value('id');

        // Most-populated class/section groups (capped) so several classes have data.
        $groups = StudentSession::query()
            ->whereIn('student_id', $schoolStudentIds)
            ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
            ->whereNotNull('school_class_id')
            ->selectRaw('school_class_id, section_id, COUNT(*) as c')
            ->groupBy('school_class_id', 'section_id')
            ->orderByDesc('c')
            ->take(6)
            ->get();

        if ($groups->isEmpty()) {
            $this->command->warn('No student enrolment found — nothing to seed.');
            return;
        }

        $teacher = Staff::where('school_id', $school->id)->first();

        DB::transaction(function () use ($school, $sessionId, $groups, $teacher, $schoolStudentIds) {
            $this->cleanup($school->id);

            $made = ['assessments' => 0, 'sittings' => 0, 'results' => 0];
            $first = true;
            foreach ($groups as $group) {
                $this->seedGroup($school, $sessionId, $group, $teacher, $schoolStudentIds, $first, $made);
                $first = false;
            }

            $this->command->info(sprintf(
                'Seeded Assessment demo: %d assessments, %d sittings, %d results across %d class(es).',
                $made['assessments'], $made['sittings'], $made['results'], $groups->count()
            ));
        });
    }

    private function cleanup(int $schoolId): void
    {
        $demo = Assessment::withTrashed()
            ->where('school_id', $schoolId)
            ->where('title', 'like', self::TITLE_PREFIX . '%')
            ->get();

        foreach ($demo as $assessment) {
            $occIds = AssessmentOccurrence::withTrashed()->where('assessment_id', $assessment->id)->pluck('id');
            AssessmentResult::whereIn('assessment_occurrence_id', $occIds)->delete();
            AssessmentOccurrence::withTrashed()->whereIn('id', $occIds)->forceDelete();
            $assessment->forceDelete();
        }
    }

    private function seedGroup(School $school, ?int $sessionId, $group, ?Staff $teacher, $schoolStudentIds, bool $isFirst, array &$made): void
    {
        $class = SchoolClass::find($group->school_class_id);

        $subjects = Subject::where('school_id', $school->id)
            ->whereHas('schoolClasses', fn ($q) => $q->where('school_class_id', $group->school_class_id))
            ->take(2)->get();
        if ($subjects->isEmpty()) {
            $subjects = Subject::where('school_id', $school->id)->take(2)->get();
        }
        if ($subjects->isEmpty()) {
            return;
        }

        $studentIds = StudentSession::query()
            ->whereIn('student_id', $schoolStudentIds)
            ->where('school_class_id', $group->school_class_id)
            ->when($group->section_id, fn ($q) => $q->where('section_id', $group->section_id))
            ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
            ->pluck('student_id')->unique()->take(15)->values();

        $students = Student::whereIn('id', $studentIds)->get();
        if ($students->isEmpty()) {
            return;
        }

        foreach ($subjects as $i => $subject) {
            $label = ($subject->name ?? 'Subject') . ' · ' . ($class->name ?? 'Class')
                . ($group->section_id ? '' : ' (whole class)');

            // 1) A weekly quiz with 4 published sittings → a real trend line.
            $quiz = $this->makeAssessment($school, $sessionId, $group, $subject, $teacher, [
                'title'     => self::TITLE_PREFIX . " — Weekly Quiz — {$label}",
                'type'      => 'quiz',
                'frequency' => 'weekly',
                'total'     => 20,
                'passing'   => 8,
            ]);
            $made['assessments']++;
            foreach ([4, 3, 2, 1] as $idx => $weeksAgo) {
                $occ = $this->addSitting($quiz, now()->subWeeks($weeksAgo), 'published', $school);
                // record next_date on the most recent published sitting
                if ($weeksAgo === 1) {
                    $occ->forceFill(['next_date' => now()->toDateString()])->save();
                }
                $made['sittings']++;
                $made['results'] += $this->fillResults($occ, $quiz, $students, $idx, $teacher, true);
            }

            // 2) A one-off unit test (published).
            $test = $this->makeAssessment($school, $sessionId, $group, $subject, $teacher, [
                'title'     => self::TITLE_PREFIX . " — Unit Test — {$label}",
                'type'      => $i % 2 === 0 ? 'test' : 'assignment',
                'frequency' => 'once',
                'total'     => 50,
                'passing'   => 20,
            ]);
            $made['assessments']++;
            $occ = $this->addSitting($test, now()->subDays(10), 'published', $school);
            $made['sittings']++;
            $made['results'] += $this->fillResults($occ, $test, $students, 2, $teacher, true);
        }

        // 3) For the first class only: an oral still in GRADING (unpublished) —
        //    proves the parent visibility gate hides it.
        if ($isFirst) {
            $subject = $subjects->first();
            $oral = $this->makeAssessment($school, $sessionId, $group, $subject, $teacher, [
                'title'     => self::TITLE_PREFIX . ' — Oral (grading) — ' . ($subject->name ?? 'Subject'),
                'type'      => 'oral',
                'frequency' => 'once',
                'total'     => 10,
                'passing'   => 4,
            ]);
            $made['assessments']++;
            $occ = $this->addSitting($oral, now()->subDays(2), 'grading', $school);
            $made['sittings']++;
            $made['results'] += $this->fillResults($occ, $oral, $students, 1, $teacher, true);
        }
    }

    private function makeAssessment(School $school, ?int $sessionId, $group, Subject $subject, ?Staff $teacher, array $cfg): Assessment
    {
        return Assessment::create([
            'school_id'           => $school->id,
            'academic_session_id' => $sessionId,
            'title'               => $cfg['title'],
            'type'                => $cfg['type'],
            'subject_id'          => $subject->id,
            'school_class_id'     => $group->school_class_id,
            'section_id'          => $group->section_id,
            'total_marks'         => $cfg['total'],
            'passing_marks'       => $cfg['passing'],
            'frequency'           => $cfg['frequency'],
            'conducted_via'       => 'paper',
            'instructions'        => 'Demo assessment generated by AssessmentDemoSeeder.',
            'created_by'          => $teacher?->id,
        ]);
    }

    private function addSitting(Assessment $assessment, Carbon $date, string $status, School $school): AssessmentOccurrence
    {
        return AssessmentOccurrence::create([
            'school_id'      => $school->id,
            'assessment_id'  => $assessment->id,
            'scheduled_date' => $date->toDateString(),
            'status'         => $status,
            'published_at'   => $status === 'published' ? $date->copy()->addDay() : null,
        ]);
    }

    /** Create results for the roster; returns how many were written. */
    private function fillResults(AssessmentOccurrence $occ, Assessment $assessment, $students, int $occIndex, ?Staff $teacher, bool $allowAbsent): int
    {
        $count = 0;
        foreach ($students->values() as $idx => $student) {
            $absent = $allowAbsent && (($idx + $occIndex) % 15 === 0);

            $result = new AssessmentResult([
                'assessment_occurrence_id' => $occ->id,
                'student_id'               => $student->id,
            ]);
            $result->fill([
                'school_id'         => $assessment->school_id,
                'max_marks'         => $assessment->total_marks,
                'attendance_status' => $absent ? 'absent' : 'present',
                'marks_obtained'    => $absent ? null : $this->marksFor($student->id, $occIndex, (float) $assessment->total_marks),
                'graded_by'         => $teacher?->id,
            ]);
            $result->syncPercentage();
            $result->save();
            $count++;
        }

        return $count;
    }

    /** Deterministic, realistic marks: a per-student base ability + gentle improvement + noise. */
    private function marksFor(int $studentId, int $occIndex, float $total): float
    {
        $base = 50 + ($studentId * 7) % 41;                       // 50..90
        $trend = $occIndex * 3;                                    // ~+3% per later sitting
        $noise = (($studentId * 13 + $occIndex * 5) % 21) - 10;    // -10..+10
        $pct = max(8, min(100, $base + $trend + $noise));

        return round($total * $pct / 100, 1);
    }
}
