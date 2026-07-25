<?php

namespace Tests\Feature\StudyCenter;

use App\Http\Controllers\School\StudyCenter\ClassworkController;
use App\Models\Classwork;
use App\Models\SchoolClass;
use App\Models\Staff;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Timetable\TimetableTestCase;

/**
 * Role-based access control for the web Classwork / Logbook module:
 * school admins keep full rights; class teachers are limited to their allotted
 * classes/sections and may only manage their own entries. Also covers the
 * tenant-scoped foreign-key validation.
 */
class ClassworkRoleScopeTest extends TimetableTestCase
{
    private function ctrl(): ClassworkController
    {
        return new ClassworkController();
    }

    private function reqAs($user, array $data, string $method = 'POST'): Request
    {
        $this->actingAs($user);
        $r = Request::create('/', $method, $data);
        $r->setUserResolver(fn () => $user);
        return $r;
    }

    /** Make a teacher the coordinator of a class so it is part of their allotment. */
    private function allotClassTo(SchoolClass $class, Staff $teacher): void
    {
        $class->update(['coordinator_id' => $teacher->id]);
    }

    private function makeEntry(SchoolClass $class, $section, $subject, Staff $staff, string $topic = 'T'): Classwork
    {
        return Classwork::create([
            'school_id' => $this->school->id,
            'school_class_id' => $class->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'staff_id' => $staff->id,
            'type' => 'classwork',
            'date' => now()->toDateString(),
            'topic' => $topic,
            'content' => '...',
            'attachments' => [],
        ]);
    }

    private function payload(SchoolClass $class, $section, $subject, array $overrides = []): array
    {
        return array_merge([
            'school_class_id' => $class->id,
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'type' => 'classwork',
            'date' => now()->toDateString(),
            'topic' => 'Entry ' . uniqid(),
            'content' => 'body',
        ], $overrides);
    }

    public function test_admin_getData_sees_all_teachers_entries(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $subject = $this->makeSubject($class, 'Maths');
        $t1 = $this->makeTeacher();
        $t2 = $this->makeTeacher();
        $this->makeEntry($class, $section, $subject, $t1, 'A1');
        $this->makeEntry($class, $section, $subject, $t2, 'B1');

        $rows = $this->ctrl()->getData($this->reqAs($this->admin, ['class_id' => $class->id], 'GET'))->getData(true)['data'];
        $topics = collect($rows)->pluck('topic')->all();
        $this->assertContains('A1', $topics);
        $this->assertContains('B1', $topics);
    }

    public function test_teacher_getData_sees_only_own_entries(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $subject = $this->makeSubject($class, 'Maths');
        $mine = $this->makeTeacher();
        $other = $this->makeTeacher();
        $this->makeEntry($class, $section, $subject, $mine, 'MINE');
        $this->makeEntry($class, $section, $subject, $other, 'OTHER');

        $rows = $this->ctrl()->getData($this->reqAs($mine->user, [], 'GET'))->getData(true)['data'];
        $topics = collect($rows)->pluck('topic')->all();
        $this->assertContains('MINE', $topics);
        $this->assertNotContains('OTHER', $topics, 'Teacher must not see other teachers entries');
    }

    public function test_teacher_store_forces_own_staff_id(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $subject = $this->makeSubject($class, 'Maths');
        $teacher = $this->makeTeacher();
        $someoneElse = $this->makeTeacher();
        $this->allotClassTo($class, $teacher);

        // Teacher tries to attribute the entry to another teacher — must be overridden.
        $this->ctrl()->store($this->reqAs($teacher->user, $this->payload($class, $section, $subject, [
            'staff_id' => $someoneElse->id, 'topic' => 'FORCED',
        ])));

        $row = Classwork::where('topic', 'FORCED')->first();
        $this->assertNotNull($row);
        $this->assertSame($teacher->id, (int) $row->staff_id, 'staff_id must be forced to the logged-in teacher');
    }

    public function test_teacher_cannot_store_for_unallotted_class(): void
    {
        $class = $this->makeClass();           // NOT coordinated by the teacher
        $section = $this->makeSection($class);
        $subject = $this->makeSubject($class, 'Maths');
        $teacher = $this->makeTeacher();        // no allotment

        $this->ctrl()->store($this->reqAs($teacher->user, $this->payload($class, $section, $subject, ['topic' => 'NOPE'])));

        $this->assertDatabaseMissing('classworks', ['topic' => 'NOPE']);
        $this->assertStringContainsString('assigned to you', session('error'));
    }

    public function test_teacher_can_store_for_allotted_class(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $subject = $this->makeSubject($class, 'Maths');
        $teacher = $this->makeTeacher();
        $this->allotClassTo($class, $teacher);

        $this->ctrl()->store($this->reqAs($teacher->user, $this->payload($class, $section, $subject, ['topic' => 'ALLOWED'])));

        $this->assertDatabaseHas('classworks', ['topic' => 'ALLOWED', 'staff_id' => $teacher->id]);
    }

    public function test_teacher_cannot_edit_another_teachers_entry(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $subject = $this->makeSubject($class, 'Maths');
        $owner = $this->makeTeacher();
        $intruder = $this->makeTeacher();
        $entry = $this->makeEntry($class, $section, $subject, $owner, 'OWNED');

        $this->actingAs($intruder->user);
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $this->ctrl()->edit($entry);
    }

    public function test_teacher_cannot_destroy_another_teachers_entry(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $subject = $this->makeSubject($class, 'Maths');
        $owner = $this->makeTeacher();
        $intruder = $this->makeTeacher();
        $entry = $this->makeEntry($class, $section, $subject, $owner, 'KEEP');

        $this->actingAs($intruder->user);
        try {
            $this->ctrl()->destroy($entry);
            $this->fail('Expected a 403 when deleting another teacher\'s entry');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
        $this->assertDatabaseHas('classworks', ['id' => $entry->id]);
    }

    public function test_admin_can_edit_any_entry(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $subject = $this->makeSubject($class, 'Maths');
        $teacher = $this->makeTeacher();
        $entry = $this->makeEntry($class, $section, $subject, $teacher, 'ADMIN_EDIT');

        $this->actingAs($this->admin);
        $view = $this->ctrl()->edit($entry); // should not throw
        $this->assertNotNull($view);
    }

    public function test_cross_tenant_class_id_is_rejected(): void
    {
        // A class belonging to ANOTHER school. Inserted via the query builder to bypass the
        // BelongsToSchool auto-fill (which would otherwise stamp the current school's id).
        $school2 = \App\Models\School::create(['name' => 'Other School ' . uniqid(), 'email' => 'o' . uniqid() . '@x.test']);
        $foreignClassId = \Illuminate\Support\Facades\DB::table('school_classes')->insertGetId([
            'school_id' => $school2->id, 'name' => 'Foreign Class', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $subject = $this->makeSubject($class, 'Maths');

        // Admin posts another school's class id — must fail tenant-scoped validation.
        $this->expectException(ValidationException::class);
        $this->ctrl()->store($this->reqAs($this->admin, $this->payload($class, $section, $subject, [
            'school_class_id' => $foreignClassId,
            'staff_id' => $this->makeTeacher()->id,
        ])));
    }
}
