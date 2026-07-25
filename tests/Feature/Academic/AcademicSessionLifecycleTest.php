<?php

namespace Tests\Feature\Academic;

use App\Http\Controllers\School\Academics\AcademicSessionController;
use App\Models\AcademicSession;
use App\Models\School;
use App\Models\User;
use App\Scopes\SchoolScope;
use App\Services\Academic\AcademicYearService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * Phase 1 — dates, lifecycle status, normalized labels, date-aware resolver,
 * and the redesigned controller actions (store with dates, overlap guard,
 * set-current, archive). Live MySQL (`backend-webx`), rolled back.
 */
class AcademicSessionLifecycleTest extends TestCase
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
                'name' => 'Lifecycle Test User',
                'email' => 'lifecycle_' . uniqid() . '@example.com',
                'password' => bcrypt('secret'),
                'user_type' => 'school_admin',
                'school_id' => $this->school->id,
            ]);
        $this->actingAs($this->user);
        $this->svc = new AcademicYearService();
    }

    private function req(array $data): Request
    {
        $r = Request::create('/', 'POST', $data);
        $r->setUserResolver(fn () => $this->user);
        return $r;
    }

    private function find(string $name): ?AcademicSession
    {
        return AcademicSession::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $this->school->id)->where('name', $name)->first();
    }

    // ------------------------------------------------------------- model logic

    public function test_derive_code_and_short_from_name(): void
    {
        $this->assertSame(['2026-2027', '26-27'], AcademicSession::deriveCodeAndShort('2026-2027'));
        $this->assertSame(['2026-2027', '26-27'], AcademicSession::deriveCodeAndShort('2026-27'));
        $this->assertSame(['2026', '26'], AcademicSession::deriveCodeAndShort('Summer 2026'));
        $this->assertSame([null, null], AcademicSession::deriveCodeAndShort('No Year Here'));
    }

    public function test_derive_code_and_short_from_dates(): void
    {
        $this->assertSame(['2026-2027', '26-27'], AcademicSession::deriveCodeAndShort('anything', '2026-04-01', '2027-03-31'));
        $this->assertSame(['2026', '26'], AcademicSession::deriveCodeAndShort('anything', '2026-01-01', '2026-12-31'));
    }

    public function test_covers_checks_date_range(): void
    {
        $s = AcademicSession::create([
            'school_id' => $this->school->id, 'name' => 'Cover ' . uniqid(),
            'start_date' => '2040-04-01', 'end_date' => '2041-03-31',
        ]);

        $this->assertTrue($s->covers('2040-08-15'));
        $this->assertFalse($s->covers('2041-08-15'));
    }

    // ---------------------------------------------------------------- resolver

    public function test_resolve_by_date_finds_session_containing_date(): void
    {
        $s = AcademicSession::create([
            'school_id' => $this->school->id, 'name' => 'ByDate ' . uniqid(),
            'start_date' => '2041-04-01', 'end_date' => '2042-03-31',
        ]);

        $found = $this->svc->resolveByDate(\Carbon\Carbon::parse('2041-09-01'), $this->school->id);
        $this->assertNotNull($found);
        $this->assertSame($s->id, $found->id);
    }

    // -------------------------------------------------------------- controller

    public function test_store_derives_labels_and_can_set_current(): void
    {
        $controller = new AcademicSessionController();
        $name = '2043-2044';

        $controller->store($this->req([
            'name' => $name,
            'start_date' => '2043-04-01',
            'end_date' => '2044-03-31',
            'is_current' => 'on',
        ]), $this->svc);

        $session = $this->find($name);
        $this->assertNotNull($session);
        $this->assertSame('2043-2044', $session->code);
        $this->assertSame('43-44', $session->short_label);
        $this->assertTrue($session->is_current);
        $this->assertSame('active', $session->status);
        $this->assertSame($this->user->id, $session->created_by);
    }

    public function test_store_rejects_overlapping_dates(): void
    {
        $controller = new AcademicSessionController();

        // Seed a far-future session that won't clash with real data.
        $controller->store($this->req([
            'name' => 'Base ' . uniqid(),
            'start_date' => '2045-04-01',
            'end_date' => '2046-03-31',
        ]), $this->svc);

        $before = AcademicSession::withoutGlobalScope(SchoolScope::class)->where('school_id', $this->school->id)->count();

        // Overlaps the base session → must be refused.
        $controller->store($this->req([
            'name' => 'Overlap ' . uniqid(),
            'start_date' => '2045-06-01',
            'end_date' => '2046-05-31',
        ]), $this->svc);

        $after = AcademicSession::withoutGlobalScope(SchoolScope::class)->where('school_id', $this->school->id)->count();
        $this->assertSame($before, $after, 'Overlapping session should not have been created.');
    }

    public function test_set_current_action_switches_and_activates(): void
    {
        $controller = new AcademicSessionController();

        $target = AcademicSession::create([
            'school_id' => $this->school->id, 'name' => 'Target ' . uniqid(),
            'status' => 'upcoming', 'is_current' => false,
        ]);

        $controller->setCurrent($target, $this->svc);

        $target->refresh();
        $this->assertTrue($target->is_current);
        $this->assertSame('active', $target->status);
        // Invariant still holds.
        $this->assertSame(1, AcademicSession::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $this->school->id)->where('is_current', true)->count());
    }

    public function test_archive_action_sets_status_and_blocks_current(): void
    {
        $controller = new AcademicSessionController();

        $finished = AcademicSession::create([
            'school_id' => $this->school->id, 'name' => 'Finished ' . uniqid(),
            'status' => 'active', 'is_current' => false,
        ]);

        $controller->archive($finished);
        $finished->refresh();
        $this->assertSame('archived', $finished->status);

        // Cannot archive the current session.
        $current = $this->svc->current($this->school->id);
        $controller->archive($current);
        $current->refresh();
        $this->assertNotSame('archived', $current->status);
    }
}
