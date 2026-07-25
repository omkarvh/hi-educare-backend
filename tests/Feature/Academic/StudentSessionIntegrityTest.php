<?php

namespace Tests\Feature\Academic;

use App\Models\AcademicSession;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentSession;
use App\Models\User;
use App\Services\Academic\AcademicYearService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Phase 2 — student_session integrity (unique enrollment, L7), idempotent writes,
 * roster resilience (the "unassigned" query, L11), and null-safe student accessors (L3).
 * Live MySQL (`backend-webx`), rolled back.
 */
class StudentSessionIntegrityTest extends TestCase
{
    use DatabaseTransactions;

    protected School $school;
    protected User $user;
    protected int $sessionId;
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
                'name' => 'Integrity Test', 'email' => 'integrity_' . uniqid() . '@example.com',
                'password' => bcrypt('secret'), 'user_type' => 'school_admin', 'school_id' => $this->school->id,
            ]);
        $this->actingAs($this->user);

        $this->sessionId = (int) app(AcademicYearService::class)->current($this->school->id)->id;
        $this->class = SchoolClass::create(['school_id' => $this->school->id, 'name' => 'IntegrityCls ' . uniqid()]);
        $this->section = Section::create(['school_id' => $this->school->id, 'school_class_id' => $this->class->id, 'name' => 'A']);
    }

    private function makeStudent(): Student
    {
        return Student::create([
            'school_id' => $this->school->id,
            'admission_no' => 'ADM' . uniqid(),
            'roll_no' => (string) random_int(10000, 99999),
            'first_name' => 'Test',
            'last_name' => 'Student',
            'gender' => 'male',
            'date_of_birth' => '2015-01-01',
            'father_name' => 'Test Father',
            'father_phone' => '9999999999',
            'status' => 'active',
        ]);
    }

    private function enroll(Student $s, string $status = 'active'): StudentSession
    {
        return StudentSession::create([
            'student_id' => $s->id, 'academic_session_id' => $this->sessionId,
            'school_class_id' => $this->class->id, 'section_id' => $this->section->id, 'status' => $status,
        ]);
    }

    // ----------------------------------------------------------- L7: uniqueness

    public function test_duplicate_enrollment_is_rejected_by_unique_constraint(): void
    {
        $student = $this->makeStudent();
        $this->enroll($student);

        $this->expectException(QueryException::class);
        $this->enroll($student); // same (student, session) → must violate the unique index
    }

    public function test_update_or_create_is_idempotent(): void
    {
        $student = $this->makeStudent();

        for ($i = 0; $i < 3; $i++) {
            StudentSession::updateOrCreate(
                ['student_id' => $student->id, 'academic_session_id' => $this->sessionId],
                ['school_class_id' => $this->class->id, 'section_id' => $this->section->id, 'status' => 'active']
            );
        }

        $this->assertSame(1, StudentSession::where('student_id', $student->id)
            ->where('academic_session_id', $this->sessionId)->count());
    }

    // -------------------------------------------------------- L11: resilience

    public function test_unassigned_query_finds_unenrolled_active_students(): void
    {
        $enrolled = $this->makeStudent();
        $this->enroll($enrolled);
        $unassigned = $this->makeStudent(); // deliberately no enrollment row

        $enrolledIds = Student::where('status', 'active')
            ->whereHas('sessions', fn ($q) => $q->where('academic_session_id', $this->sessionId)->where('status', 'active'))
            ->pluck('id');

        $unassignedIds = Student::where('status', 'active')
            ->whereDoesntHave('sessions', fn ($q) => $q->where('academic_session_id', $this->sessionId)->where('status', 'active'))
            ->pluck('id');

        $this->assertTrue($enrolledIds->contains($enrolled->id));
        $this->assertFalse($enrolledIds->contains($unassigned->id));

        $this->assertTrue($unassignedIds->contains($unassigned->id));
        $this->assertFalse($unassignedIds->contains($enrolled->id));
    }

    // ---------------------------------------------------- L3: null-safe access

    public function test_current_accessors_are_null_safe_and_correct(): void
    {
        $unassigned = $this->makeStudent();
        $this->assertNull($unassigned->currentClassId());
        $this->assertNull($unassigned->currentSectionId());
        $this->assertNull($unassigned->currentSessionId());

        $enrolled = $this->makeStudent();
        $this->enroll($enrolled);
        $enrolled->load('currentSession');
        $this->assertSame($this->class->id, $enrolled->currentClassId());
        $this->assertSame($this->section->id, $enrolled->currentSectionId());
        $this->assertSame($this->sessionId, $enrolled->currentSessionId());
    }
}
