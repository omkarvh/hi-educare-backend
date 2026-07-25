<?php

namespace Tests\Feature\Academics;

use App\Models\AcademicSession;
use App\Models\Assessment;
use App\Models\AssessmentOccurrence;
use App\Models\StudentSession;
use App\Services\Assessment\AssessmentAnalytics;
use App\Support\AcademicContext;
use Tests\Feature\Timetable\TimetableTestCase;

/**
 * Phase 2B strict sweep — Assessment module (Recipe A, assessments carry an
 * academic_session_id FK):
 *   - Assessment::forSession() local scope.
 *   - AssessmentAnalytics honours the session_id filter.
 *   - AssessmentAnalytics::classRoster() follows the pin (was raw is_current).
 */
class AssessmentSessionScopeTest extends TimetableTestCase
{
    protected function tearDown(): void
    {
        AcademicContext::reset();
        parent::tearDown();
    }

    private function makePastSession(): AcademicSession
    {
        return AcademicSession::create([
            'school_id'  => $this->school->id,
            'name'       => 'AS Past ' . uniqid(),
            'is_current' => false,
        ]);
    }

    private function makeAssessment(int $sessionId, int $classId, int $subjectId): Assessment
    {
        return Assessment::create([
            'school_id'           => $this->school->id,
            'academic_session_id' => $sessionId,
            'title'               => 'AS Test ' . uniqid(),
            'type'                => 'quiz',
            'subject_id'          => $subjectId,
            'school_class_id'     => $classId,
            'total_marks'         => 20,
            'frequency'           => 'once',
            'conducted_via'       => 'paper',
        ]);
    }

    public function test_for_session_scope_filters_and_null_skips(): void
    {
        $class = $this->makeClass();
        $subject = $this->makeSubject($class, 'AS Subject ' . uniqid());
        $past = $this->makePastSession();

        $currentA = $this->makeAssessment($this->sessionId, $class->id, $subject->id);
        $pastA = $this->makeAssessment($past->id, $class->id, $subject->id);

        $scoped = Assessment::forSession($this->sessionId)->pluck('id')->all();
        $this->assertContains($currentA->id, $scoped);
        $this->assertNotContains($pastA->id, $scoped);

        $unscoped = Assessment::forSession(null)->pluck('id')->all();
        $this->assertContains($currentA->id, $unscoped);
        $this->assertContains($pastA->id, $unscoped);
    }

    public function test_analytics_sitting_overview_honours_session_id(): void
    {
        $class = $this->makeClass();
        $subject = $this->makeSubject($class, 'AS Subject ' . uniqid());
        $past = $this->makePastSession();

        foreach ([$this->sessionId, $past->id] as $sessionId) {
            AssessmentOccurrence::create([
                'school_id'      => $this->school->id,
                'assessment_id'  => $this->makeAssessment($sessionId, $class->id, $subject->id)->id,
                'scheduled_date' => now()->toDateString(),
                'status'         => 'scheduled',
            ]);
        }

        $analytics = app(AssessmentAnalytics::class);
        $base = ['class_id' => $class->id, 'subject_id' => null, 'type' => null, 'from' => null, 'to' => null, 'created_by' => null];

        $this->assertCount(1, $analytics->sittingOverview($base + ['session_id' => $this->sessionId]));
        $this->assertCount(1, $analytics->sittingOverview($base + ['session_id' => $past->id]));
        // Omitted / null session_id (ALL mode, staff API callers) = no filter.
        $this->assertCount(2, $analytics->sittingOverview($base + ['session_id' => null]));
        $this->assertCount(2, $analytics->sittingOverview($base));
    }

    public function test_class_ranking_roster_follows_the_pin(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $past = $this->makePastSession();

        $currentStudent = $this->makeStudent($section); // enrolled in current session
        $pastStudent = $this->makeStudent($section);
        // Move the second student's enrollment entirely into the past session.
        StudentSession::where('student_id', $pastStudent->id)
            ->update(['academic_session_id' => $past->id]);

        $analytics = app(AssessmentAnalytics::class);
        $filters = ['class_id' => $class->id, 'section_id' => null, 'subject_id' => null, 'type' => null,
            'from' => null, 'to' => null, 'created_by' => null, 'occurrence_id' => null];

        $names = fn (array $result) => array_column(array_merge($result['ranked'], $result['unranked']), 'student_id');

        // Live mode: roster = current-session enrollment only.
        AcademicContext::reset();
        $live = $names($analytics->classRanking($filters + ['session_id' => AcademicContext::effectiveId()]));
        $this->assertContains($currentStudent->id, $live);
        $this->assertNotContains($pastStudent->id, $live);

        // Pinned to the past session: roster flips.
        AcademicContext::setSession($past->id);
        $pinned = $names($analytics->classRanking($filters + ['session_id' => AcademicContext::effectiveId()]));
        $this->assertContains($pastStudent->id, $pinned);
        $this->assertNotContains($currentStudent->id, $pinned);
    }
}
