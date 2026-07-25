<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\PtmFeedback;
use App\Models\PtmFollowup;
use App\Models\PtmInvitation;
use App\Models\PtmMeeting;
use App\Models\PtmRemark;
use App\Models\Section;
use App\Models\Staff;
use App\Models\Student;
use App\Models\StudentSession;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo data for the Parent–Teacher Meeting module, for visual testing.
 *
 * Seeds ONE school (the first school that has a current academic session with
 * enrolled students) with meetings across all statuses — a completed one with
 * full attendance / remarks / feedback / follow-ups, an announced upcoming one,
 * a scheduled whole-school one, and a draft — each roster built from real
 * enrolment.
 *
 * Idempotent: removes its own demo meetings (by title) first; child rows cascade.
 *
 * Run (first school):     php artisan db:seed --class=PtmDemoSeeder
 * Target a specific one:  PTM_DEMO_SCHOOL=42 php artisan db:seed --class=PtmDemoSeeder
 */
class PtmDemoSeeder extends Seeder
{
    /** Titles this seeder owns, so re-running is clean. */
    private const TITLES = [
        'Term 1 Parent–Teacher Meeting',
        'Mid-Term Progress Meeting',
        'Annual Whole-School PTM',
        'Quick Sync (Draft)',
    ];

    private const ROSTER_CAP = 12;

    public function run(): void
    {
        $only = env('PTM_DEMO_SCHOOL');

        // The first school (lowest id) with a current session that has enrolment,
        // or the explicitly requested school via PTM_DEMO_SCHOOL.
        $sess = AcademicSession::where('is_current', true)
            ->when($only, fn ($q) => $q->where('school_id', $only))
            ->whereIn('id', StudentSession::select('academic_session_id')->distinct())
            ->orderBy('school_id')
            ->first(['id', 'school_id']);

        if (!$sess) {
            $this->command?->error('PtmDemoSeeder: no current session with enrolled students found'
                . ($only ? " for school #{$only}." : '.'));
            return;
        }

        $this->seedSchool((int) $sess->school_id, (int) $sess->id);

        $count = PtmMeeting::where('school_id', $sess->school_id)->whereIn('title', self::TITLES)->count();
        $this->command?->info("PtmDemoSeeder: seeded {$count} PTM meetings for school #{$sess->school_id}.");
    }

    // ------------------------------------------------------------------

    private function seedSchool(int $schoolId, int $sessionId): void
    {
        // Clean previous demo meetings (children cascade via FK).
        PtmMeeting::where('school_id', $schoolId)->whereIn('title', self::TITLES)->delete();

        $sectionIds = StudentSession::where('academic_session_id', $sessionId)
            ->whereNotNull('section_id')->distinct()->pluck('section_id');

        $sections = Section::whereIn('id', $sectionIds)->where('school_id', $schoolId)->with('schoolClass')->take(2)->get();
        $staff = Staff::where('school_id', $schoolId)->with('user')->take(4)->get();

        $primary = $sections->first();
        $secondary = $sections->get(1) ?? $primary;

        // 1) COMPLETED meeting — full lifecycle data.
        if ($primary) {
            $m1 = $this->meeting($schoolId, $sessionId, [
                'title' => self::TITLES[0],
                'description' => 'First-term review of academics, attendance and behaviour.',
                'scope' => 'section',
                'school_class_id' => $primary->school_class_id,
                'section_id' => $primary->id,
                'meeting_date' => now()->subDays(14),
                'start_time' => '10:00', 'end_time' => '13:00',
                'mode' => 'in_person', 'venue' => 'School Auditorium',
                'status' => 'completed',
            ], $staff);
            $this->fillCompleted($m1, $this->buildRoster($m1, $sessionId), $staff);
        }

        // 2) UPCOMING announced meeting — invitations sent, attendance pending.
        if ($secondary) {
            $m2 = $this->meeting($schoolId, $sessionId, [
                'title' => self::TITLES[1],
                'description' => 'Mid-term check-in with subject teachers.',
                'scope' => 'section',
                'school_class_id' => $secondary->school_class_id,
                'section_id' => $secondary->id,
                'meeting_date' => now()->addDays(7),
                'start_time' => '09:30', 'end_time' => '12:30',
                'mode' => 'hybrid', 'venue' => 'Classrooms', 'online_link' => 'https://meet.example.com/ptm-midterm',
                'status' => 'notified',
            ], $staff);
            foreach ($this->buildRoster($m2, $sessionId) as $inv) {
                $inv->update(['notified_at' => now()->subDay(), 'notification_status' => 'sent']);
            }
        }

        // 3) SCHEDULED whole-school meeting — roster built, not yet notified.
        $m3 = $this->meeting($schoolId, $sessionId, [
            'title' => self::TITLES[2],
            'description' => 'Annual open house for all classes.',
            'scope' => 'school',
            'meeting_date' => now()->addDays(21),
            'start_time' => '08:00', 'end_time' => '14:00',
            'mode' => 'in_person', 'venue' => 'Main Campus',
            'status' => 'scheduled',
        ], $staff);
        $this->buildRoster($m3, $sessionId);

        // 4) DRAFT meeting — no roster yet.
        $this->meeting($schoolId, $sessionId, [
            'title' => self::TITLES[3],
            'description' => 'Draft — not announced yet.',
            'scope' => 'section',
            'school_class_id' => $primary?->school_class_id,
            'section_id' => $primary?->id,
            'meeting_date' => now()->addDays(30),
            'mode' => 'online', 'online_link' => 'https://meet.example.com/ptm-draft',
            'status' => 'draft',
        ], $staff);
    }

    private function meeting(int $schoolId, ?int $sessionId, array $attrs, $staff): PtmMeeting
    {
        return PtmMeeting::create(array_merge([
            'school_id' => $schoolId,
            'academic_session_id' => $sessionId,
            'created_by' => optional($staff->first())->id,
        ], $attrs));
    }

    /** Build invitations from enrolment; returns the created invitations. */
    private function buildRoster(PtmMeeting $meeting, ?int $sessionId)
    {
        $studentIds = StudentSession::query()
            ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
            ->when($meeting->scope !== 'school' && $meeting->school_class_id,
                fn ($q) => $q->where('school_class_id', $meeting->school_class_id))
            ->when($meeting->scope === 'section' && $meeting->section_id,
                fn ($q) => $q->where('section_id', $meeting->section_id))
            ->pluck('student_id')->unique()->take(self::ROSTER_CAP);

        $students = Student::whereIn('id', $studentIds)
            ->get(['id', 'father_phone', 'mother_phone', 'guardian_phone', 'student_phone']);

        $created = collect();
        foreach ($students as $s) {
            $created->push(PtmInvitation::create([
                'school_id' => $meeting->school_id,
                'ptm_meeting_id' => $meeting->id,
                'student_id' => $s->id,
                'guardian_phone' => $s->father_phone ?: ($s->guardian_phone ?: ($s->mother_phone ?: $s->student_phone)),
                'attendance_status' => 'pending',
            ]));
        }

        return $created;
    }

    private function fillCompleted(PtmMeeting $meeting, $invites, $staff): void
    {
        $perfomance = ['Consistently strong in core subjects.', 'Good progress; needs to revise weaker topics.', 'Excellent participation in class.', 'Improving steadily this term.'];
        $attendanceNotes = ['Regular and punctual.', 'A few late arrivals to revisit.', 'Excellent attendance record.'];
        $behaviour = ['Respectful and cooperative.', 'Helpful towards peers.', 'Occasionally distracted; improving.'];
        $feedbackComments = ['Thank you, very insightful session.', 'Appreciate the detailed update.', 'Will work on the suggestions at home.', null];
        $actionPlans = ['Daily 30-min reading practice at home.', 'Extra coaching for mathematics on weekends.', 'Weekly progress check with class teacher.'];
        $fuStatuses = ['open', 'in_progress', 'done'];

        $author = $staff->first();

        foreach ($invites as $i => $inv) {
            $present = $i % 5 !== 0; // ~80% present
            $inv->update([
                'attendance_status' => $present ? 'present' : 'absent',
                'checked_in_at' => $present ? $meeting->meeting_date : null,
                'recorded_by' => optional($author)->id,
            ]);

            if ($present) {
                PtmRemark::create([
                    'school_id' => $meeting->school_id,
                    'ptm_meeting_id' => $meeting->id,
                    'ptm_invitation_id' => $inv->id,
                    'student_id' => $inv->student_id,
                    'staff_id' => optional($author)->id,
                    'academic_session_id' => $meeting->academic_session_id,
                    'performance_remark' => $perfomance[$i % count($perfomance)],
                    'attendance_remark' => $attendanceNotes[$i % count($attendanceNotes)],
                    'behaviour_remark' => $behaviour[$i % count($behaviour)],
                    'overall_rating' => 3 + ($i % 3), // 3..5
                    'visible_to_parent' => $i % 4 !== 0, // ~25% kept internal
                ]);

                // Parent feedback for roughly half the present students.
                if ($i % 2 === 0) {
                    PtmFeedback::create([
                        'school_id' => $meeting->school_id,
                        'ptm_meeting_id' => $meeting->id,
                        'student_id' => $inv->student_id,
                        'submitted_by_user_id' => $this->parentUserFor($inv->student_id, $meeting->school_id),
                        'rating' => 4 + ($i % 2), // 4..5
                        'comments' => $feedbackComments[$i % count($feedbackComments)],
                    ]);
                }
            }

            // A follow-up for a few students.
            if ($i % 4 === 1) {
                $status = $fuStatuses[$i % count($fuStatuses)];
                PtmFollowup::create([
                    'school_id' => $meeting->school_id,
                    'ptm_meeting_id' => $meeting->id,
                    'student_id' => $inv->student_id,
                    'assigned_to' => optional($staff->get($i % max($staff->count(), 1)))->id,
                    'action_plan' => $actionPlans[$i % count($actionPlans)],
                    'due_date' => now()->addDays(7 + $i),
                    'status' => $status,
                    'completed_at' => $status === 'done' ? now() : null,
                    'created_by' => optional($author)->id,
                ]);
            }
        }
    }

    private function parentUserFor(int $studentId, int $schoolId): ?int
    {
        $email = Student::where('id', $studentId)->value('guardian_email');
        if (!$email) {
            return null;
        }

        return User::where('school_id', $schoolId)->where('user_type', 'parent')->where('email', $email)->value('id');
    }
}
