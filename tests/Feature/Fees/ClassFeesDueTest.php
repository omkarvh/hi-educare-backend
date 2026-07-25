<?php

declare(strict_types=1);

namespace Tests\Feature\Fees;

use App\Models\AcademicSession;
use App\Models\FeeGroup;
use App\Models\FeeType;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Staff;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\StudentFeeItem;
use App\Models\StudentSession;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Class Due-Fees API — teacher follow-up screen.
 *
 * Runs against the dev MySQL database (`backend-webx`) inside a rolled-back
 * transaction, mirroring the Assessment / PTM / OSM module tests. The crux is
 * scope: a teacher must only ever see their own allotted-section students, and
 * cannot escape that by passing another class's id.
 */
class ClassFeesDueTest extends TestCase
{
    use DatabaseTransactions;

    private School $school;
    private AcademicSession $session;
    private FeeType $feeType;
    private FeeGroup $feeGroup;

    private User $admin;
    private User $teacher;
    private Staff $teacherStaff;

    private SchoolClass $myClass;     // teacher is coordinator
    private Section $mySection;
    private SchoolClass $otherClass;  // not the teacher's
    private Section $otherSection;

    protected function setUp(): void
    {
        foreach (['DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'backend-webx'] as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        parent::setUp();

        foreach (['fees.due.view', 'fees.due.view.own'] as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->school = School::query()->orderBy('id')->firstOrFail();
        $this->session = AcademicSession::where('school_id', $this->school->id)->where('is_current', true)->first()
            ?? AcademicSession::create(['school_id' => $this->school->id, 'name' => 'Fees Test ' . uniqid(), 'is_current' => true]);

        [$this->admin] = $this->makeStaffUser('school_admin', ['fees.due.view']);
        [$this->teacher, $this->teacherStaff] = $this->makeStaffUser('teacher', ['fees.due.view.own']);

        // The teacher's class — they're the coordinator, so getAllottedSectionIds()
        // includes its sections.
        $this->myClass = SchoolClass::create(['school_id' => $this->school->id, 'name' => 'Fees A ' . uniqid(), 'coordinator_id' => $this->teacherStaff->id]);
        $this->mySection = Section::create(['school_id' => $this->school->id, 'school_class_id' => $this->myClass->id, 'name' => 'A']);

        $this->otherClass = SchoolClass::create(['school_id' => $this->school->id, 'name' => 'Fees B ' . uniqid()]);
        $this->otherSection = Section::create(['school_id' => $this->school->id, 'school_class_id' => $this->otherClass->id, 'name' => 'B']);

        // FeeType / FeeGroup don't expose school_id via $fillable — set it directly.
        $this->feeType = new FeeType(['name' => 'Tuition ' . uniqid(), 'fee_code' => 'T' . random_int(1000, 9999)]);
        $this->feeType->school_id = $this->school->id;
        $this->feeType->save();

        $this->feeGroup = new FeeGroup(['name' => 'Monthly ' . uniqid()]);
        $this->feeGroup->school_id = $this->school->id;
        $this->feeGroup->save();
    }

    // ─────────────────────────── Fixtures ───────────────────────────

    private function makeStaffUser(string $role, array $permissions): array
    {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        $user = User::create([
            'name' => ucfirst($role), 'email' => $role . '_' . uniqid() . '@fees.test',
            'password' => bcrypt('password123'), 'user_type' => $role, 'school_id' => $this->school->id,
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

    private function makeStudentInSection(Section $section, string $roll, array $overrides = []): Student
    {
        $student = Student::create(array_merge([
            'school_id' => $this->school->id, 'admission_no' => 'ADM' . uniqid(), 'roll_no' => $roll,
            'first_name' => 'Stu' . $roll, 'last_name' => 'Test', 'gender' => 'Male', 'date_of_birth' => '2014-05-01',
            'father_name' => 'Mr Father', 'father_phone' => '98765' . random_int(10000, 99999),
            'parent_email' => 'parent' . uniqid() . '@fees.test',
        ], $overrides));

        StudentSession::create([
            'school_id' => $this->school->id, 'student_id' => $student->id, 'academic_session_id' => $this->session->id,
            'school_class_id' => $section->school_class_id, 'section_id' => $section->id,
        ]);

        return $student;
    }

    /** Give a student one fee group with one item that is due on $dueDate. */
    private function giveDue(Student $student, float $total, float $paid, string $dueDate): void
    {
        $fee = new StudentFee([
            'student_id' => $student->id, 'fee_group_id' => $this->feeGroup->id,
            'total_amount' => $total, 'paid_amount' => $paid, 'discount_amount' => 0,
            'due_amount' => $total - $paid, 'status' => 'unpaid',
        ]);
        $fee->school_id = $this->school->id;
        $fee->save();

        $item = new StudentFeeItem([
            'student_fee_id' => $fee->id, 'fee_type_id' => $this->feeType->id,
            'due_date' => $dueDate, 'demand_date' => $dueDate,
            'amount' => $total, 'paid_amount' => $paid, 'discount_amount' => 0,
            'due_amount' => $total - $paid, 'status' => 'unpaid',
        ]);
        $item->school_id = $this->school->id;
        $item->save();
    }

    private function api(User $user): self
    {
        Sanctum::actingAs($user, ['*']);

        return $this;
    }

    // ─────────────────────────── Scope ───────────────────────────

    public function test_teacher_sees_only_their_allotted_class_students(): void
    {
        $mine = $this->makeStudentInSection($this->mySection, '1');
        $this->giveDue($mine, 1000, 200, now()->toDateString());

        $other = $this->makeStudentInSection($this->otherSection, '1');
        $this->giveDue($other, 1000, 0, now()->toDateString());

        $ids = collect($this->api($this->teacher)->getJson('/api/v1/staff/fees-due')->assertOk()->json('data'))->pluck('id');

        $this->assertTrue($ids->contains($mine->id));
        $this->assertFalse($ids->contains($other->id));
    }

    public function test_teacher_cannot_escape_scope_via_other_class_id(): void
    {
        $other = $this->makeStudentInSection($this->otherSection, '1');
        $this->giveDue($other, 1000, 0, now()->toDateString());

        // Even explicitly asking for the other class returns nothing.
        $ids = collect($this->api($this->teacher)
            ->getJson('/api/v1/staff/fees-due?class_id=' . $this->otherClass->id)
            ->assertOk()->json('data'))->pluck('id');

        $this->assertFalse($ids->contains($other->id));
    }

    public function test_admin_sees_all_classes_and_can_filter(): void
    {
        // The dev DB already has hundreds of due students, so assert via the
        // deterministic class filter + search rather than an unfiltered page.
        $mine = $this->makeStudentInSection($this->mySection, '1');
        $this->giveDue($mine, 1000, 0, now()->toDateString());
        $other = $this->makeStudentInSection($this->otherSection, '1');
        $this->giveDue($other, 1000, 0, now()->toDateString());

        // Admin is NOT class-scoped: can reach the teacher's class students too.
        $minePage = collect($this->api($this->admin)
            ->getJson('/api/v1/staff/fees-due?class_id=' . $this->myClass->id . '&search=' . $mine->admission_no)
            ->assertOk()->json('data'))->pluck('id');
        $this->assertTrue($minePage->contains($mine->id));

        // Filtering to the other class returns that class's student, not the teacher's.
        $filtered = collect($this->api($this->admin)
            ->getJson('/api/v1/staff/fees-due?class_id=' . $this->otherClass->id)
            ->json('data'))->pluck('id');
        $this->assertTrue($filtered->contains($other->id));
        $this->assertFalse($filtered->contains($mine->id));
    }

    public function test_classes_endpoint_is_scoped(): void
    {
        $teacherClasses = collect($this->api($this->teacher)->getJson('/api/v1/staff/fees-due/classes')->assertOk()->json('data'))->pluck('id');
        $this->assertTrue($teacherClasses->contains($this->myClass->id));
        $this->assertFalse($teacherClasses->contains($this->otherClass->id));

        $adminClasses = collect($this->api($this->admin)->getJson('/api/v1/staff/fees-due/classes')->json('data'))->pluck('id');
        $this->assertTrue($adminClasses->contains($this->myClass->id));
        $this->assertTrue($adminClasses->contains($this->otherClass->id));
    }

    // ─────────────────────────── Filters ───────────────────────────

    public function test_date_filter_excludes_future_dues(): void
    {
        $student = $this->makeStudentInSection($this->mySection, '1');
        // A single installment due well in the future.
        $this->giveDue($student, 5000, 0, now()->addMonths(8)->toDateString());

        // "all" includes it; "this_month" must not.
        $all = collect($this->api($this->teacher)->getJson('/api/v1/staff/fees-due?filter_type=all')->json('data'))->pluck('id');
        $this->assertTrue($all->contains($student->id));

        $thisMonth = collect($this->api($this->teacher)->getJson('/api/v1/staff/fees-due?filter_type=this_month')->json('data'))->pluck('id');
        $this->assertFalse($thisMonth->contains($student->id));
    }

    public function test_summary_and_row_shape(): void
    {
        $student = $this->makeStudentInSection($this->mySection, '1');
        $this->giveDue($student, 1000, 200, now()->toDateString());

        $res = $this->api($this->teacher)->getJson('/api/v1/staff/fees-due')->assertOk();

        $res->assertJsonStructure([
            'data' => [['id', 'name', 'class', 'due', 'contacts' => ['phones', 'emails'], 'breakdown']],
            'summary' => ['students', 'total', 'paid', 'due'],
            'meta' => ['currency_symbol', 'can_collect'],
        ]);

        $row = collect($res->json('data'))->firstWhere('id', $student->id);
        $this->assertEquals(800, $row['due']);
        $this->assertNotEmpty($row['contacts']['phones']);
        $this->assertNotEmpty($row['contacts']['emails']);
        $this->assertNotEmpty($row['breakdown']);
        $this->assertEquals(800, $res->json('summary.due'));
    }

    // ─────────────────────────── Guards ───────────────────────────

    public function test_staff_without_permission_is_forbidden(): void
    {
        [$nobody] = $this->makeStaffUser('teacher', []); // no fees permission, fresh user
        // Strip any role-inherited fees perms for a clean negative.
        $nobody->revokePermissionTo(['fees.due.view', 'fees.due.view.own']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Only assert if the role itself doesn't grant it (dev data dependent).
        if (!$nobody->can('fees.due.view') && !$nobody->can('fees.due.view.own')) {
            $this->api($nobody)->getJson('/api/v1/staff/fees-due')->assertStatus(403);
        } else {
            $this->markTestSkipped('Dev teacher role already grants a fees.due permission.');
        }
    }

    public function test_pdf_streams(): void
    {
        $student = $this->makeStudentInSection($this->mySection, '1');
        $this->giveDue($student, 1000, 0, now()->toDateString());

        $res = $this->api($this->teacher)->get('/api/v1/staff/fees-due/pdf');
        $res->assertOk();
        $this->assertSame('application/pdf', $res->headers->get('content-type'));
    }
}
