<?php

namespace Tests\Feature\Academic;

use App\Http\Controllers\School\Academics\AcademicRolloverController;
use App\Models\AcademicSession;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentSession;
use App\Models\User;
use App\Services\Academic\AcademicRolloverService;
use App\Services\Academic\AcademicYearService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * Phase 4 (slice 2) — the rollover wizard controller: it derives to_class from the
 * chosen to_section, drives the service, and the whole flow lands correctly in the DB.
 */
class AcademicRolloverControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected School $school;
    protected User $user;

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
                'name' => 'RO Ctl', 'email' => 'roctl_' . uniqid() . '@example.com',
                'password' => bcrypt('secret'), 'user_type' => 'school_admin', 'school_id' => $this->school->id,
            ]);
        $this->actingAs($this->user);
    }

    private function req(array $data): Request
    {
        $r = Request::create('/', 'POST', $data);
        $r->setUserResolver(fn () => $this->user);
        return $r;
    }

    private function makeSession(): AcademicSession
    {
        return AcademicSession::create(['school_id' => $this->school->id, 'name' => 'ROC ' . uniqid(), 'is_current' => false]);
    }

    private function makeClass(): SchoolClass
    {
        return SchoolClass::create(['school_id' => $this->school->id, 'name' => 'ROCcls ' . uniqid()]);
    }

    private function makeSection(SchoolClass $c): Section
    {
        return Section::create(['school_id' => $this->school->id, 'school_class_id' => $c->id, 'name' => 'A']);
    }

    private function makeStudent(): Student
    {
        return Student::create([
            'school_id' => $this->school->id, 'admission_no' => 'ADM' . uniqid(),
            'roll_no' => (string) random_int(10000, 99999), 'first_name' => 'T', 'last_name' => 'S',
            'gender' => 'male', 'date_of_birth' => '2015-01-01',
            'father_name' => 'F', 'father_phone' => '9999999999', 'status' => 'active',
        ]);
    }

    public function test_commit_derives_target_class_from_section_and_runs(): void
    {
        $source = $this->makeSession();
        $target = $this->makeSession();
        $clsA = $this->makeClass(); $secA = $this->makeSection($clsA);
        $clsB = $this->makeClass(); $secB = $this->makeSection($clsB);
        $clsT = $this->makeClass(); $secT = $this->makeSection($clsT);

        $promoteStudent = $this->makeStudent();
        StudentSession::create(['student_id' => $promoteStudent->id, 'academic_session_id' => $source->id, 'school_class_id' => $clsA->id, 'section_id' => $secA->id, 'status' => 'active']);

        $gradStudent = $this->makeStudent();
        StudentSession::create(['student_id' => $gradStudent->id, 'academic_session_id' => $source->id, 'school_class_id' => $clsT->id, 'section_id' => $secT->id, 'status' => 'active']);

        $request = $this->req([
            'source_session_id' => $source->id,
            'target_session_id' => $target->id,
            'rows' => [
                // NOTE: only to_section_id is sent; the controller must derive to_class_id from it.
                ['from_class_id' => $clsA->id, 'from_section_id' => $secA->id, 'action' => 'promote', 'to_section_id' => $secB->id],
                ['from_class_id' => $clsT->id, 'from_section_id' => $secT->id, 'action' => 'graduate', 'to_section_id' => ''],
            ],
        ]);

        $response = (new AcademicRolloverController())->commit($request, new AcademicRolloverService(new AcademicYearService()));

        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);

        // Promoted: source→promoted, target enrollment carries the class DERIVED from secB.
        $this->assertSame('promoted', StudentSession::where('student_id', $promoteStudent->id)->where('academic_session_id', $source->id)->value('status'));
        $this->assertDatabaseHas('student_session', [
            'student_id' => $promoteStudent->id, 'academic_session_id' => $target->id,
            'school_class_id' => $clsB->id, 'section_id' => $secB->id, 'status' => 'active',
        ]);

        // Graduated.
        $this->assertSame('graduated', StudentSession::where('student_id', $gradStudent->id)->where('academic_session_id', $source->id)->value('status'));
    }

    public function test_create_renders_wizard(): void
    {
        $view = (new AcademicRolloverController())->create($this->req([]), new AcademicYearService());

        // With a current session present, it returns the wizard view (not a redirect).
        $this->assertInstanceOf(\Illuminate\View\View::class, $view);
        $this->assertSame('school.academics.rollover.create', $view->name());
    }
}
