<?php

namespace Tests\Feature\Academics;

use App\Models\AcademicSession;
use App\Models\Exam;
use App\Support\AcademicContext;
use Tests\Feature\Timetable\TimetableTestCase;

/**
 * Phase 2B (strict isolation sweep) — the shared helpers every strictly-scoped
 * screen relies on:
 *   - AcademicContext::effectiveId(): pin > current session > null (ALL mode).
 *   - Exam::forSession(): the Recipe-A local scope.
 *   - AcademicSession::dateWindow(): the Recipe-B window for session-less tables.
 */
class AcademicContextPhase2BTest extends TimetableTestCase
{
    protected function tearDown(): void
    {
        AcademicContext::reset();
        parent::tearDown();
    }

    private function makePastSession(array $extra = []): AcademicSession
    {
        return AcademicSession::create(array_merge([
            'school_id'  => $this->school->id,
            'name'       => 'P2B Past ' . uniqid(),
            'is_current' => false,
        ], $extra));
    }

    public function test_effective_id_resolves_the_current_session_in_live_mode(): void
    {
        AcademicContext::reset();

        $this->assertSame($this->sessionId, AcademicContext::effectiveId());
        $this->assertFalse(AcademicContext::isAll());
    }

    public function test_effective_id_follows_the_pin(): void
    {
        $past = $this->makePastSession();

        AcademicContext::setSession($past->id);

        $this->assertSame($past->id, AcademicContext::effectiveId());
    }

    public function test_all_mode_disables_filtering_and_clears_the_pin(): void
    {
        $past = $this->makePastSession();
        AcademicContext::setSession($past->id);

        AcademicContext::setAll();

        $this->assertTrue(AcademicContext::isAll());
        $this->assertNull(AcademicContext::effectiveId());
        $this->assertNull(AcademicContext::getSessionId());

        AcademicContext::reset();
        $this->assertFalse(AcademicContext::isAll());
    }

    public function test_exam_for_session_scope_filters_and_null_skips(): void
    {
        $past = $this->makePastSession();

        $currentExam = Exam::create([
            'academic_session_id' => $this->sessionId,
            'name'       => 'P2B Current Exam ' . uniqid(),
            'start_date' => now()->toDateString(),
            'end_date'   => now()->addDays(5)->toDateString(),
        ]);
        $pastExam = Exam::create([
            'academic_session_id' => $past->id,
            'name'       => 'P2B Past Exam ' . uniqid(),
            'start_date' => now()->subYear()->toDateString(),
            'end_date'   => now()->subYear()->addDays(5)->toDateString(),
        ]);

        $scoped = Exam::forSession($this->sessionId)->pluck('id')->all();
        $this->assertContains($currentExam->id, $scoped);
        $this->assertNotContains($pastExam->id, $scoped);

        // Null (ALL mode / no current session) means no filter at all.
        $unscoped = Exam::forSession(null)->pluck('id')->all();
        $this->assertContains($currentExam->id, $unscoped);
        $this->assertContains($pastExam->id, $unscoped);
    }

    public function test_date_window_pairs_dated_sessions_and_nulls_undated_ones(): void
    {
        $dated = $this->makePastSession([
            'start_date' => '2025-04-01',
            'end_date'   => '2026-03-31',
        ]);
        $undated = $this->makePastSession();

        $window = $dated->dateWindow();
        $this->assertNotNull($window);
        $this->assertSame('2025-04-01 00:00:00', $window[0]->toDateTimeString());
        $this->assertSame('2026-03-31 23:59:59', $window[1]->toDateTimeString());

        $this->assertNull($undated->dateWindow());
    }
}
