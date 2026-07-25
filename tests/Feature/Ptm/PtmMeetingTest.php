<?php

namespace Tests\Feature\Ptm;

use App\Models\AcademicSession;
use App\Models\PtmInvitation;
use App\Models\PtmMeeting;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentSession;
use App\Models\CommsWallet;
use App\Models\NotificationType;
use App\Models\PtmRemark;
use App\Models\PtmFeedback;
use App\Models\SchoolNotificationSetting;
use App\Models\Staff;
use App\Models\User;
use App\Notifications\PtmScheduledNotification;
use App\Services\Ptm\PtmInvitationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * PTM module — Phase 1 (scheduling + roster) feature coverage.
 *
 * Runs against the dev MySQL database (`backend-webx`) inside a rolled-back
 * transaction. Mirrors {@see \Tests\Feature\Hr\HrTestCase}.
 */
class PtmMeetingTest extends TestCase
{
    use DatabaseTransactions;

    private const PERMISSIONS = [
        'ptm.dashboard.view', 'ptm.meeting.manage', 'ptm.attendance.manage',
        'ptm.remark.manage', 'ptm.followup.manage', 'ptm.report.view',
    ];
    private const TEACHER_PERMISSIONS = [
        'ptm.dashboard.view', 'ptm.attendance.manage',
        'ptm.remark.manage', 'ptm.followup.manage', 'ptm.report.view',
    ];

    private School $school;
    private User $admin;
    private User $teacher;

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
        $this->teacher = $this->makeUser('teacher', self::TEACHER_PERMISSIONS);
    }

    private function makeUser(string $role, array $permissions): User
    {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        $user = User::create([
            'name'      => ucfirst($role),
            'email'     => $role . '_' . uniqid() . '@ptm.test',
            'password'  => bcrypt('password123'),
            'user_type' => $role,
            'school_id' => $this->school->id,
        ]);
        $user->assignRole($role);
        $user->givePermissionTo($permissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }

    public function test_admin_can_view_ptm_pages(): void
    {
        $this->actingAs($this->admin)->get(route('school.ptm.dashboard'))->assertOk();
        $this->actingAs($this->admin)->get(route('school.ptm.guide'))->assertOk();
        $this->actingAs($this->admin)->get(route('school.ptm.meetings.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('school.ptm.meetings.create'))->assertOk();
    }

    public function test_teacher_cannot_access_scheduling_but_sees_dashboard(): void
    {
        $this->actingAs($this->teacher)->get(route('school.ptm.dashboard'))->assertOk();
        // Admin-only: scheduling endpoints are gated by ptm.meeting.manage.
        $this->actingAs($this->teacher)->get(route('school.ptm.meetings.index'))->assertForbidden();
        $this->actingAs($this->teacher)->get(route('school.ptm.meetings.create'))->assertForbidden();
    }

    public function test_admin_creates_section_meeting_and_roster_pulls_guardians(): void
    {
        // --- Minimal enrolment fixture in the current session ---
        $session = AcademicSession::where('school_id', $this->school->id)->where('is_current', true)->first()
            ?? AcademicSession::create([
                'school_id'  => $this->school->id,
                'name'       => 'PTM Test ' . uniqid(),
                'is_current' => true,
            ]);

        $class = SchoolClass::create(['school_id' => $this->school->id, 'name' => 'PTM Class ' . uniqid()]);
        $section = Section::create([
            'school_id'       => $this->school->id,
            'school_class_id' => $class->id,
            'name'            => 'A',
        ]);
        $student = Student::create([
            'school_id'     => $this->school->id,
            'admission_no'  => 'ADM' . uniqid(),
            'roll_no'       => '1',
            'first_name'    => 'Riya',
            'gender'        => 'Female',
            'date_of_birth' => '2014-05-01',
            'father_name'   => 'Mr Sharma',
            'father_phone'  => '9876500011',
        ]);
        StudentSession::create([
            'school_id'           => $this->school->id,
            'student_id'          => $student->id,
            'academic_session_id' => $session->id,
            'school_class_id'     => $class->id,
            'section_id'          => $section->id,
        ]);

        $payload = [
            'title'           => 'Term 1 PTM',
            'description'     => 'First parent meeting',
            'scope'           => 'section',
            'school_class_id' => $class->id,
            'section_id'      => $section->id,
            'meeting_date'    => now()->addWeek()->toDateString(),
            'mode'            => 'in_person',
            'venue'           => 'Auditorium',
            'generate_roster' => '1',
        ];

        $response = $this->actingAs($this->admin)->post(route('school.ptm.meetings.store'), $payload);

        $meeting = PtmMeeting::where('title', 'Term 1 PTM')->where('school_id', $this->school->id)->firstOrFail();
        $response->assertRedirect(route('school.ptm.meetings.show', $meeting));

        // Roster built → status promoted to scheduled, guardian snapshotted.
        $this->assertSame('scheduled', $meeting->status);
        $this->assertDatabaseHas('ptm_invitations', [
            'ptm_meeting_id' => $meeting->id,
            'student_id'     => $student->id,
            'guardian_phone' => '9876500011',
            'attendance_status' => 'pending',
        ]);
        $this->assertSame(1, $meeting->invitations()->count());
    }

    public function test_section_scope_requires_class_and_section(): void
    {
        $response = $this->actingAs($this->admin)->post(route('school.ptm.meetings.store'), [
            'title'        => 'Bad Meeting',
            'scope'        => 'section',
            'meeting_date' => now()->addWeek()->toDateString(),
            'mode'         => 'in_person',
        ]);

        $response->assertSessionHasErrors(['school_class_id', 'section_id']);
    }

    public function test_send_is_hard_blocked_when_wallet_cannot_cover_batch(): void
    {
        Notification::fake();
        $meeting = $this->meetingWithOneInvite();
        $this->configurePtmSms(sendSms: true, balance: 0.10); // one SMS at 0.25 > balance

        $result = app(PtmInvitationService::class)->send($meeting->load('school'));

        $this->assertTrue($result['blocked']);
        $this->assertSame(0, $result['sent']);
        $this->assertSame('insufficient_balance', $result['reason']);
        // Hard-block: nothing was dispatched and nothing marked notified.
        Notification::assertNothingSent();
        $this->assertSame(0, $meeting->invitations()->whereNotNull('notified_at')->count());
    }

    public function test_send_dispatches_full_batch_when_affordable(): void
    {
        Notification::fake();
        $meeting = $this->meetingWithOneInvite();
        $this->configurePtmSms(sendSms: true, balance: 50.00);

        $result = app(PtmInvitationService::class)->send($meeting->load('school'));

        $this->assertFalse($result['blocked']);
        $this->assertSame(1, $result['sent']);
        Notification::assertSentTimes(PtmScheduledNotification::class, 1);
        $this->assertSame(1, $meeting->invitations()->whereNotNull('notified_at')->count());
        $this->assertSame('notified', $meeting->fresh()->status);

        // Idempotent: re-sending notifies nobody new.
        $again = app(PtmInvitationService::class)->send($meeting->load('school'));
        $this->assertTrue($again['blocked']);
        $this->assertSame('no_pending_recipients', $again['reason']);
    }

    public function test_teacher_cannot_send_invitations(): void
    {
        $meeting = $this->meetingWithOneInvite();
        $this->actingAs($this->teacher)
            ->post(route('school.ptm.meetings.invitations', $meeting))
            ->assertForbidden();
    }

    public function test_send_is_blocked_on_completed_meeting(): void
    {
        Notification::fake();
        $meeting = $this->meetingWithOneInvite();
        $meeting->update(['status' => 'completed']);
        $this->configurePtmSms(sendSms: true, balance: 50.00); // affordable — but meeting is closed

        $result = app(PtmInvitationService::class)->send($meeting->load('school'));

        $this->assertTrue($result['blocked']);
        $this->assertSame('meeting_closed', $result['reason']);
        Notification::assertNothingSent();
        $this->assertSame(0, $meeting->invitations()->whereNotNull('notified_at')->count());
    }

    public function test_concurrent_send_is_serialized_by_lock(): void
    {
        Notification::fake();
        $meeting = $this->meetingWithOneInvite();
        $this->configurePtmSms(sendSms: true, balance: 50.00);

        // Simulate a send already running by holding the meeting's send lock.
        $lock = \Illuminate\Support\Facades\Cache::lock("ptm_send_{$meeting->id}", 60);
        $this->assertTrue($lock->get());

        try {
            $result = app(PtmInvitationService::class)->send($meeting->load('school'));
        } finally {
            $lock->release();
        }

        $this->assertTrue($result['blocked']);
        $this->assertSame('send_in_progress', $result['reason']);
        Notification::assertNothingSent();
    }

    public function test_illegal_status_transition_is_rejected(): void
    {
        $meeting = $this->meetingWithOneInvite(); // status 'notified'

        $this->actingAs($this->admin)
            ->put(route('school.ptm.meetings.update', $meeting), [
                'title'           => $meeting->title,
                'scope'           => $meeting->scope,
                'school_class_id' => $meeting->school_class_id,
                'section_id'      => $meeting->section_id,
                'meeting_date'    => $meeting->meeting_date->toDateString(),
                'mode'            => $meeting->mode,
                'status'          => 'draft', // notified → draft is not allowed
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame('notified', $meeting->fresh()->status);
    }

    public function test_audience_is_locked_once_roster_exists(): void
    {
        $meeting = $this->meetingWithOneInvite(); // section-scoped, has a roster

        $this->actingAs($this->admin)
            ->put(route('school.ptm.meetings.update', $meeting), [
                'title'        => $meeting->title,
                'scope'        => 'school', // re-pointing the audience
                'meeting_date' => $meeting->meeting_date->toDateString(),
                'mode'         => $meeting->mode,
                'status'       => $meeting->status,
            ])
            ->assertSessionHasErrors('scope');

        $this->assertSame('section', $meeting->fresh()->scope);
    }

    public function test_parent_sees_only_visible_remarks_and_submits_feedback(): void
    {
        $meeting = $this->meetingWithOneInvite();          // status 'notified' (visible)
        $invitation = $meeting->invitations()->first();
        $studentId = $invitation->student_id;

        $base = [
            'school_id' => $this->school->id, 'ptm_meeting_id' => $meeting->id,
            'ptm_invitation_id' => $invitation->id, 'student_id' => $studentId,
            'academic_session_id' => $meeting->academic_session_id,
        ];
        PtmRemark::create($base + ['performance_remark' => 'SHARED feedback', 'overall_rating' => 4, 'visible_to_parent' => true]);
        PtmRemark::create($base + ['performance_remark' => 'PRIVATE note', 'visible_to_parent' => false]);

        $parent = $this->makeParent();

        $this->actingAs($parent)->withSession(['active_student_id' => $studentId])
            ->get(route('parent.ptm.show', $meeting))
            ->assertOk()->assertSee('SHARED feedback')->assertDontSee('PRIVATE note');

        $this->actingAs($parent)->withSession(['active_student_id' => $studentId])
            ->post(route('parent.ptm.feedback', $meeting), ['rating' => 5, 'comments' => 'Very helpful'])
            ->assertRedirect();

        $this->assertDatabaseHas('ptm_feedback', [
            'ptm_meeting_id' => $meeting->id, 'student_id' => $studentId,
            'submitted_by_user_id' => $parent->id, 'rating' => 5, 'comments' => 'Very helpful',
        ]);
    }

    public function test_parent_cannot_view_meeting_their_child_was_not_invited_to(): void
    {
        $meeting = $this->meetingWithOneInvite(); // invites a different student
        $outsider = Student::create([
            'school_id' => $this->school->id, 'admission_no' => 'ADM' . uniqid(), 'roll_no' => '9',
            'first_name' => 'Other', 'gender' => 'Male', 'date_of_birth' => '2013-01-01',
            'father_name' => 'Mr O', 'father_phone' => '9000000000',
        ]);
        $parent = $this->makeParent();

        $this->actingAs($parent)->withSession(['active_student_id' => $outsider->id])
            ->get(route('parent.ptm.show', $meeting))
            ->assertNotFound();
    }

    public function test_followup_can_be_created_and_completed(): void
    {
        $meeting = $this->meetingWithOneInvite();
        $studentId = $meeting->invitations()->first()->student_id;

        $this->actingAs($this->admin)->post(route('school.ptm.followups.store'), [
            'ptm_meeting_id' => $meeting->id,
            'student_id'     => $studentId,
            'action_plan'    => 'Schedule extra coaching',
        ])->assertRedirect();

        $this->assertDatabaseHas('ptm_followups', [
            'ptm_meeting_id' => $meeting->id, 'student_id' => $studentId, 'status' => 'open',
        ]);

        $followup = \App\Models\PtmFollowup::where('ptm_meeting_id', $meeting->id)->firstOrFail();
        $this->actingAs($this->admin)->put(route('school.ptm.followups.update', $followup), [
            'action_plan' => 'Schedule extra coaching', 'status' => 'done',
        ])->assertRedirect();

        $followup->refresh();
        $this->assertSame('done', $followup->status);
        $this->assertNotNull($followup->completed_at);
    }

    public function test_report_pdf_downloads(): void
    {
        $meeting = $this->meetingWithOneInvite();

        $this->actingAs($this->admin)->get(route('school.ptm.reports.index', ['meeting_id' => $meeting->id]))->assertOk();

        $response = $this->actingAs($this->admin)->get(route('school.ptm.reports.pdf', ['meeting_id' => $meeting->id]));
        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
    }

    private function makeParent(): User
    {
        return User::create([
            'name' => 'Parent', 'email' => 'parent_' . uniqid() . '@ptm.test',
            'password' => bcrypt('password123'), 'user_type' => 'parent', 'school_id' => $this->school->id,
        ]);
    }

    /** Create a scheduled section meeting with exactly one phone-reachable invitation. */
    private function meetingWithOneInvite(?int $coordinatorStaffId = null): PtmMeeting
    {
        $session = AcademicSession::where('school_id', $this->school->id)->where('is_current', true)->first()
            ?? AcademicSession::create(['school_id' => $this->school->id, 'name' => 'PTM ' . uniqid(), 'is_current' => true]);
        $class = SchoolClass::create([
            'school_id' => $this->school->id, 'name' => 'PTM ' . uniqid(), 'coordinator_id' => $coordinatorStaffId,
        ]);
        $section = Section::create(['school_id' => $this->school->id, 'school_class_id' => $class->id, 'name' => 'A']);
        $student = Student::create([
            'school_id' => $this->school->id, 'admission_no' => 'ADM' . uniqid(), 'roll_no' => '1',
            'first_name' => 'Riya', 'gender' => 'Female', 'date_of_birth' => '2014-05-01',
            'father_name' => 'Mr S', 'father_phone' => '9876500011',
        ]);
        StudentSession::create([
            'school_id' => $this->school->id, 'student_id' => $student->id, 'academic_session_id' => $session->id,
            'school_class_id' => $class->id, 'section_id' => $section->id,
        ]);

        $meeting = PtmMeeting::create([
            'school_id' => $this->school->id, 'academic_session_id' => $session->id,
            'title' => 'Term 1 PTM', 'scope' => 'section', 'school_class_id' => $class->id,
            'section_id' => $section->id, 'meeting_date' => now(), 'mode' => 'in_person', 'status' => 'notified',
        ]);
        PtmInvitation::create([
            'school_id' => $this->school->id, 'ptm_meeting_id' => $meeting->id, 'student_id' => $student->id,
            'guardian_phone' => '9876500011', 'attendance_status' => 'pending',
        ]);

        return $meeting;
    }

    private function makeTeacherWithStaff(): array
    {
        $user = $this->makeUser('teacher', self::TEACHER_PERMISSIONS);
        $staff = Staff::create([
            'school_id' => $this->school->id, 'user_id' => $user->id, 'staff_id_card' => 'STF-' . strtoupper(uniqid()),
            'designation' => 'Teacher', 'department' => 'Academic', 'gender' => 'Male', 'phone' => '9990001112',
            'date_of_joining' => now()->subYear()->toDateString(), 'date_of_birth' => now()->subYears(30)->toDateString(),
            'status' => 'active',
        ]);

        return [$user, $staff];
    }

    public function test_admin_can_record_attendance_and_remark(): void
    {
        $meeting = $this->meetingWithOneInvite();
        $invitation = $meeting->invitations()->first();

        $this->actingAs($this->admin)->post(route('school.ptm.record.save', $meeting), [
            'rows' => [$invitation->id => [
                'attendance_status'  => 'present',
                'performance_remark' => 'Excellent progress',
                'overall_rating'     => '4',
                'visible_to_parent'  => '1',
            ]],
        ])->assertRedirect();

        $this->assertSame('present', $invitation->fresh()->attendance_status);
        $this->assertNotNull($invitation->fresh()->checked_in_at);
        $this->assertDatabaseHas('ptm_remarks', [
            'ptm_invitation_id' => $invitation->id,
            'overall_rating'    => 4,
            'visible_to_parent' => 1,
        ]);
    }

    public function test_teacher_blocked_from_meeting_outside_allotment(): void
    {
        [$teacherUser] = $this->makeTeacherWithStaff();   // teaches nothing
        $meeting = $this->meetingWithOneInvite();          // no coordinator → outside allotment

        $this->actingAs($teacherUser)->get(route('school.ptm.record.show', $meeting))->assertForbidden();
    }

    public function test_allotted_teacher_cannot_overwrite_another_authors_remark(): void
    {
        [$teacherUser, $teacherStaff] = $this->makeTeacherWithStaff();
        $meeting = $this->meetingWithOneInvite($teacherStaff->id); // teacher coordinates → allotted
        $invitation = $meeting->invitations()->first();

        // Admin authors the remark first.
        $this->actingAs($this->admin)->post(route('school.ptm.record.save', $meeting), [
            'rows' => [$invitation->id => ['performance_remark' => 'Admin note', 'overall_rating' => '5']],
        ])->assertRedirect();

        // Allotted teacher can open it, but cannot overwrite the admin's remark.
        $this->actingAs($teacherUser)->get(route('school.ptm.record.show', $meeting))->assertOk();
        $this->actingAs($teacherUser)->post(route('school.ptm.record.save', $meeting), [
            'rows' => [$invitation->id => ['performance_remark' => 'Teacher overwrite', 'overall_rating' => '1']],
        ])->assertRedirect();

        $remark = PtmRemark::where('ptm_invitation_id', $invitation->id)->first();
        $this->assertSame('Admin note', $remark->performance_remark);
        $this->assertSame(5, $remark->overall_rating);
    }

    private function configurePtmSms(bool $sendSms, float $balance): void
    {
        $this->school->forceFill(['sms_notifications_enabled' => true, 'whatsapp_enabled' => false])->save();
        $type = NotificationType::firstOrCreate(['name' => 'ptm_scheduled'], ['is_active' => true]);
        SchoolNotificationSetting::updateOrCreate(
            ['school_id' => $this->school->id, 'notification_type_id' => $type->id],
            ['send_email' => false, 'send_sms' => $sendSms, 'send_whatsapp' => false, 'send_push' => false]
        );
        CommsWallet::updateOrCreate(
            ['school_id' => $this->school->id],
            ['balance' => $balance, 'use_platform_sms' => true, 'use_platform_whatsapp' => false, 'currency' => 'INR']
        );
    }
}
