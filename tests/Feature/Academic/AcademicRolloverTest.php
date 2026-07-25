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
use App\Services\Academic\AcademicRolloverService;
use App\Services\Academic\AcademicYearService;
use App\Services\Academic\RolloverException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Phase 4 (slice 1) — the year-end rollover engine: dry-run preview, transactional
 * commit (promote + graduate), idempotency, ownership validation, optional activate.
 * Live MySQL (`backend-webx`), rolled back.
 */
class AcademicRolloverTest extends TestCase
{
    use DatabaseTransactions;

    protected School $school;
    protected User $user;
    protected AcademicRolloverService $svc;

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
                'name' => 'Rollover Test', 'email' => 'rollover_' . uniqid() . '@example.com',
                'password' => bcrypt('secret'), 'user_type' => 'school_admin', 'school_id' => $this->school->id,
            ]);
        $this->actingAs($this->user);

        $this->svc = new AcademicRolloverService(new AcademicYearService());
    }

    // ---------------------------------------------------------------- fixtures

    private function makeSession(): AcademicSession
    {
        return AcademicSession::create(['school_id' => $this->school->id, 'name' => 'RO ' . uniqid(), 'is_current' => false]);
    }

    private function makeClass(): SchoolClass
    {
        return SchoolClass::create(['school_id' => $this->school->id, 'name' => 'ROcls ' . uniqid()]);
    }

    private function makeSection(SchoolClass $c): Section
    {
        return Section::create(['school_id' => $this->school->id, 'school_class_id' => $c->id, 'name' => 'A']);
    }

    private function makeStudent(): Student
    {
        return Student::create([
            'school_id' => $this->school->id, 'admission_no' => 'ADM' . uniqid(),
            'roll_no' => (string) random_int(10000, 99999), 'first_name' => 'Test', 'last_name' => 'S',
            'gender' => 'male', 'date_of_birth' => '2015-01-01',
            'father_name' => 'F', 'father_phone' => '9999999999', 'status' => 'active',
        ]);
    }

    private function enroll(Student $s, AcademicSession $sess, SchoolClass $c, Section $sec, string $status = 'active'): StudentSession
    {
        return StudentSession::create([
            'student_id' => $s->id, 'academic_session_id' => $sess->id,
            'school_class_id' => $c->id, 'section_id' => $sec->id, 'status' => $status,
        ]);
    }

    private function ssStatus(Student $s, AcademicSession $sess): ?string
    {
        return StudentSession::where('student_id', $s->id)->where('academic_session_id', $sess->id)->value('status');
    }

    // ------------------------------------------------------------------- tests

    public function test_preview_counts_without_writing(): void
    {
        $source = $this->makeSession();
        $target = $this->makeSession();
        $clsA = $this->makeClass(); $secA = $this->makeSection($clsA);
        $clsB = $this->makeClass(); $secB = $this->makeSection($clsB);
        $s1 = $this->makeStudent(); $s2 = $this->makeStudent();
        $this->enroll($s1, $source, $clsA, $secA);
        $this->enroll($s2, $source, $clsA, $secA);

        $rules = [['from_class_id' => $clsA->id, 'from_section_id' => $secA->id, 'action' => 'promote', 'to_class_id' => $clsB->id, 'to_section_id' => $secB->id]];

        $preview = $this->svc->preview($this->school->id, $source->id, $target->id, $rules);

        $this->assertSame(2, $preview['totals']['promote']);
        // Nothing written.
        $this->assertSame('active', $this->ssStatus($s1, $source));
        $this->assertNull($this->ssStatus($s1, $target));
    }

    public function test_commit_promotes_students(): void
    {
        $source = $this->makeSession();
        $target = $this->makeSession();
        $clsA = $this->makeClass(); $secA = $this->makeSection($clsA);
        $clsB = $this->makeClass(); $secB = $this->makeSection($clsB);
        $s1 = $this->makeStudent();
        $this->enroll($s1, $source, $clsA, $secA);

        $rules = [['from_class_id' => $clsA->id, 'from_section_id' => $secA->id, 'action' => 'promote', 'to_class_id' => $clsB->id, 'to_section_id' => $secB->id]];
        $this->svc->commit($this->school->id, $source->id, $target->id, $rules);

        $this->assertSame('promoted', $this->ssStatus($s1, $source));
        $this->assertSame('active', $this->ssStatus($s1, $target));
        $this->assertDatabaseHas('student_session', [
            'student_id' => $s1->id, 'academic_session_id' => $target->id,
            'school_class_id' => $clsB->id, 'section_id' => $secB->id, 'status' => 'active',
        ]);
    }

    public function test_commit_graduates_terminal_class(): void
    {
        $source = $this->makeSession();
        $target = $this->makeSession();
        $clsTerminal = $this->makeClass(); $secT = $this->makeSection($clsTerminal);
        $grad = $this->makeStudent();
        $this->enroll($grad, $source, $clsTerminal, $secT);

        $rules = [['from_class_id' => $clsTerminal->id, 'from_section_id' => $secT->id, 'action' => 'graduate']];
        $result = $this->svc->commit($this->school->id, $source->id, $target->id, $rules);

        $this->assertSame(1, $result['totals']['graduate']);
        $this->assertSame('graduated', $this->ssStatus($grad, $source));
        $this->assertNull($this->ssStatus($grad, $target)); // no new enrollment for a graduate
    }

    public function test_rollover_is_idempotent(): void
    {
        $source = $this->makeSession();
        $target = $this->makeSession();
        $clsA = $this->makeClass(); $secA = $this->makeSection($clsA);
        $clsB = $this->makeClass(); $secB = $this->makeSection($clsB);
        $s1 = $this->makeStudent();
        $this->enroll($s1, $source, $clsA, $secA);

        $rules = [['from_class_id' => $clsA->id, 'from_section_id' => $secA->id, 'action' => 'promote', 'to_class_id' => $clsB->id, 'to_section_id' => $secB->id]];

        $this->svc->commit($this->school->id, $source->id, $target->id, $rules);
        $second = $this->svc->commit($this->school->id, $source->id, $target->id, $rules);

        $this->assertSame(0, $second['totals']['promote']); // nothing left eligible
        $this->assertSame(1, StudentSession::where('student_id', $s1->id)->where('academic_session_id', $target->id)->count());
    }

    public function test_commit_with_activate_target_switches_current(): void
    {
        $source = $this->makeSession();
        $target = $this->makeSession();
        $clsA = $this->makeClass(); $secA = $this->makeSection($clsA);
        $clsB = $this->makeClass(); $secB = $this->makeSection($clsB);
        $s1 = $this->makeStudent();
        $this->enroll($s1, $source, $clsA, $secA);

        $rules = [['from_class_id' => $clsA->id, 'from_section_id' => $secA->id, 'action' => 'promote', 'to_class_id' => $clsB->id, 'to_section_id' => $secB->id]];
        $this->svc->commit($this->school->id, $source->id, $target->id, $rules, ['activate_target' => true]);

        $current = AcademicSession::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $this->school->id)->where('is_current', true)->value('id');
        $this->assertSame($target->id, $current);
    }

    public function test_rejects_invalid_target_class(): void
    {
        $source = $this->makeSession();
        $target = $this->makeSession();
        $clsA = $this->makeClass(); $secA = $this->makeSection($clsA);

        $rules = [['from_class_id' => $clsA->id, 'from_section_id' => $secA->id, 'action' => 'promote', 'to_class_id' => PHP_INT_MAX - 1, 'to_section_id' => PHP_INT_MAX - 1]];

        $this->expectException(RolloverException::class);
        $this->svc->preview($this->school->id, $source->id, $target->id, $rules);
    }

    public function test_rejects_same_source_and_target(): void
    {
        $s = $this->makeSession();
        $this->expectException(RolloverException::class);
        $this->svc->preview($this->school->id, $s->id, $s->id, []);
    }

    public function test_commit_is_transactional_on_invalid_rule(): void
    {
        $source = $this->makeSession();
        $target = $this->makeSession();
        $clsA = $this->makeClass(); $secA = $this->makeSection($clsA);
        $clsB = $this->makeClass(); $secB = $this->makeSection($clsB);
        $s1 = $this->makeStudent();
        $this->enroll($s1, $source, $clsA, $secA);

        $rules = [
            ['from_class_id' => $clsA->id, 'from_section_id' => $secA->id, 'action' => 'promote', 'to_class_id' => $clsB->id, 'to_section_id' => $secB->id],
            ['from_class_id' => $clsA->id, 'from_section_id' => $secA->id, 'action' => 'promote', 'to_class_id' => PHP_INT_MAX - 1, 'to_section_id' => PHP_INT_MAX - 1],
        ];

        try {
            $this->svc->commit($this->school->id, $source->id, $target->id, $rules);
            $this->fail('Expected RolloverException');
        } catch (RolloverException $e) {
            // expected
        }

        // The valid first rule must have been rolled back with the invalid second.
        $this->assertSame('active', $this->ssStatus($s1, $source));
        $this->assertNull($this->ssStatus($s1, $target));
    }
}
