<?php

namespace Tests\Feature\Academic;

use App\Models\AcademicSession;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentSession;
use App\Models\User;
use App\Scopes\SchoolScope;
use App\Services\Academic\AcademicYearService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use OwenIt\Auditing\Models\Audit;
use Tests\TestCase;

/**
 * Phase 3A — deletion safety (RESTRICT FKs + soft delete, L8) and audit trail on
 * the current-session switch (L12). Live MySQL (`backend-webx`), rolled back.
 */
class AcademicSessionDeletionSafetyTest extends TestCase
{
    use DatabaseTransactions;

    protected School $school;
    protected User $user;
    protected SchoolClass $class;
    protected Section $section;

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
                'name' => 'DelSafe Test', 'email' => 'delsafe_' . uniqid() . '@example.com',
                'password' => bcrypt('secret'), 'user_type' => 'school_admin', 'school_id' => $this->school->id,
            ]);
        $this->actingAs($this->user);

        $this->class = SchoolClass::create(['school_id' => $this->school->id, 'name' => 'DelSafeCls ' . uniqid()]);
        $this->section = Section::create(['school_id' => $this->school->id, 'school_class_id' => $this->class->id, 'name' => 'A']);
    }

    private function makeSession(bool $current = false): AcademicSession
    {
        $s = AcademicSession::create([
            'school_id' => $this->school->id, 'name' => 'DelSafe ' . uniqid(), 'is_current' => false,
        ]);
        if ($current) {
            app(AcademicYearService::class)->setCurrent($s);
        }
        return $s;
    }

    private function enroll(AcademicSession $session): StudentSession
    {
        $student = Student::create([
            'school_id' => $this->school->id, 'admission_no' => 'ADM' . uniqid(),
            'roll_no' => (string) random_int(10000, 99999), 'first_name' => 'Test', 'last_name' => 'S',
            'gender' => 'male', 'date_of_birth' => '2015-01-01',
            'father_name' => 'F', 'father_phone' => '9999999999', 'status' => 'active',
        ]);
        return StudentSession::create([
            'student_id' => $student->id, 'academic_session_id' => $session->id,
            'school_class_id' => $this->class->id, 'section_id' => $this->section->id, 'status' => 'active',
        ]);
    }

    // -------------------------------------------------------- L8: deletion safety

    public function test_hard_delete_is_blocked_when_session_has_dependent_data(): void
    {
        $session = $this->makeSession();
        $this->enroll($session); // student_session FK → academic_sessions is now RESTRICT

        $this->expectException(QueryException::class);
        $session->forceDelete(); // must be refused by the DB
    }

    public function test_soft_delete_preserves_the_row_and_its_history(): void
    {
        $session = $this->makeSession();
        $enrollment = $this->enroll($session);

        $session->delete(); // soft delete (Phase 1)

        // Row survives (soft-deleted), not physically gone.
        $this->assertNull(AcademicSession::withoutGlobalScope(SchoolScope::class)->find($session->id));
        $trashed = AcademicSession::withoutGlobalScope(SchoolScope::class)->withTrashed()->find($session->id);
        $this->assertNotNull($trashed);
        $this->assertNotNull($trashed->deleted_at);

        // Dependent history was NOT cascade-wiped.
        $this->assertDatabaseHas('student_session', ['id' => $enrollment->id]);
    }

    // ---------------------------------------------------------------- L12: audit

    public function test_set_current_is_audited_with_acting_user(): void
    {
        // owen-it skips auditing under the CLI by default; tests run in console, so
        // enable it here to exercise the trail that records in real web requests.
        config(['audit.console' => true]);

        $session = $this->makeSession();          // is_current = false
        app(AcademicYearService::class)->setCurrent($session);

        $audit = Audit::where('auditable_id', $session->id)
            ->where('auditable_type', 'like', '%AcademicSession%')
            ->where('event', 'updated')
            ->latest('id')->first();

        $this->assertNotNull($audit, 'Switching the current session should be audited.');
        $this->assertSame($this->user->id, (int) $audit->user_id);
        $this->assertTrue((bool) ($audit->new_values['is_current'] ?? false));
    }
}
