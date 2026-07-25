<?php

declare(strict_types=1);

namespace Tests\Feature\Fees;

use App\Http\Controllers\School\Fees\CollectFeeController;
use App\Models\AcademicSession;
use App\Models\FeeDeposit;
use App\Models\FeeGroup;
use App\Models\FeeType;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\StudentFeeItem;
use App\Models\StudentSession;
use App\Models\User;
use App\Support\AcademicContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Pinned-session fee-collection guard: while pinned to a non-current session,
 * collection is only allowed for students enrolled in that session (advance
 * collections). Otherwise the receipt would land in the pinned session's
 * number series for what is really a current-session payment.
 *
 * Runs against the dev MySQL database inside a rolled-back transaction.
 */
class CollectFeePinGuardTest extends TestCase
{
    use DatabaseTransactions;

    private School $school;
    private AcademicSession $current;
    private AcademicSession $upcoming;
    private FeeType $feeType;
    private FeeGroup $feeGroup;
    private User $admin;
    private \App\Models\SchoolClass $class;
    private \App\Models\Section $section;

    protected function setUp(): void
    {
        foreach (['DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'backend-webx'] as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        parent::setUp();

        Notification::fake();

        $this->school = School::query()->orderBy('id')->firstOrFail();
        $this->current = AcademicSession::where('school_id', $this->school->id)->where('is_current', true)->first()
            ?? AcademicSession::create(['school_id' => $this->school->id, 'name' => 'Pin Cur ' . uniqid(), 'is_current' => true]);
        $this->upcoming = AcademicSession::create([
            'school_id' => $this->school->id, 'name' => 'Pin Up ' . uniqid(), 'is_current' => false,
        ]);

        Role::firstOrCreate(['name' => 'school_admin', 'guard_name' => 'web']);
        $this->admin = User::create([
            'name' => 'Pin Admin', 'email' => 'pin_admin_' . uniqid() . '@fees.test',
            'password' => bcrypt('password123'), 'user_type' => 'school_admin', 'school_id' => $this->school->id,
        ]);
        $this->admin->assignRole('school_admin');
        $this->actingAs($this->admin);

        $this->class = \App\Models\SchoolClass::create(['school_id' => $this->school->id, 'name' => 'Pin Class ' . uniqid()]);
        $this->section = \App\Models\Section::create(['school_id' => $this->school->id, 'school_class_id' => $this->class->id, 'name' => 'A']);

        $this->feeType = new FeeType(['name' => 'Pin Tuition ' . uniqid(), 'fee_code' => 'P' . random_int(1000, 9999)]);
        $this->feeType->school_id = $this->school->id;
        $this->feeType->save();

        $this->feeGroup = new FeeGroup(['name' => 'Pin Monthly ' . uniqid()]);
        $this->feeGroup->school_id = $this->school->id;
        $this->feeGroup->save();

        // redirect()->back() inside the controller needs a session on the redirector.
        $this->app['redirect']->setSession($this->app['session.store']);
    }

    protected function tearDown(): void
    {
        AcademicContext::reset();
        parent::tearDown();
    }

    // ─────────────────────────── fixtures ───────────────────────────

    private function makeStudentWithDue(array $sessionIds): array
    {
        $student = Student::create([
            'school_id' => $this->school->id, 'admission_no' => 'PIN' . strtoupper(uniqid()),
            'roll_no' => (string) random_int(1, 9999), 'first_name' => 'Pin', 'last_name' => 'Student',
            'gender' => 'Male', 'date_of_birth' => '2014-05-01',
            'father_name' => 'Mr Father', 'father_phone' => '98765' . random_int(10000, 99999),
            'status' => 'active',
        ]);

        foreach ($sessionIds as $sessionId) {
            StudentSession::create([
                'school_id' => $this->school->id, 'student_id' => $student->id,
                'academic_session_id' => $sessionId, 'status' => 'active',
                'school_class_id' => $this->class->id, 'section_id' => $this->section->id,
            ]);
        }

        $fee = new StudentFee([
            'student_id' => $student->id, 'fee_group_id' => $this->feeGroup->id,
            'total_amount' => 1000, 'paid_amount' => 0, 'discount_amount' => 0,
            'due_amount' => 1000, 'status' => 'unpaid',
        ]);
        $fee->school_id = $this->school->id;
        $fee->save();

        $item = new StudentFeeItem([
            'student_fee_id' => $fee->id, 'fee_type_id' => $this->feeType->id,
            'due_date' => now()->toDateString(), 'demand_date' => now()->toDateString(),
            'amount' => 1000, 'paid_amount' => 0, 'discount_amount' => 0,
            'due_amount' => 1000, 'status' => 'unpaid',
        ]);
        $item->school_id = $this->school->id;
        $item->save();

        return [$student, $item];
    }

    private function storeRequest(Student $student, StudentFeeItem $item, bool $ajax = false): Request
    {
        $request = Request::create('/school/collect-fees/store', 'POST', [
            'student_id' => $student->id,
            'payment_mode' => 'Cash',
            'payment_date' => now()->toDateString(),
            'fees' => [['item_id' => $item->id, 'amount' => 100]],
        ]);
        if ($ajax) {
            $request->headers->set('X-Requested-With', 'XMLHttpRequest');
        }
        $request->setUserResolver(fn () => $this->admin);
        $request->setLaravelSession($this->app['session.store']);

        return $request;
    }

    private function store(Request $request)
    {
        return app(CollectFeeController::class)->store($request);
    }

    // ─────────────────────────── tests ───────────────────────────

    public function test_pinned_blocks_collection_for_student_not_enrolled_in_pinned_session(): void
    {
        [$student, $item] = $this->makeStudentWithDue([$this->current->id]);

        AcademicContext::setSession($this->upcoming->id);
        $response = $this->store($this->storeRequest($student, $item));

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertStringContainsString('not enrolled', (string) $this->app['session.store']->get('error'));
        $this->assertSame(0, FeeDeposit::where('student_fee_id', $item->student_fee_id)->count(), 'No deposit may be written');
    }

    public function test_pinned_block_returns_409_json_for_ajax_rapid_mode(): void
    {
        [$student, $item] = $this->makeStudentWithDue([$this->current->id]);

        AcademicContext::setSession($this->upcoming->id);
        $response = $this->store($this->storeRequest($student, $item, ajax: true));

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertSame(409, $response->getStatusCode());
        $this->assertStringContainsString('not enrolled', $response->getData(true)['error']);
    }

    public function test_pinned_allows_collection_for_student_enrolled_in_pinned_session(): void
    {
        [$student, $item] = $this->makeStudentWithDue([$this->current->id, $this->upcoming->id]);

        AcademicContext::setSession($this->upcoming->id);
        $response = $this->store($this->storeRequest($student, $item));

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertNull($this->app['session.store']->get('error'));
        $this->assertSame(1, FeeDeposit::where('student_fee_id', $item->student_fee_id)->count(), 'Advance collection must go through');
    }

    public function test_live_mode_collection_is_unaffected(): void
    {
        [$student, $item] = $this->makeStudentWithDue([$this->current->id]);

        AcademicContext::reset();
        $response = $this->store($this->storeRequest($student, $item));

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertNull($this->app['session.store']->get('error'));
        $this->assertSame(1, FeeDeposit::where('student_fee_id', $item->student_fee_id)->count());
    }
}
