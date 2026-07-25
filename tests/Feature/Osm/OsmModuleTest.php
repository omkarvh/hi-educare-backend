<?php

namespace Tests\Feature\Osm;

use App\Models\AcademicSession;
use App\Models\OsmAnswerSheet;
use App\Models\OsmMark;
use App\Models\OsmQuestion;
use App\Models\OsmSession;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentSession;
use App\Models\Subject;
use App\Models\User;
use App\Services\Osm\AnswerSheetService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Digital Evaluation (OSM) module — robustness & feature coverage.
 *
 * Runs against the dev MySQL database (`backend-webx`) inside a rolled-back
 * transaction, mirroring {@see \Tests\Feature\Ptm\PtmMeetingTest}.
 */
class OsmModuleTest extends TestCase
{
    use DatabaseTransactions;

    private const PERMISSIONS = [
        'osm.dashboard.view', 'osm.session.manage', 'osm.upload.manage',
        'osm.evaluate.manage', 'osm.moderate.manage', 'osm.report.view',
    ];

    private School $school;
    private User $admin;
    private User $teacher;
    private AcademicSession $academicSession;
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

        foreach (self::PERMISSIONS as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->school = School::query()->orderBy('id')->firstOrFail();
        $this->admin = $this->makeUser('school_admin', self::PERMISSIONS);
        $this->teacher = $this->makeUser('teacher', ['osm.dashboard.view', 'osm.evaluate.manage']);

        $this->academicSession = AcademicSession::where('school_id', $this->school->id)->where('is_current', true)->first()
            ?? AcademicSession::create([
                'school_id'  => $this->school->id,
                'name'       => 'OSM Test ' . uniqid(),
                'is_current' => true,
            ]);
        $this->class = SchoolClass::create(['school_id' => $this->school->id, 'name' => 'OSM Class ' . uniqid()]);
        $this->section = Section::create([
            'school_id' => $this->school->id, 'school_class_id' => $this->class->id, 'name' => 'A',
        ]);
        $this->subject = Subject::create(['school_id' => $this->school->id, 'name' => 'OSM English ' . uniqid()]);
    }

    private function makeUser(string $role, array $permissions): User
    {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        $user = User::create([
            'name'      => ucfirst($role),
            'email'     => $role . '_' . uniqid() . '@osm.test',
            'password'  => bcrypt('password123'),
            'user_type' => $role,
            'school_id' => $this->school->id,
        ]);
        $user->assignRole($role);
        $user->givePermissionTo($permissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }

    private function makeSession(array $overrides = []): OsmSession
    {
        return OsmSession::create(array_merge([
            'school_id'           => $this->school->id,
            'academic_session_id' => $this->academicSession->id,
            'school_class_id'     => $this->class->id,
            'section_id'          => $this->section->id,
            'subject_id'          => $this->subject->id,
            'title'               => 'OSM Session ' . uniqid(),
            'total_marks'         => 0,
            'status'              => 'ready',
            'allow_annotations'   => true,
            'created_by'          => $this->admin->id,
        ], $overrides));
    }

    private function makeStudent(string $roll, bool $enroll = true): Student
    {
        $student = Student::create([
            'school_id'     => $this->school->id,
            'admission_no'  => 'ADM' . uniqid(),
            'roll_no'       => $roll,
            'first_name'    => 'Stu' . $roll,
            'gender'        => 'Male',
            'date_of_birth' => '2013-01-01',
            'father_name'   => 'Mr X',
            'father_phone'  => '9000000000',
        ]);
        if ($enroll) {
            StudentSession::create([
                'school_id'           => $this->school->id,
                'student_id'          => $student->id,
                'academic_session_id' => $this->academicSession->id,
                'school_class_id'     => $this->class->id,
                'section_id'          => $this->section->id,
            ]);
        }

        return $student;
    }

    private function makeQuestion(OsmSession $session, string $number, float $max, bool $compulsory = true): OsmQuestion
    {
        return OsmQuestion::create([
            'school_id'       => $this->school->id,
            'osm_session_id'  => $session->id,
            'question_number' => $number,
            'max_marks'       => $max,
            'is_compulsory'   => $compulsory,
            'sort_order'      => 1,
        ]);
    }

    // ------------------------------------------------------------------

    public function test_dashboard_renders_with_analytics(): void
    {
        // Seed a finalized sheet so the analytics queries (avg score, trend,
        // evaluator leaderboard, status doughnut) all have data to crunch.
        $session = $this->makeSession(['total_marks' => 20]);
        $this->makeQuestion($session, '1', 20);
        $student = $this->makeStudent('1');
        OsmAnswerSheet::create([
            'school_id' => $this->school->id, 'osm_session_id' => $session->id,
            'academic_session_id' => $this->academicSession->id, 'student_id' => $student->id,
            'code' => 'CODE' . uniqid(), 'status' => 'finalized',
            'total_score' => 16, 'evaluated_at' => now(), 'evaluation_time_seconds' => 300,
        ]);

        $this->actingAs($this->admin)->get(route('school.osm.dashboard'))
            ->assertOk()
            ->assertSee('Evaluation activity')
            ->assertSee('Papers by status')
            ->assertSee('All sessions');
    }

    public function test_dashboard_table_filters_by_status(): void
    {
        $a = $this->makeSession(['title' => 'Keep Me', 'status' => 'evaluating']);
        $b = $this->makeSession(['title' => 'Hide Me', 'status' => 'completed']);

        $this->actingAs($this->admin)->get(route('school.osm.dashboard', ['status' => 'evaluating']))
            ->assertOk()
            ->assertSee('Keep Me')
            ->assertDontSee('Hide Me');
    }

    public function test_admin_sees_sessions_teacher_is_gated(): void
    {
        $this->actingAs($this->admin)->get(route('school.osm.sessions.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('school.osm.sessions.create'))->assertOk();

        // Teacher lacks osm.session.manage → blocked by CheckPermission middleware.
        $this->actingAs($this->teacher)->get(route('school.osm.sessions.index'))->assertForbidden();
        $this->actingAs($this->teacher)->get(route('school.osm.sessions.create'))->assertForbidden();
    }

    public function test_configure_questions_stores_rich_text_and_strips_scripts(): void
    {
        $session = $this->makeSession();

        $html = '<p><b>Solve</b> x<sup>2</sup>=4</p><script>alert(1)</script>';
        $this->actingAs($this->admin)->post(route('school.osm.sessions.questions', $session), [
            'questions' => [
                ['question_number' => '1', 'question_label' => 'Algebra', 'question_text' => $html, 'max_marks' => 10, 'is_compulsory' => 1],
            ],
        ])->assertRedirect();

        $q = $session->questions()->first();
        $this->assertNotNull($q);
        $this->assertStringContainsString('<sup>', $q->question_text);
        $this->assertStringNotContainsString('<script', $q->question_text);
        $this->assertEquals(10.0, $session->fresh()->total_marks);
    }

    /** The headline robustness guarantee: editing the paper must not wipe marks. */
    public function test_editing_question_paper_preserves_existing_marks(): void
    {
        $session = $this->makeSession();
        $q = $this->makeQuestion($session, '1', 10);
        $student = $this->makeStudent('1');
        $sheet = OsmAnswerSheet::create([
            'school_id' => $this->school->id, 'osm_session_id' => $session->id,
            'academic_session_id' => $this->academicSession->id, 'student_id' => $student->id,
            'code' => 'CODE' . uniqid(), 'status' => 'evaluating',
        ]);
        $mark = OsmMark::create([
            'school_id' => $this->school->id, 'osm_answer_sheet_id' => $sheet->id,
            'osm_question_id' => $q->id, 'marks_awarded' => 7,
        ]);

        // Edit the SAME question (carry its id) — change label & marks.
        $this->actingAs($this->admin)->post(route('school.osm.sessions.questions', $session), [
            'questions' => [
                ['id' => $q->id, 'question_number' => '1', 'question_label' => 'Edited', 'max_marks' => 12, 'is_compulsory' => 1],
            ],
        ])->assertRedirect();

        // Same question row, same mark — nothing destroyed.
        $this->assertDatabaseHas('osm_marks', ['id' => $mark->id, 'marks_awarded' => 7.0]);
        $this->assertEquals(1, $session->questions()->count());
        $this->assertEquals('Edited', $q->fresh()->question_label);
    }

    public function test_removing_a_marked_question_is_refused(): void
    {
        $session = $this->makeSession();
        $q = $this->makeQuestion($session, '1', 10);
        $student = $this->makeStudent('1');
        $sheet = OsmAnswerSheet::create([
            'school_id' => $this->school->id, 'osm_session_id' => $session->id,
            'academic_session_id' => $this->academicSession->id, 'student_id' => $student->id,
            'code' => 'CODE' . uniqid(), 'status' => 'evaluating',
        ]);
        OsmMark::create([
            'school_id' => $this->school->id, 'osm_answer_sheet_id' => $sheet->id,
            'osm_question_id' => $q->id, 'marks_awarded' => 5,
        ]);

        // Submit a paper that DROPS the marked question (replace with a new one).
        $this->actingAs($this->admin)->post(route('school.osm.sessions.questions', $session), [
            'questions' => [
                ['question_number' => '2', 'max_marks' => 10, 'is_compulsory' => 1],
            ],
        ])->assertSessionHas('error');

        // The original marked question and its mark survive untouched.
        $this->assertDatabaseHas('osm_questions', ['id' => $q->id]);
        $this->assertDatabaseHas('osm_marks', ['osm_question_id' => $q->id, 'marks_awarded' => 5.0]);
    }

    public function test_bulk_upload_maps_files_privately_and_reports_skips(): void
    {
        Storage::fake('local');
        $session = $this->makeSession();
        $s1 = $this->makeStudent('1');
        $f1 = UploadedFile::fake()->image('roll1.jpg');
        $f2 = UploadedFile::fake()->image('orphan.jpg');

        // f1 → s1; f2 → no student (blank) → must be skipped & reported, not silently dropped.
        $this->actingAs($this->admin)->post(route('school.osm.sessions.upload-sheets', $session), [
            'files'       => [$f1, $f2],
            'student_ids' => [$s1->id, ''],
        ])->assertRedirect();

        $sheet = $session->answerSheets()->where('student_id', $s1->id)->first();
        $this->assertNotNull($sheet, 'matched sheet should be created');
        $this->assertEquals(1, $session->answerSheets()->count(), 'orphan file must not create a sheet');
        // Stored on the PRIVATE local disk under osm/…, never the public disk.
        $this->assertStringStartsWith("osm/{$this->school->id}/{$session->id}", $sheet->file_path);
        Storage::disk(AnswerSheetService::DISK)->assertExists($sheet->file_path);
    }

    public function test_bulk_upload_rejects_unenrolled_student(): void
    {
        Storage::fake('local');
        $session = $this->makeSession();
        $outsider = $this->makeStudent('99', enroll: false); // in school, NOT in this class

        $result = app(AnswerSheetService::class)->bulkUpload(
            $session,
            [UploadedFile::fake()->image('x.jpg')],
            [$outsider->id]
        );

        $this->assertSame(0, $result['created']);
        $this->assertSame(1, $result['skipped']);
        $this->assertEquals(0, $session->answerSheets()->count());
    }

    public function test_save_mark_clamps_to_max_and_finish_sums_score(): void
    {
        $session = $this->makeSession();
        $q1 = $this->makeQuestion($session, '1', 10);
        $q2 = $this->makeQuestion($session, '2', 10);
        $session->update(['total_marks' => 20]);
        $student = $this->makeStudent('1');
        $sheet = OsmAnswerSheet::create([
            'school_id' => $this->school->id, 'osm_session_id' => $session->id,
            'academic_session_id' => $this->academicSession->id, 'student_id' => $student->id,
            'code' => 'CODE' . uniqid(), 'status' => 'assigned',
        ]);

        // Over-max is clamped to the question max.
        $resp = $this->actingAs($this->admin)->post(route('school.osm.evaluate.save-mark', $sheet), [
            'osm_question_id' => $q1->id, 'marks_awarded' => 999,
        ])->assertOk();
        $this->assertEquals(10.0, $resp->json('awarded'));

        $this->actingAs($this->admin)->post(route('school.osm.evaluate.save-mark', $sheet), [
            'osm_question_id' => $q2->id, 'marks_awarded' => 6,
        ])->assertOk();

        $this->actingAs($this->admin)->post(route('school.osm.evaluate.finish', $sheet), ['elapsed_seconds' => 30]);

        $sheet->refresh();
        $this->assertSame('evaluated', $sheet->status);
        $this->assertEquals(16.0, $sheet->total_score);
    }

    public function test_finish_blocked_when_compulsory_unmarked(): void
    {
        $session = $this->makeSession();
        $this->makeQuestion($session, '1', 10, compulsory: true);
        $student = $this->makeStudent('1');
        $sheet = OsmAnswerSheet::create([
            'school_id' => $this->school->id, 'osm_session_id' => $session->id,
            'academic_session_id' => $this->academicSession->id, 'student_id' => $student->id,
            'code' => 'CODE' . uniqid(), 'status' => 'evaluating',
        ]);

        $this->actingAs($this->admin)->post(route('school.osm.evaluate.finish', $sheet))
            ->assertSessionHas('error');
        $this->assertNull($sheet->fresh()->evaluated_at);
        $this->assertNotSame('evaluated', $sheet->fresh()->status);
    }

    public function test_pen_annotation_saves_and_loads(): void
    {
        $session = $this->makeSession(['allow_annotations' => true]);
        $student = $this->makeStudent('1');
        $sheet = OsmAnswerSheet::create([
            'school_id' => $this->school->id, 'osm_session_id' => $session->id,
            'academic_session_id' => $this->academicSession->id, 'student_id' => $student->id,
            'code' => 'CODE' . uniqid(), 'status' => 'evaluating',
            'file_mime' => 'application/pdf', 'page_count' => 1,
        ]);

        $payload = ['page_number' => 1, 'annotations' => [[
            'type' => 'pen',
            'data' => ['path' => [['M', 0.1, 0.1], ['L', 0.5, 0.5]], 'color' => '#e11d48', 'strokeWidthPct' => 0.004],
            'osm_question_id' => null,
        ]]];

        $this->actingAs($this->admin)
            ->postJson(route('school.osm.evaluate.save-annotations', $sheet), $payload)
            ->assertOk()->assertJson(['ok' => true]);

        $this->assertDatabaseHas('osm_annotations', ['type' => 'pen']);

        $this->actingAs($this->admin)
            ->getJson(route('school.osm.evaluate.annotations', $sheet) . '?page=1')
            ->assertOk()->assertJsonFragment(['type' => 'pen']);
    }

    public function test_finalized_paper_is_locked_for_marking(): void
    {
        $session = $this->makeSession();
        $q = $this->makeQuestion($session, '1', 10);
        $student = $this->makeStudent('1');
        $sheet = OsmAnswerSheet::create([
            'school_id' => $this->school->id, 'osm_session_id' => $session->id,
            'academic_session_id' => $this->academicSession->id, 'student_id' => $student->id,
            'code' => 'CODE' . uniqid(), 'status' => 'finalized', 'total_score' => 8,
        ]);

        $this->actingAs($this->admin)->post(route('school.osm.evaluate.save-mark', $sheet), [
            'osm_question_id' => $q->id, 'marks_awarded' => 3,
        ])->assertStatus(422);

        $this->assertEquals(0, $sheet->marks()->count());
    }
}
