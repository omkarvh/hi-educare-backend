<?php

namespace Tests\Feature\Academics;

use App\Models\AcademicSession;
use App\Support\AcademicContext;
use App\Support\DashboardScope;
use Tests\Feature\Timetable\TimetableTestCase;

/**
 * DashboardScope — what "today" and "this month" mean on a dashboard.
 *
 * The contract that matters is the first test: while the panel shows the
 * running session, every accessor must return exactly what the dashboards
 * asked for before this class existed. If that ever changes, Live-mode numbers
 * move for schools that never touched the session switcher.
 */
class DashboardSessionScopeTest extends TimetableTestCase
{
    protected function tearDown(): void
    {
        AcademicContext::reset();
        parent::tearDown();
    }

    private function makeSession(string $start, string $end, string $name = null): AcademicSession
    {
        return AcademicSession::create([
            'school_id'  => $this->school->id,
            'name'       => $name ?? ('DS ' . uniqid()),
            'start_date' => $start,
            'end_date'   => $end,
            'is_current' => false,
        ]);
    }

    public function test_live_mode_is_today_and_this_month(): void
    {
        AcademicContext::reset();

        $scope = DashboardScope::resolve();

        $this->assertFalse($scope->isScoped());
        $this->assertTrue($scope->anchor()->isSameDay(today()));
        $this->assertTrue($scope->periodStart()->eq(now()->startOfMonth()));
        $this->assertSame('Today', $scope->dayLabel());
        $this->assertSame('This Month', $scope->periodLabel());
    }

    public function test_pinning_a_session_that_contains_today_changes_nothing(): void
    {
        // The switcher pointed at a running year must stay a no-op: same anchor,
        // same period, so the dashboard renders identical numbers.
        $containsToday = $this->makeSession(
            today()->copy()->subMonths(2)->toDateString(),
            today()->copy()->addMonths(2)->toDateString(),
        );

        AcademicContext::setSession($containsToday->id);

        $scope = DashboardScope::resolve();

        $this->assertFalse($scope->isScoped());
        $this->assertTrue($scope->anchor()->isSameDay(today()));
        $this->assertTrue($scope->periodStart()->eq(now()->startOfMonth()));
    }

    public function test_a_past_session_anchors_to_its_final_day(): void
    {
        $past = $this->makeSession('2023-04-01', '2024-03-31');

        AcademicContext::setSession($past->id);

        $scope = DashboardScope::resolve();

        $this->assertTrue($scope->isScoped());
        $this->assertSame('2024-03-31', $scope->anchor()->toDateString());
        $this->assertSame('2023-04-01', $scope->periodStart()->toDateString());
        $this->assertSame('2024-03-31', $scope->periodEnd()->toDateString());
        $this->assertSame($past->id, $scope->sessionId());
    }

    public function test_an_upcoming_session_anchors_to_its_first_day(): void
    {
        $future = $this->makeSession(
            today()->copy()->addYear()->toDateString(),
            today()->copy()->addYears(2)->toDateString(),
        );

        AcademicContext::setSession($future->id);

        $scope = DashboardScope::resolve();

        $this->assertTrue($scope->isScoped());
        $this->assertSame(
            today()->copy()->addYear()->toDateString(),
            $scope->anchor()->toDateString()
        );
    }

    public function test_chart_days_end_on_the_anchor_day(): void
    {
        $past = $this->makeSession('2023-04-01', '2024-03-31');
        AcademicContext::setSession($past->id);

        $days = DashboardScope::resolve()->chartDays(7);

        $this->assertCount(7, $days);
        $this->assertSame('2024-03-25', reset($days));
        $this->assertSame('2024-03-31', end($days));
    }

    public function test_chart_days_end_today_in_live_mode(): void
    {
        AcademicContext::reset();

        $days = DashboardScope::resolve()->chartDays(16);

        $this->assertCount(16, $days);
        $this->assertSame(today()->toDateString(), end($days));
        $this->assertSame(today()->copy()->subDays(15)->toDateString(), reset($days));
    }

    public function test_the_dashboard_renders_while_pinned_to_a_closed_year(): void
    {
        // Every widget was rewritten around the anchor date; this is the cheap
        // guard that none of them throws when the anchor is years in the past.
        $past = $this->makeSession('2023-04-01', '2024-03-31');

        $this->school->forceFill([
            'onboarding_completed_at' => $this->school->onboarding_completed_at ?? now(),
        ])->save();

        session([\App\Http\Middleware\ApplyAcademicContext::SESSION_KEY => $past->id]);

        $response = $this->actingAs($this->admin)->get(route('school.dashboard'));

        $this->assertNotSame(500, $response->getStatusCode());
        $response->assertSuccessful();
    }

    public function test_an_undated_session_is_never_scoped(): void
    {
        // No window means nothing to narrow to — the dashboard stays live
        // rather than filtering on a range it cannot compute.
        $undated = AcademicSession::create([
            'school_id'  => $this->school->id,
            'name'       => 'Undated ' . uniqid(),
            'is_current' => false,
        ]);

        AcademicContext::setSession($undated->id);

        $scope = DashboardScope::resolve();

        $this->assertFalse($scope->isScoped());
        $this->assertTrue($scope->anchor()->isSameDay(today()));
    }
}
