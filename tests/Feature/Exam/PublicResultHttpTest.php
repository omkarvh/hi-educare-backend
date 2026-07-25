<?php

namespace Tests\Feature\Exam;

use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\ExamMarkDistribution;
use App\Models\ExamResultPublication;
use App\Models\ExamType;
use App\Models\Grade;
use App\Models\Student;
use App\Services\ResultComputationService;
use Tests\Feature\Timetable\TimetableTestCase;

/**
 * Phase 5 — end-to-end HTTP coverage of the school-scoped public portal.
 *
 * Exercises the real route → PublicResultController → PublicResultService → view
 * stack via the slug form (/s/{slug}/results). The security contract under test:
 * a valid two-factor lookup renders the board-style result, while EVERY failure
 * mode (wrong DOB, unknown admission, non-public exam) redirects back with the
 * SAME uniform error and leaks no result data — the no-enumeration guarantee.
 */
class PublicResultHttpTest extends TimetableTestCase
{
    private ExamType $type;

    protected function setUp(): void
    {
        parent::setUp();
        foreach ([['A', 80, 100], ['B', 60, 79.99], ['C', 33, 59.99], ['F', 0, 32.99]] as [$n, $min, $max]) {
            Grade::firstOrCreate(['school_id' => $this->school->id, 'name' => $n], ['min_percentage' => $min, 'max_percentage' => $max]);
        }
        $this->type = ExamType::create(['school_id' => $this->school->id, 'name' => 'Theory', 'abbreviation' => 'TH']);

        // Make the test school resolvable via the public slug form (rolled back).
        $this->slug = 'pubtest-' . substr(uniqid(), -8);
        $this->school->forceFill(['slug' => $this->slug, 'domain_status' => 'active'])->save();
    }

    private string $slug;

    private function setupExam(bool $isPublic = true): array
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $subject = $this->makeSubject($class, 'Maths');
        $exam = Exam::create([
            'school_id' => $this->school->id, 'academic_session_id' => $this->sessionId,
            'name' => 'Term ' . uniqid(), 'start_date' => now()->toDateString(), 'end_date' => now()->addDay()->toDateString(),
        ]);
        $dist = ExamMarkDistribution::create([
            'school_id' => $this->school->id, 'exam_id' => $exam->id, 'school_class_id' => $class->id,
            'subject_id' => $subject->id, 'exam_type_id' => $this->type->id, 'max_marks' => 100, 'passing_marks' => 33,
        ]);
        $student = $this->makeStudent($section);
        ExamMark::create(['school_id' => $this->school->id, 'exam_mark_distribution_id' => $dist->id, 'student_id' => $student->id, 'marks_obtained' => 88, 'attendance_status' => 'present']);

        app(ResultComputationService::class)->compute($exam, $class->id, $section->id, publish: true);

        ExamResultPublication::create([
            'school_id' => $this->school->id, 'exam_id' => $exam->id, 'school_class_id' => null, 'section_id' => null,
            'is_published' => true, 'is_public' => $isPublic, 'show_public_toppers' => false, 'display_rank' => 'total',
        ]);

        return [$exam, $student];
    }

    private function lookupUrl(): string
    {
        return "/s/{$this->slug}/results/lookup";
    }

    public function test_landing_page_renders_for_active_slug(): void
    {
        $this->setupExam();
        $this->get("/s/{$this->slug}/results")->assertOk();
    }

    public function test_valid_lookup_renders_result_sheet(): void
    {
        [$exam, $student] = $this->setupExam();

        $resp = $this->post($this->lookupUrl(), [
            'exam_id'      => $exam->id,
            'admission_no' => $student->admission_no,
            'dob'          => $student->date_of_birth->format('Y-m-d'),
        ]);

        $resp->assertOk();
        $resp->assertSee($student->first_name, false);
        $resp->assertSee('88'); // total obtained appears on the sheet
    }

    public function test_wrong_dob_redirects_with_uniform_error_and_no_leak(): void
    {
        [$exam, $student] = $this->setupExam();

        $resp = $this->post($this->lookupUrl(), [
            'exam_id'      => $exam->id,
            'admission_no' => $student->admission_no,
            'dob'          => '1990-01-01',
        ]);

        $resp->assertRedirect();
        $resp->assertSessionHas('lookup_error');
        // The percentage/grade must never appear in a failed-lookup response.
        $this->assertStringNotContainsString('88', (string) $resp->getContent());
    }

    public function test_unknown_admission_uses_same_uniform_error(): void
    {
        [$exam] = $this->setupExam();

        $resp = $this->post($this->lookupUrl(), [
            'exam_id'      => $exam->id,
            'admission_no' => 'DOES-NOT-EXIST',
            'dob'          => '2015-01-01',
        ]);

        $resp->assertRedirect();
        $resp->assertSessionHas('lookup_error');
    }

    public function test_non_public_exam_lookup_is_rejected_uniformly(): void
    {
        [$exam, $student] = $this->setupExam(isPublic: false);

        $resp = $this->post($this->lookupUrl(), [
            'exam_id'      => $exam->id,
            'admission_no' => $student->admission_no,
            'dob'          => $student->date_of_birth->format('Y-m-d'),
        ]);

        $resp->assertRedirect();
        $resp->assertSessionHas('lookup_error');
    }

    public function test_unknown_slug_is_404(): void
    {
        $this->get('/s/no-such-school-xyz/results')->assertNotFound();
    }
}
