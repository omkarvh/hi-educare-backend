<?php

declare(strict_types=1);

namespace Tests\Feature\Assessment;

use App\Enums\Assessment\Frequency;
use App\Enums\Assessment\OccurrenceStatus;
use App\Events\Assessment\OccurrencePublished;
use App\Models\AcademicSession;
use App\Models\Assessment;
use App\Models\AssessmentOccurrence;
use App\Models\AssessmentResult;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Staff;
use App\Models\Student;
use App\Models\StudentSession;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Continuous Assessment — full staff-app API coverage.
 *
 * Runs against the dev MySQL database (`backend-webx`) inside a rolled-back
 * transaction, mirroring {@see \Tests\Feature\Ptm\PtmMeetingTest} and
 * {@see \Tests\Feature\Osm\OsmModuleTest}. Covers CRUD + audience scoping,
 * the mark-entry lifecycle, publish/recurrence, reports/exports, analytics
 * normalisation, permission/role gating, the module-disabled shape, and a
 * couple of larger-class stress paths.
 */
class AssessmentModuleTest extends TestCase
{
    use DatabaseTransactions;

    private const ALL_PERMS = [
        'assessment.dashboard.view', 'assessment.manage',
        'assessment.marks.enter', 'assessment.marks.publish', 'assessment.report.view',
    ];
    // A scoped classroom teacher: can author + enter + report, but NOT publish.
    private const TEACHER_PERMS = [
        'assessment.dashboard.view', 'assessment.manage',
        'assessment.marks.enter', 'assessment.report.view',
    ];

    private School $school;
    private AcademicSession $session;
    private User $admin;
    private Staff $adminStaff;
    private User $teacher;
    private Staff $teacherStaff;

    private SchoolClass $class;
    private Section $section;
    private Subject $subject;

    protected function setUp(): void
    {
        foreach (['DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'backend-webx'] as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        parent::setUp();

        foreach (self::ALL_PERMS as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->school = School::query()->orderBy('id')->firstOrFail();
        $this->session = AcademicSession::where('school_id', $this->school->id)->where('is_current', true)->first()
            ?? AcademicSession::create([
                'school_id'  => $this->school->id,
                'name'       => 'Assess Test ' . uniqid(),
                'is_current' => true,
            ]);

        [$this->admin, $this->adminStaff] = $this->makeStaffUser('school_admin', self::ALL_PERMS);
        [$this->teacher, $this->teacherStaff] = $this->makeStaffUser('teacher', self::TEACHER_PERMS);

        // A class/section/subject the teacher is actually assigned to.
        $this->class = SchoolClass::create(['school_id' => $this->school->id, 'name' => 'Assess Class ' . uniqid()]);
        $this->section = Section::create(['school_id' => $this->school->id, 'school_class_id' => $this->class->id, 'name' => 'A']);
        $this->subject = Subject::create(['school_id' => $this->school->id, 'name' => 'Assess Maths ' . uniqid()]);

        // class_subject mapping (drives the cascade + audience rules).
        DB::table('class_subject')->insert([
            'school_class_id' => $this->class->id, 'subject_id' => $this->subject->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        // The teacher teaches this subject in this section.
        DB::table('section_subject_staff')->insert([
            'section_id' => $this->section->id, 'subject_id' => $this->subject->id, 'staff_id' => $this->teacherStaff->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    // ─────────────────────────── Fixtures ───────────────────────────

    private function makeStaffUser(string $role, array $permissions): array
    {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        $user = User::create([
            'name'      => ucfirst($role),
            'email'     => $role . '_' . uniqid() . '@assess.test',
            'password'  => bcrypt('password123'),
            'user_type' => $role,
            'school_id' => $this->school->id,
        ]);
        $user->assignRole($role);
        $user->givePermissionTo($permissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $staff = Staff::create([
            'school_id' => $this->school->id, 'user_id' => $user->id,
            'staff_id_card' => 'STF-' . strtoupper(uniqid()), 'designation' => 'Teacher',
            'department' => 'Academic', 'gender' => 'Male', 'phone' => '90000' . random_int(10000, 99999),
            'date_of_joining' => now()->subYear()->toDateString(), 'date_of_birth' => now()->subYears(30)->toDateString(),
            'status' => 'active',
        ]);

        return [$user, $staff];
    }

    private function makeStudent(string $roll, ?Section $section = null): Student
    {
        $section ??= $this->section;
        $student = Student::create([
            'school_id' => $this->school->id, 'admission_no' => 'ADM' . uniqid(), 'roll_no' => $roll,
            'first_name' => 'Stu' . $roll, 'last_name' => 'Test', 'gender' => 'Male',
            'date_of_birth' => '2014-05-01', 'father_name' => 'Mr S', 'father_phone' => '9876500011',
        ]);
        StudentSession::create([
            'school_id' => $this->school->id, 'student_id' => $student->id, 'academic_session_id' => $this->session->id,
            'school_class_id' => $section->school_class_id, 'section_id' => $section->id,
        ]);

        return $student;
    }

    private function makeAssessment(array $overrides = []): Assessment
    {
        $assessment = Assessment::create(array_merge([
            'school_id'           => $this->school->id,
            'academic_session_id' => $this->session->id,
            'title'               => 'Unit Test ' . uniqid(),
            'type'                => 'test',
            'subject_id'          => $this->subject->id,
            'school_class_id'     => $this->class->id,
            'section_id'          => $this->section->id,
            'total_marks'         => 20,
            'passing_marks'       => 8,
            'frequency'           => 'once',
            'created_by'          => $this->teacherStaff->id,
        ], $overrides));

        $assessment->occurrences()->create([
            'school_id'      => $this->school->id,
            'scheduled_date' => $overrides['scheduled_date'] ?? now()->toDateString(),
            'status'         => OccurrenceStatus::Scheduled->value,
        ]);

        return $assessment;
    }

    private function seedResult(AssessmentOccurrence $occ, Student $student, ?float $marks, string $attendance = 'present'): AssessmentResult
    {
        $result = new AssessmentResult([
            'assessment_occurrence_id' => $occ->id,
            'student_id'               => $student->id,
        ]);
        $result->school_id = $this->school->id;
        $result->marks_obtained = $attendance === 'absent' ? null : $marks;
        $result->max_marks = $occ->assessment->total_marks;
        $result->attendance_status = $attendance;
        $result->graded_by = $this->teacherStaff->id;
        $result->syncPercentage();
        $result->save();

        return $result;
    }

    private function api(User $user): self
    {
        Sanctum::actingAs($user, ['*']);

        return $this;
    }

    // ─────────────────────── Dashboard / browse ──────────────────────

    public function test_dashboard_returns_kpis_and_capabilities(): void
    {
        $this->makeAssessment();

        $res = $this->api($this->admin)->getJson('/api/v1/staff/assessments/dashboard');

        $res->assertOk()
            ->assertJsonStructure(['data' => ['stats' => ['assessments', 'sittings', 'published', 'avg_pct'], 'recent', 'can' => ['manage', 'enter', 'publish', 'report']]]);
        $this->assertTrue($res->json('data.can.publish'));
    }

    public function test_module_disabled_returns_module_disabled_shape(): void
    {
        // Flip the module off for this school (rolled back after the test).
        $this->school->forceFill(['disabled_modules' => ['assessment']])->save();

        $this->api($this->admin)->getJson('/api/v1/staff/assessments/dashboard')
            ->assertStatus(403)
            ->assertJson(['error' => 'module_disabled']);
    }

    public function test_index_filters_by_type_and_paginates(): void
    {
        $this->makeAssessment(['type' => 'quiz', 'title' => 'QZ ' . uniqid()]);
        $this->makeAssessment(['type' => 'test', 'title' => 'TS ' . uniqid()]);

        $res = $this->api($this->admin)->getJson('/api/v1/staff/assessments?type=quiz');
        $res->assertOk()->assertJsonStructure(['data', 'meta' => ['current_page', 'last_page', 'total']]);

        foreach ($res->json('data') as $row) {
            $this->assertSame('quiz', $row['type']);
        }
    }

    public function test_teacher_sees_only_their_own_assessments(): void
    {
        $mine = $this->makeAssessment(['created_by' => $this->teacherStaff->id, 'title' => 'MINE ' . uniqid()]);
        $other = $this->makeAssessment(['created_by' => $this->adminStaff->id, 'title' => 'OTHER ' . uniqid()]);

        $ids = collect($this->api($this->teacher)->getJson('/api/v1/staff/assessments')->json('data'))->pluck('id');

        $this->assertTrue($ids->contains($mine->id));
        $this->assertFalse($ids->contains($other->id));
    }

    // ───────────────────────── Auth / role gate ──────────────────────

    public function test_unauthenticated_request_is_rejected(): void
    {
        $this->getJson('/api/v1/staff/assessments/dashboard')->assertUnauthorized();
    }

    public function test_non_staff_user_is_blocked_by_role_gate(): void
    {
        $parent = User::create([
            'name' => 'Parent', 'email' => 'parent_' . uniqid() . '@assess.test',
            'password' => bcrypt('password123'), 'user_type' => 'parent', 'school_id' => $this->school->id,
        ]);

        $this->api($parent)->getJson('/api/v1/staff/assessments/dashboard')->assertStatus(403);
    }

    public function test_permission_gates_per_action(): void
    {
        // A bare viewer: dashboard only. Use a fresh empty role so the dev
        // `teacher` role's own assessment grants don't leak in.
        $emptyRole = 'assess_none_' . uniqid();
        Role::firstOrCreate(['name' => $emptyRole, 'guard_name' => 'web']);
        $viewer = User::create([
            'name' => 'Viewer', 'email' => 'viewer_' . uniqid() . '@assess.test',
            'password' => bcrypt('password123'), 'user_type' => 'teacher', 'school_id' => $this->school->id,
        ]);
        $viewer->assignRole($emptyRole);
        $viewer->givePermissionTo('assessment.dashboard.view');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $assessment = $this->makeAssessment(['created_by' => $this->adminStaff->id]);
        $occ = $assessment->occurrences()->first();

        // Sanity: the viewer CAN reach the dashboard (has that one permission).
        $this->api($viewer)->getJson('/api/v1/staff/assessments/dashboard')->assertOk();

        $this->api($viewer)->getJson('/api/v1/staff/assessments/form-options')->assertStatus(403);
        $this->api($viewer)->postJson('/api/v1/staff/assessments', [])->assertStatus(403);
        $this->api($viewer)->getJson("/api/v1/staff/assessments/reports/overview?class_id={$this->class->id}")->assertStatus(403);
        $this->api($viewer)->postJson("/api/v1/staff/assessments/occurrences/{$occ->id}/publish")->assertStatus(403);
    }

    // ─────────────────────────────── CRUD ────────────────────────────

    public function test_teacher_creates_assessment_and_first_sitting(): void
    {
        $payload = [
            'title' => 'Weekly Quiz', 'type' => 'quiz', 'subject_id' => $this->subject->id,
            'school_class_id' => $this->class->id, 'section_id' => $this->section->id,
            'total_marks' => 25, 'passing_marks' => 10, 'frequency' => 'weekly',
            'scheduled_date' => now()->toDateString(),
        ];

        $res = $this->api($this->teacher)->postJson('/api/v1/staff/assessments', $payload);
        $res->assertCreated()->assertJsonPath('data.title', 'Weekly Quiz');

        $id = $res->json('data.id');
        $assessment = Assessment::findOrFail($id);
        $this->assertSame($this->teacherStaff->id, (int) $assessment->created_by);
        $this->assertSame($this->session->id, (int) $assessment->academic_session_id);
        $this->assertSame(1, $assessment->occurrences()->count());
        $this->assertSame(OccurrenceStatus::Scheduled->value, $assessment->occurrences()->first()->status->value);
    }

    public function test_create_validation_rejects_bad_input(): void
    {
        $this->api($this->teacher)->postJson('/api/v1/staff/assessments', [
            'type' => 'not_a_type', 'frequency' => 'never',
            'subject_id' => $this->subject->id, 'school_class_id' => $this->class->id,
            'total_marks' => 0, 'passing_marks' => 999, 'scheduled_date' => 'nope',
        ])->assertStatus(422)->assertJsonValidationErrors(['title', 'type', 'frequency', 'total_marks', 'scheduled_date']);
    }

    public function test_teacher_audience_scope_is_enforced(): void
    {
        // A subject the teacher does NOT teach / isn't mapped to the class.
        $foreignSubject = Subject::create(['school_id' => $this->school->id, 'name' => 'Foreign ' . uniqid()]);

        $this->api($this->teacher)->postJson('/api/v1/staff/assessments', [
            'title' => 'X', 'type' => 'test', 'subject_id' => $foreignSubject->id,
            'school_class_id' => $this->class->id, 'total_marks' => 10, 'frequency' => 'once',
            'scheduled_date' => now()->toDateString(),
        ])->assertStatus(422)->assertJsonValidationErrors(['subject_id']);
    }

    public function test_show_returns_detail_with_sittings_and_can_flags(): void
    {
        $assessment = $this->makeAssessment();

        $this->api($this->teacher)->getJson("/api/v1/staff/assessments/{$assessment->id}")
            ->assertOk()
            ->assertJsonStructure(['data' => ['id', 'title', 'total_marks', 'can' => ['update', 'delete', 'locked'], 'occurrences']])
            ->assertJsonPath('data.can.update', true);
    }

    public function test_teacher_cannot_view_or_update_another_teachers_assessment(): void
    {
        $foreign = $this->makeAssessment(['created_by' => $this->adminStaff->id]);

        $this->api($this->teacher)->getJson("/api/v1/staff/assessments/{$foreign->id}")->assertStatus(403);
        $this->api($this->teacher)->putJson("/api/v1/staff/assessments/{$foreign->id}", [
            'title' => 'hijack', 'type' => 'test', 'subject_id' => $this->subject->id,
            'school_class_id' => $this->class->id, 'total_marks' => 10, 'frequency' => 'once',
        ])->assertStatus(403);
    }

    public function test_update_changes_fields(): void
    {
        $assessment = $this->makeAssessment(['title' => 'Old']);

        $this->api($this->teacher)->putJson("/api/v1/staff/assessments/{$assessment->id}", [
            'title' => 'New Title', 'type' => 'oral', 'subject_id' => $this->subject->id,
            'school_class_id' => $this->class->id, 'section_id' => $this->section->id,
            'total_marks' => 30, 'frequency' => 'monthly',
        ])->assertOk()->assertJsonPath('data.title', 'New Title');

        $this->assertSame('New Title', $assessment->fresh()->title);
        $this->assertSame(30.0, (float) $assessment->fresh()->total_marks);
    }

    public function test_audience_is_locked_once_marks_exist(): void
    {
        $assessment = $this->makeAssessment();
        $student = $this->makeStudent('1');
        $this->seedResult($assessment->occurrences()->first(), $student, 12);

        // Re-pointing the subject after marks exist is rejected.
        $otherSubject = Subject::create(['school_id' => $this->school->id, 'name' => 'Other ' . uniqid()]);
        DB::table('class_subject')->insert(['school_class_id' => $this->class->id, 'subject_id' => $otherSubject->id, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('section_subject_staff')->insert(['section_id' => $this->section->id, 'subject_id' => $otherSubject->id, 'staff_id' => $this->teacherStaff->id, 'created_at' => now(), 'updated_at' => now()]);

        $this->api($this->teacher)->putJson("/api/v1/staff/assessments/{$assessment->id}", [
            'title' => $assessment->title, 'type' => 'test', 'subject_id' => $otherSubject->id,
            'school_class_id' => $this->class->id, 'section_id' => $this->section->id,
            'total_marks' => 20, 'frequency' => 'once',
        ])->assertStatus(422)->assertJsonValidationErrors(['subject_id']);
    }

    public function test_delete_blocked_with_marks_but_allowed_without(): void
    {
        $withMarks = $this->makeAssessment();
        $student = $this->makeStudent('1');
        $this->seedResult($withMarks->occurrences()->first(), $student, 10);

        $this->api($this->teacher)->deleteJson("/api/v1/staff/assessments/{$withMarks->id}")->assertStatus(422);
        $this->assertDatabaseHas('assessments', ['id' => $withMarks->id, 'deleted_at' => null]);

        $clean = $this->makeAssessment();
        $this->api($this->teacher)->deleteJson("/api/v1/staff/assessments/{$clean->id}")->assertOk();
        $this->assertSoftDeleted('assessments', ['id' => $clean->id]);
    }

    // ─────────────────────── Form options / cascade ──────────────────

    public function test_form_options_and_class_cascade(): void
    {
        $this->api($this->teacher)->getJson('/api/v1/staff/assessments/form-options')
            ->assertOk()
            ->assertJsonStructure(['data' => ['types', 'frequencies', 'conducted_via', 'classes']]);

        $cascade = $this->api($this->teacher)->getJson("/api/v1/staff/assessments/options?class_id={$this->class->id}");
        $cascade->assertOk()->assertJsonStructure(['data' => ['subjects', 'sections']]);
        $this->assertContains($this->subject->id, collect($cascade->json('data.subjects'))->pluck('id')->all());
        $this->assertContains($this->section->id, collect($cascade->json('data.sections'))->pluck('id')->all());
    }

    // ───────────────────────────── Mark entry ────────────────────────

    public function test_grid_returns_roster_sorted_by_roll(): void
    {
        $assessment = $this->makeAssessment();
        $this->makeStudent('3');
        $this->makeStudent('1');
        $this->makeStudent('2');
        $occ = $assessment->occurrences()->first();

        $rolls = collect($this->api($this->teacher)->getJson("/api/v1/staff/assessments/occurrences/{$occ->id}/grid")
            ->assertOk()->json('data.students'))->pluck('roll_no')->all();

        $this->assertSame(['1', '2', '3'], $rolls);
    }

    public function test_autosave_mark_and_percentage(): void
    {
        $assessment = $this->makeAssessment(['total_marks' => 20]);
        $student = $this->makeStudent('1');
        $occ = $assessment->occurrences()->first();

        $this->api($this->teacher)->postJson("/api/v1/staff/assessments/occurrences/{$occ->id}/marks", [
            'student_id' => $student->id, 'marks_obtained' => 15, 'attendance' => 'present',
        ])->assertOk()->assertJsonPath('percentage', 75);

        $this->assertDatabaseHas('assessment_results', [
            'assessment_occurrence_id' => $occ->id, 'student_id' => $student->id,
            'marks_obtained' => 15, 'attendance_status' => 'present',
        ]);
    }

    public function test_mark_over_total_is_rejected(): void
    {
        $assessment = $this->makeAssessment(['total_marks' => 20]);
        $student = $this->makeStudent('1');
        $occ = $assessment->occurrences()->first();

        $this->api($this->teacher)->postJson("/api/v1/staff/assessments/occurrences/{$occ->id}/marks", [
            'student_id' => $student->id, 'marks_obtained' => 25, 'attendance' => 'present',
        ])->assertStatus(422);
    }

    public function test_absent_nulls_the_mark(): void
    {
        $assessment = $this->makeAssessment();
        $student = $this->makeStudent('1');
        $occ = $assessment->occurrences()->first();

        $this->api($this->teacher)->postJson("/api/v1/staff/assessments/occurrences/{$occ->id}/marks", [
            'student_id' => $student->id, 'marks_obtained' => 10, 'attendance' => 'absent',
        ])->assertOk();

        $this->assertDatabaseHas('assessment_results', [
            'assessment_occurrence_id' => $occ->id, 'student_id' => $student->id,
            'marks_obtained' => null, 'attendance_status' => 'absent',
        ]);
    }

    public function test_bulk_mark_all_absent_and_zero_blanks(): void
    {
        $assessment = $this->makeAssessment();
        $s1 = $this->makeStudent('1');
        $s2 = $this->makeStudent('2');
        $occ = $assessment->occurrences()->first();

        // Give s1 a real mark first.
        $this->seedResult($occ, $s1, 12);

        // zero_blanks only fills the blank (s2), leaving s1 untouched.
        $this->api($this->teacher)->postJson("/api/v1/staff/assessments/occurrences/{$occ->id}/bulk", ['action' => 'zero_blanks'])->assertOk();
        $this->assertSame(12.0, (float) AssessmentResult::where('assessment_occurrence_id', $occ->id)->where('student_id', $s1->id)->value('marks_obtained'));
        $this->assertSame(0.0, (float) AssessmentResult::where('assessment_occurrence_id', $occ->id)->where('student_id', $s2->id)->value('marks_obtained'));

        // mark_all_absent overrides everyone.
        $this->api($this->teacher)->postJson("/api/v1/staff/assessments/occurrences/{$occ->id}/bulk", ['action' => 'mark_all_absent'])->assertOk();
        $this->assertSame(2, AssessmentResult::where('assessment_occurrence_id', $occ->id)->where('attendance_status', 'absent')->count());
    }

    public function test_locked_sitting_rejects_mark_edits(): void
    {
        $assessment = $this->makeAssessment();
        $student = $this->makeStudent('1');
        $occ = $assessment->occurrences()->first();
        $occ->update(['status' => OccurrenceStatus::Published->value, 'published_at' => now()]);

        // Policy denies enterMarks on a locked sitting → 403 before the 423 guard.
        $this->api($this->teacher)->postJson("/api/v1/staff/assessments/occurrences/{$occ->id}/marks", [
            'student_id' => $student->id, 'marks_obtained' => 5, 'attendance' => 'present',
        ])->assertStatus(403);
    }

    // ────────────────────────── Publish / reopen ─────────────────────

    public function test_publish_locks_sitting_and_fires_event(): void
    {
        Event::fake([OccurrencePublished::class]);
        $assessment = $this->makeAssessment();
        $occ = $assessment->occurrences()->first();

        $this->api($this->admin)->postJson("/api/v1/staff/assessments/occurrences/{$occ->id}/publish")->assertOk();

        $occ->refresh();
        $this->assertSame(OccurrenceStatus::Published->value, $occ->status->value);
        $this->assertNotNull($occ->published_at);
        Event::assertDispatched(OccurrencePublished::class);
    }

    public function test_teacher_cannot_publish(): void
    {
        $assessment = $this->makeAssessment();
        $occ = $assessment->occurrences()->first();

        $this->api($this->teacher)->postJson("/api/v1/staff/assessments/occurrences/{$occ->id}/publish")->assertStatus(403);
        $this->assertNotSame(OccurrenceStatus::Published->value, $occ->fresh()->status->value);
    }

    public function test_reopen_unlocks_sitting(): void
    {
        $assessment = $this->makeAssessment();
        $occ = $assessment->occurrences()->first();
        $occ->update(['status' => OccurrenceStatus::Published->value, 'published_at' => now()]);

        $this->api($this->admin)->postJson("/api/v1/staff/assessments/occurrences/{$occ->id}/reopen")->assertOk();
        $this->assertSame(OccurrenceStatus::Grading->value, $occ->fresh()->status->value);
        $this->assertNull($occ->fresh()->published_at);
    }

    public function test_publishing_recurring_assessment_schedules_next_sitting(): void
    {
        Notification::fake();
        $assessment = $this->makeAssessment(['frequency' => Frequency::Weekly->value, 'scheduled_date' => '2026-03-02']);
        $occ = $assessment->occurrences()->first();

        $this->assertSame(1, $assessment->occurrences()->count());
        $this->api($this->admin)->postJson("/api/v1/staff/assessments/occurrences/{$occ->id}/publish")->assertOk();

        // The GenerateNextOccurrence listener rolls a weekly sitting forward 7 days.
        $this->assertSame(2, $assessment->occurrences()->count());
        $this->assertNotNull($assessment->occurrences()->whereDate('scheduled_date', '2026-03-09')->first());
    }

    public function test_marksheet_pdf_streams(): void
    {
        $assessment = $this->makeAssessment();
        $this->makeStudent('1');
        $occ = $assessment->occurrences()->first();

        $res = $this->api($this->teacher)->get("/api/v1/staff/assessments/occurrences/{$occ->id}/marksheet");
        $res->assertOk();
        $this->assertSame('application/pdf', $res->headers->get('content-type'));
    }

    // ───────────────────────────── Reports ───────────────────────────

    public function test_overview_report_summarises_sittings(): void
    {
        $assessment = $this->makeAssessment(['total_marks' => 20]);
        $occ = $assessment->occurrences()->first();
        $this->seedResult($occ, $this->makeStudent('1'), 10); // 50%
        $this->seedResult($occ, $this->makeStudent('2'), 20); // 100%

        $res = $this->api($this->teacher)->getJson("/api/v1/staff/assessments/reports/overview?class_id={$this->class->id}");
        $res->assertOk()->assertJsonStructure(['data' => ['sittings', 'subject_comparison', 'summary', 'students']]);
        $this->assertEquals(75.0, $res->json('data.summary.class_avg'));
    }

    public function test_ranking_overall_uses_competition_ranking(): void
    {
        $assessment = $this->makeAssessment(['total_marks' => 20]);
        $occ = $assessment->occurrences()->first();
        $top1 = $this->makeStudent('1');
        $top2 = $this->makeStudent('2');
        $low = $this->makeStudent('3');
        $this->seedResult($occ, $top1, 20); // 100%
        $this->seedResult($occ, $top2, 20); // 100% (tie)
        $this->seedResult($occ, $low, 10);  // 50%

        $res = $this->api($this->teacher)->getJson("/api/v1/staff/assessments/reports/ranking?class_id={$this->class->id}");
        $ranked = collect($res->assertOk()->json('data.result.ranked'));

        // Two firsts, then rank 3 (standard competition ranking 1,1,3).
        $this->assertSame([1, 1, 3], $ranked->pluck('rank')->all());
        $this->assertEquals(50.0, $ranked->last()['percentage']);
    }

    public function test_student_progress_report(): void
    {
        $assessment = $this->makeAssessment(['total_marks' => 20]);
        $student = $this->makeStudent('1');
        $this->seedResult($assessment->occurrences()->first(), $student, 16); // 80%

        $res = $this->api($this->teacher)->getJson("/api/v1/staff/assessments/reports/student?class_id={$this->class->id}&student_id={$student->id}");
        $res->assertOk()->assertJsonPath('data.student.id', $student->id);
        $this->assertEquals(80.0, $res->json('data.report.summary.avg_pct'));
    }

    public function test_exports_require_class_and_stream(): void
    {
        $assessment = $this->makeAssessment();
        $this->seedResult($assessment->occurrences()->first(), $this->makeStudent('1'), 10);

        // Guard: no class → 400.
        $this->api($this->teacher)->get('/api/v1/staff/assessments/reports/export/pdf')->assertStatus(400);

        $pdf = $this->api($this->teacher)->get("/api/v1/staff/assessments/reports/export/pdf?class_id={$this->class->id}");
        $pdf->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('content-type'));

        $csv = $this->api($this->teacher)->get("/api/v1/staff/assessments/reports/export/csv?class_id={$this->class->id}");
        $csv->assertOk();
        $this->assertStringContainsString('text/csv', $csv->headers->get('content-type'));
    }

    // ─────────────────────── Analytics / generator ───────────────────

    public function test_analytics_normalises_across_different_totals(): void
    {
        // Same student, two assessments with different totals — analytics works
        // in percentage so 8/10 and 16/20 both read as 80%.
        $a1 = $this->makeAssessment(['total_marks' => 10, 'scheduled_date' => '2026-04-01']);
        $a2 = $this->makeAssessment(['total_marks' => 20, 'scheduled_date' => '2026-04-08']);
        $student = $this->makeStudent('1');
        $this->seedResult($a1->occurrences()->first(), $student, 8);
        $this->seedResult($a2->occurrences()->first(), $student, 16);

        $res = $this->api($this->teacher)->getJson("/api/v1/staff/assessments/reports/student?class_id={$this->class->id}&student_id={$student->id}");
        $this->assertEquals(80.0, $res->json('data.report.summary.avg_pct'));
        $this->assertEquals(80.0, $res->json('data.report.summary.best_pct'));
    }

    public function test_generator_is_idempotent(): void
    {
        // Authenticate so BelongsToSchool can stamp school_id on the generated
        // sitting (in production this always runs inside the publish request).
        $this->actingAs($this->admin);

        $assessment = $this->makeAssessment(['frequency' => Frequency::Weekly->value, 'scheduled_date' => '2026-05-04']);
        $occ = $assessment->occurrences()->first();
        $generator = app(\App\Services\Assessment\OccurrenceGenerator::class);

        $generator->generateNextFor($occ);
        $generator->generateNextFor($occ); // second call must not duplicate

        $this->assertSame(2, $assessment->occurrences()->count());
    }

    public function test_generator_does_not_recur_for_one_off(): void
    {
        $assessment = $this->makeAssessment(['frequency' => Frequency::Once->value]);
        $occ = $assessment->occurrences()->first();

        app(\App\Services\Assessment\OccurrenceGenerator::class)->generateNextFor($occ);

        $this->assertSame(1, $assessment->occurrences()->count());
    }

    // ────────────────────────────── Stress ───────────────────────────

    public function test_stress_large_class_marks_and_ranking(): void
    {
        $assessment = $this->makeAssessment(['total_marks' => 50]);
        $occ = $assessment->occurrences()->first();

        $count = 45;
        $students = [];
        for ($i = 1; $i <= $count; $i++) {
            $students[] = $this->makeStudent((string) $i);
        }

        // Autosave a distinct mark for each student through the API.
        foreach ($students as $idx => $student) {
            $marks = ($idx % 50) + 1; // 1..45, all ≤ 50
            $this->api($this->teacher)->postJson("/api/v1/staff/assessments/occurrences/{$occ->id}/marks", [
                'student_id' => $student->id, 'marks_obtained' => $marks, 'attendance' => 'present',
            ])->assertOk();
        }

        // Every row persisted, and the grid returns the full roster.
        $this->assertSame($count, AssessmentResult::where('assessment_occurrence_id', $occ->id)->count());
        $grid = $this->api($this->teacher)->getJson("/api/v1/staff/assessments/occurrences/{$occ->id}/grid");
        $this->assertCount($count, $grid->json('data.students'));

        // Ranking stays internally consistent: descending %, ranks start at 1.
        $ranked = collect($this->api($this->teacher)
            ->getJson("/api/v1/staff/assessments/reports/ranking?class_id={$this->class->id}")
            ->json('data.result.ranked'));
        $this->assertSame($count, $ranked->count());
        $this->assertSame(1, $ranked->first()['rank']);
        $pcts = $ranked->pluck('percentage')->all();
        $sorted = $pcts;
        rsort($sorted);
        $this->assertSame($sorted, $pcts, 'Ranked list must be sorted by percentage descending');
    }
}
