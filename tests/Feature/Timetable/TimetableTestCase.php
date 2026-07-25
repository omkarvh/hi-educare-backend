<?php

namespace Tests\Feature\Timetable;

use App\Models\AcademicSession;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Staff;
use App\Models\Student;
use App\Models\StudentSession;
use App\Models\Subject;
use App\Models\TimeSlot;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Shared scaffolding for the Timetable module feature tests (Phases 1–4).
 *
 * Runs against the dev MySQL database (`backend-webx`) inside a rolled-back
 * transaction — nothing persists. Mirrors the override used by
 * {@see \Tests\Feature\InventoryModuleTest} and {@see \Tests\Feature\Hr\HrTestCase}.
 *
 * Every fixture is created fresh so the tests do not depend on seed state.
 */
abstract class TimetableTestCase extends TestCase
{
    use DatabaseTransactions;

    protected School $school;
    protected User $admin;
    protected int $sessionId;

    protected function setUp(): void
    {
        foreach (['DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'backend-webx'] as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        parent::setUp();

        $this->school = School::query()->orderBy('id')->firstOrFail();
        $this->admin = $this->makeUser('school_admin', 'tt_admin');
        $this->actingAs($this->admin);
        $this->sessionId = $this->resolveSessionId();
    }

    // ----------------- request helper -----------------

    protected function req(array $data, string $method = 'POST'): Request
    {
        $r = Request::create('/', $method, $data);
        $r->setUserResolver(fn () => $this->admin);
        return $r;
    }

    // ----------------- fixture builders -----------------

    protected function makeUser(string $role, string $prefix = 'tt_user', string $userType = null): User
    {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        $user = User::create([
            'name'      => ucfirst($prefix),
            'email'     => $prefix . '_' . uniqid() . '@example.test',
            'password'  => bcrypt('password123'),
            'user_type' => $userType ?? $role,
            'school_id' => $this->school->id,
        ]);
        $user->assignRole($role);
        return $user;
    }

    /** The school's current session id, or a freshly-created current session. */
    protected function resolveSessionId(): int
    {
        $id = optional($this->school->currentSession())->id;
        if ($id) {
            return (int) $id;
        }
        return (int) AcademicSession::create([
            'school_id'  => $this->school->id,
            'name'       => 'TT Session ' . uniqid(),
            'is_current' => true,
        ])->id;
    }

    protected function makeClass(): SchoolClass
    {
        return SchoolClass::create(['school_id' => $this->school->id, 'name' => 'TT Class ' . uniqid()]);
    }

    protected function makeSection(SchoolClass $class, string $name = 'A'): Section
    {
        return Section::create(['school_id' => $this->school->id, 'school_class_id' => $class->id, 'name' => $name]);
    }

    protected function makeSlot(string $name, string $start, string $end, string $type = 'teaching', int $order = 0): TimeSlot
    {
        return TimeSlot::create([
            'school_id'  => $this->school->id,
            'name'       => $name,
            'start_time' => $start,
            'end_time'   => $end,
            'type'       => $type,
            'sort_order' => $order,
        ]);
    }

    protected function makeSubject(SchoolClass $class, string $name, string $type = 'compulsory', ?string $group = null): Subject
    {
        $subject = Subject::create([
            'school_id'           => $this->school->id,
            'name'                => $name,
            'type'                => $type,
            'elective_group_name' => $group,
        ]);
        $class->subjects()->attach($subject->id); // class_subject pivot
        return $subject;
    }

    protected function makeTeacher(string $name = 'Teacher'): Staff
    {
        $user = $this->makeUser('teacher', 'tt_teacher', 'teacher');
        $user->forceFill(['name' => $name . ' ' . substr(uniqid(), -4)])->save();
        return Staff::create([
            'school_id'       => $this->school->id,
            'user_id'         => $user->id,
            'staff_id_card'   => 'TT-' . strtoupper(uniqid()),
            'designation'     => 'Teacher',
            'department'      => 'Academic',
            'gender'          => 'Male',
            'phone'           => '9990001112',
            'date_of_joining' => now()->subYear()->toDateString(),
            'date_of_birth'   => now()->subYears(30)->toDateString(),
            'status'          => 'active',
        ]);
    }

    protected function assignTeacher(Section $section, Subject $subject, Staff $staff): void
    {
        DB::table('section_subject_staff')->insert([
            'section_id' => $section->id,
            'subject_id' => $subject->id,
            'staff_id'   => $staff->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    protected function makeStudent(Section $section): Student
    {
        $student = Student::create([
            'school_id'     => $this->school->id,
            'admission_no'  => 'ADM-' . strtoupper(uniqid()),
            'roll_no'       => (string) random_int(1, 9999),
            'first_name'    => 'Test',
            'last_name'     => 'Student',
            'gender'        => 'Male',
            'date_of_birth' => now()->subYears(8)->toDateString(),
            'father_name'   => 'Father',
            'father_phone'  => '9991112223',
            'status'        => 'active',
        ]);

        StudentSession::create([
            'student_id'          => $student->id,
            'academic_session_id' => $this->sessionId,
            'school_class_id'     => $section->school_class_id,
            'section_id'          => $section->id,
            'status'              => 'active',
        ]);

        return $student;
    }

    protected function enrollElective(Student $student, Subject $subject): void
    {
        DB::table('student_elective_subjects')->insert([
            'student_id'          => $student->id,
            'subject_id'          => $subject->id,
            'academic_session_id' => $this->sessionId,
            'assigned_date'       => now(),
            'created_at'          => now(),
            'updated_at'          => now(),
        ]);
    }

    /** Count timetable rows for a section/day/slot in the current session. */
    protected function cellCount(int $sectionId, string $day, int $slotId): int
    {
        return DB::table('timetables')
            ->where('section_id', $sectionId)
            ->where('academic_session_id', $this->sessionId)
            ->where('day_of_week', $day)
            ->where('time_slot_id', $slotId)
            ->count();
    }
}
