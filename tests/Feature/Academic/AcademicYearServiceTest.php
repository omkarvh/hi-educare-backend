<?php

namespace Tests\Feature\Academic;

use App\Models\AcademicSession;
use App\Models\School;
use App\Models\User;
use App\Scopes\SchoolScope;
use App\Support\AcademicContext;
use App\Services\Academic\AcademicYearService;
use App\Services\Academic\NoCurrentSessionException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Phase 0 — the academic-session invariant + resolver.
 *
 * Runs against the dev MySQL database (`backend-webx`) inside a rolled-back
 * transaction (mirrors AccountingServiceTest / TimetableTestCase) — nothing persists.
 */
class AcademicYearServiceTest extends TestCase
{
    use DatabaseTransactions;

    protected School $school;
    protected User $user;
    protected AcademicYearService $svc;

    protected function setUp(): void
    {
        foreach (['DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'backend-webx'] as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        parent::setUp();

        $this->school = School::query()->orderBy('id')->firstOrFail();

        $this->user = User::where('school_id', $this->school->id)->first()
            ?? User::create([
                'name' => 'Academic Test User',
                'email' => 'academic_test_' . uniqid() . '@example.com',
                'password' => bcrypt('secret'),
                'user_type' => 'school_admin',
                'school_id' => $this->school->id,
            ]);

        $this->actingAs($this->user);

        $this->svc = new AcademicYearService();
    }

    // ----------------------------------------------------------------- helpers

    private function clearCurrents(): void
    {
        AcademicSession::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $this->school->id)
            ->update(['is_current' => false]);
    }

    private function makeSession(bool $current, string $name): AcademicSession
    {
        return AcademicSession::create([
            'school_id'  => $this->school->id,
            'name'       => $name . ' ' . uniqid(),
            'is_current' => $current,
        ]);
    }

    private function currentCount(): int
    {
        return AcademicSession::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $this->school->id)
            ->where('is_current', true)
            ->count();
    }

    private function currentId(): ?int
    {
        return AcademicSession::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $this->school->id)
            ->where('is_current', true)
            ->value('id');
    }

    // ------------------------------------------------------------------- tests

    public function test_repair_fixes_zero_current_by_keeping_most_recent(): void
    {
        $this->clearCurrents();
        $this->makeSession(false, 'Older');
        $newest = $this->makeSession(false, 'Newest');

        $action = $this->svc->repairSchool($this->school->id);

        $this->assertSame('fixed-zero', $action);
        $this->assertSame(1, $this->currentCount());
        $this->assertSame($newest->id, $this->currentId());
    }

    public function test_repair_fixes_multiple_current_by_keeping_most_recent(): void
    {
        $this->clearCurrents();
        $this->makeSession(true, 'CurrentOne');
        $newest = $this->makeSession(true, 'CurrentTwo');

        $action = $this->svc->repairSchool($this->school->id);

        $this->assertSame('fixed-multiple', $action);
        $this->assertSame(1, $this->currentCount());
        $this->assertSame($newest->id, $this->currentId());
    }

    public function test_repair_reports_ok_when_exactly_one_current(): void
    {
        $this->clearCurrents();
        $only = $this->makeSession(true, 'TheOne');

        $action = $this->svc->repairSchool($this->school->id);

        $this->assertSame('ok', $action);
        $this->assertSame(1, $this->currentCount());
        $this->assertSame($only->id, $this->currentId());
    }

    public function test_dry_run_reports_but_does_not_change(): void
    {
        $this->clearCurrents();
        $this->makeSession(false, 'A');
        $this->makeSession(false, 'B');

        $action = $this->svc->repairSchool($this->school->id, dryRun: true);

        $this->assertSame('fixed-zero', $action);
        $this->assertSame(0, $this->currentCount()); // unchanged — still zero
    }

    public function test_set_current_switches_atomically(): void
    {
        $this->clearCurrents();
        $old = $this->makeSession(true, 'Old');
        $new = $this->makeSession(false, 'New');

        $this->svc->setCurrent($new);

        $this->assertSame(1, $this->currentCount());
        $this->assertSame($new->id, $this->currentId());
        $this->assertFalse(
            (bool) AcademicSession::withoutGlobalScope(SchoolScope::class)->whereKey($old->id)->value('is_current')
        );
    }

    public function test_current_or_null_returns_null_for_school_without_sessions(): void
    {
        $this->assertNull($this->svc->currentOrNull(PHP_INT_MAX - 1));
    }

    public function test_current_throws_when_no_session_exists(): void
    {
        $this->expectException(NoCurrentSessionException::class);
        $this->svc->current(PHP_INT_MAX - 1);
    }

    public function test_resolver_honours_academic_context_override(): void
    {
        $this->clearCurrents();
        $current = $this->makeSession(true, 'Active');
        $past = $this->makeSession(false, 'Past');
        $this->svc->flush();

        AcademicContext::withinSession($past->id, function () use ($past) {
            $this->assertSame($past->id, $this->svc->currentId($this->school->id));
        });

        $this->svc->flush();
        $this->assertSame($current->id, $this->svc->currentId($this->school->id));
    }
}
