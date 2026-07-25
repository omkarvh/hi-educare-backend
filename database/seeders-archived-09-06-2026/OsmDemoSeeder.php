<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\OsmAnnotation;
use App\Models\OsmAnswerSheet;
use App\Models\OsmAnswerSheetPage;
use App\Models\OsmEvaluatorAssignment;
use App\Models\OsmMark;
use App\Models\OsmQuestion;
use App\Models\OsmSession;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Models\Student;
use App\Models\StudentSession;
use App\Models\Subject;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Demo data for the Digital Evaluation (OSM) module so the parent "Evaluated
 * Papers" portal and the admin reports/analytics have something to show.
 *
 * Run:  php artisan db:seed --class=OsmDemoSeeder
 *
 * Safe & idempotent: it removes any previous demo session (title prefixed
 * "DEMO — OSM") for the school before recreating. NOTE: seeders run without an
 * authenticated user, so SchoolScope is inactive — every read is filtered by
 * school_id and every write sets it explicitly.
 */
class OsmDemoSeeder extends Seeder
{
    private const TITLE_PREFIX = 'DEMO — OSM';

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

        // Cover every populated class/section (capped) so most parents see data.
        $groups = StudentSession::query()
            ->whereIn('student_id', $schoolStudentIds)
            ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
            ->whereNotNull('school_class_id')
            ->selectRaw('school_class_id, section_id, COUNT(*) as c')
            ->groupBy('school_class_id', 'section_id')
            ->orderByDesc('c')
            ->take(8)
            ->get();

        if ($groups->isEmpty()) {
            $this->command->warn('No student enrolment found — nothing to seed.');
            return;
        }

        $evaluator = Staff::where('school_id', $school->id)->first();

        DB::transaction(function () use ($school, $sessionId, $groups, $evaluator, $schoolStudentIds) {
            // Clean any previous demo sessions (cascades to questions/sheets/marks/pages/annotations).
            OsmSession::where('school_id', $school->id)
                ->where('title', 'like', self::TITLE_PREFIX . '%')
                ->get()->each->delete();

            $totalPapers = 0;
            foreach ($groups as $group) {
                $totalPapers += $this->seedGroup($school, $sessionId, $group, $evaluator, $schoolStudentIds);
            }

            $this->command->info("Seeded OSM demo: {$groups->count()} session(s), {$totalPapers} finalized papers, published to parents.");
        });
    }

    /** Create one published demo session for a class/section group. Returns papers created. */
    private function seedGroup(School $school, ?int $sessionId, $group, ?Staff $evaluator, $schoolStudentIds): int
    {
        $class = SchoolClass::find($group->school_class_id);
        $subject = Subject::where('school_id', $school->id)
            ->whereHas('schoolClasses', fn ($q) => $q->where('school_class_id', $group->school_class_id))
            ->first()
            ?? Subject::where('school_id', $school->id)->first();

        $studentIds = StudentSession::query()
            ->whereIn('student_id', $schoolStudentIds)
            ->where('school_class_id', $group->school_class_id)
            ->when($group->section_id, fn ($q) => $q->where('section_id', $group->section_id))
            ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
            ->pluck('student_id')->unique()->take(12)->values();

        $students = Student::whereIn('id', $studentIds)->get();
        if ($students->isEmpty()) {
            return 0;
        }

        {
            $session = OsmSession::create([
                'school_id'           => $school->id,
                'academic_session_id' => $sessionId,
                'school_class_id'     => $group->school_class_id,
                'section_id'          => $group->section_id,
                'subject_id'          => $subject?->id,
                'title'               => self::TITLE_PREFIX . ' — ' . ($subject->name ?? 'Subject') . ' (' . ($class->name ?? 'Class') . ')',
                'total_marks'         => 50,
                'status'              => 'completed',
                'moderation_level'    => 1,
                'allow_annotations'   => true,
                'anonymous_mode'      => false,
                'sync_to_report_card' => false,
                'publish_to_parent'   => true,
            ]);

            // Question paper: 5 questions × 10 marks.
            $questions = collect();
            $labels = ['Define and explain', 'Solve the problem', 'Short answer', 'Diagram & label', 'Application question'];
            for ($i = 1; $i <= 5; $i++) {
                $questions->push(OsmQuestion::create([
                    'school_id'       => $school->id,
                    'osm_session_id'  => $session->id,
                    'question_number' => (string) $i,
                    'question_label'  => $labels[$i - 1],
                    'max_marks'       => 10,
                    'is_compulsory'   => true,
                    'sort_order'      => $i,
                ]));
            }

            $count = 0;
            foreach ($students as $idx => $student) {
                $sheet = OsmAnswerSheet::create([
                    'school_id'             => $school->id,
                    'osm_session_id'        => $session->id,
                    'academic_session_id'   => $sessionId,
                    'student_id'            => $student->id,
                    'code'                  => 'D' . strtoupper(Str::random(6)),
                    'page_count'            => 1,
                    'file_path'             => null, // demo has no scan; breakdown + summary PDF still work
                    'file_mime'             => null,
                    'status'                => 'finalized',
                    'assigned_evaluator_id' => $evaluator?->id,
                    'assigned_at'           => now()->subDays(3),
                    'evaluated_at'          => now()->subDays(2),
                    'evaluation_time_seconds' => 240 + ($idx % 5) * 60,
                ]);

                $page = OsmAnswerSheetPage::create([
                    'school_id'           => $school->id,
                    'osm_answer_sheet_id' => $sheet->id,
                    'page_number'         => 1,
                    'source_type'         => 'pdf_page',
                ]);

                $total = 0;
                foreach ($questions as $qi => $q) {
                    // Varied but deterministic spread 3..10.
                    $v = 4 + (($idx * 7 + $qi * 3) % 7);
                    if (($idx + $qi) % 6 === 0) {
                        $v = 3;
                    }
                    $v = max(0, min(10, $v));
                    $total += $v;
                    OsmMark::create([
                        'school_id'           => $school->id,
                        'osm_answer_sheet_id' => $sheet->id,
                        'osm_question_id'     => $q->id,
                        'marks_awarded'       => $v,
                        'evaluator_id'        => $evaluator?->id,
                        'comment'             => $qi === 0 ? 'Well explained.' : ($v <= 4 ? 'Needs more detail.' : null),
                    ]);
                }

                $sheet->update(['total_score' => $total]);

                // A couple of sample annotations on page 1 (percentage coords).
                OsmAnnotation::create([
                    'school_id'                => $school->id,
                    'osm_answer_sheet_page_id' => $page->id,
                    'osm_question_id'          => $questions->first()->id,
                    'type'                     => 'tick',
                    'data'                     => ['xPct' => 0.18, 'yPct' => 0.22, 'wPct' => 0.05, 'hPct' => 0.05, 'color' => '#16a34a', 'fontPct' => 0.04],
                ]);
                OsmAnnotation::create([
                    'school_id'                => $school->id,
                    'osm_answer_sheet_page_id' => $page->id,
                    'type'                     => 'text',
                    'data'                     => ['xPct' => 0.30, 'yPct' => 0.55, 'wPct' => 0.25, 'hPct' => 0.03, 'color' => '#e11d48', 'text' => 'Good work', 'fontPct' => 0.025],
                ]);

                $count++;
            }

            if ($evaluator) {
                OsmEvaluatorAssignment::updateOrCreate(
                    ['osm_session_id' => $session->id, 'staff_id' => $evaluator->id],
                    [
                        'school_id'       => $school->id,
                        'assigned_count'  => $count,
                        'completed_count' => $count,
                        'status'          => 'completed',
                        'assigned_at'     => now()->subDays(3),
                        'completed_at'    => now()->subDays(2),
                    ]
                );
            }

            return $count;
        }
    }
}
