<?php

declare(strict_types=1);

namespace Tests\Feature\Fees;

use App\Models\AcademicSession;
use App\Models\FeeGroup;
use App\Models\FeeType;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\StudentFeeItem;
use App\Services\Fees\FeeSessionScope;
use App\Support\AcademicContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * FeeSessionScope — the reusable "this session's fees" display filter
 * (group-level due-date window). Collection and query variants must agree,
 * and a missing window must be a no-op.
 *
 * Runs against the dev MySQL database inside a rolled-back transaction.
 */
class FeeSessionScopeTest extends TestCase
{
    use DatabaseTransactions;

    private School $school;
    private AcademicSession $current;
    private Student $student;
    private StudentFee $inWindowGroup;
    private StudentFee $otherYearGroup;

    protected function setUp(): void
    {
        foreach (['DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'backend-webx'] as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        parent::setUp();

        $this->school = School::query()->orderBy('id')->firstOrFail();

        // A dated current session covering today.
        $this->current = AcademicSession::where('school_id', $this->school->id)->where('is_current', true)->first()
            ?? AcademicSession::create(['school_id' => $this->school->id, 'name' => '2026-2027', 'is_current' => true]);
        if (!$this->current->covers(Carbon::today())) {
            $this->current->forceFill([
                'start_date' => Carbon::today()->startOfYear(),
                'end_date'   => Carbon::today()->endOfYear(),
            ])->save();
        }

        Role::firstOrCreate(['name' => 'school_admin', 'guard_name' => 'web']);
        $admin = \App\Models\User::create([
            'name' => 'Scope Admin', 'email' => 'scope_' . uniqid() . '@fees.test',
            'password' => bcrypt('password123'), 'user_type' => 'school_admin', 'school_id' => $this->school->id,
        ]);
        $this->actingAs($admin);

        $feeType = new FeeType(['name' => 'Scope Fee ' . uniqid(), 'fee_code' => 'S' . random_int(1000, 9999)]);
        $feeType->school_id = $this->school->id;
        $feeType->save();

        $this->student = Student::create([
            'school_id' => $this->school->id, 'admission_no' => 'SCP' . strtoupper(uniqid()),
            'roll_no' => (string) random_int(1, 9999), 'first_name' => 'Scope', 'last_name' => 'Student',
            'gender' => 'Male', 'date_of_birth' => '2014-05-01',
            'father_name' => 'Mr Father', 'father_phone' => '98765' . random_int(10000, 99999),
            'status' => 'active',
        ]);

        $this->inWindowGroup  = $this->makeGroupWithItem($feeType, Carbon::today()->toDateString());
        $this->otherYearGroup = $this->makeGroupWithItem($feeType, '2097-06-15');
    }

    protected function tearDown(): void
    {
        AcademicContext::reset();
        parent::tearDown();
    }

    private function makeGroupWithItem(FeeType $feeType, string $dueDate): StudentFee
    {
        $group = new FeeGroup(['name' => 'Scope Group ' . uniqid()]);
        $group->school_id = $this->school->id;
        $group->save();

        $fee = new StudentFee([
            'student_id' => $this->student->id, 'fee_group_id' => $group->id,
            'total_amount' => 1000, 'paid_amount' => 0, 'discount_amount' => 0,
            'due_amount' => 1000, 'status' => 'unpaid',
        ]);
        $fee->school_id = $this->school->id;
        $fee->save();

        $item = new StudentFeeItem([
            'student_fee_id' => $fee->id, 'fee_type_id' => $feeType->id,
            'due_date' => $dueDate, 'demand_date' => $dueDate,
            'amount' => 1000, 'paid_amount' => 0, 'discount_amount' => 0,
            'due_amount' => 1000, 'status' => 'unpaid',
        ]);
        $item->school_id = $this->school->id;
        $item->save();

        return $fee;
    }

    public function test_filter_groups_keeps_in_window_and_counts_hidden(): void
    {
        AcademicContext::reset(); // Live mode → current session's window.

        $groups = StudentFee::with('items')->where('student_id', $this->student->id)->get();
        [$kept, $hidden] = app(FeeSessionScope::class)->filterGroups($groups);

        $this->assertSame([$this->inWindowGroup->id], $kept->pluck('id')->all());
        $this->assertSame(1, $hidden);
    }

    public function test_filter_groups_is_a_noop_without_a_window(): void
    {
        // ALL mode has no effective window — the filter must pass everything through.
        AcademicContext::setAll();

        $groups = StudentFee::with('items')->where('student_id', $this->student->id)->get();
        [$kept, $hidden] = app(FeeSessionScope::class)->filterGroups($groups);

        $this->assertCount(2, $kept);
        $this->assertSame(0, $hidden);
    }

    public function test_constrain_query_matches_the_collection_filter(): void
    {
        AcademicContext::reset();

        $ids = app(FeeSessionScope::class)
            ->constrainQuery(StudentFee::where('student_id', $this->student->id))
            ->pluck('id')
            ->all();

        $this->assertSame([$this->inWindowGroup->id], $ids);
    }
}
