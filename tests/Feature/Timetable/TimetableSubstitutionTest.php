<?php

namespace Tests\Feature\Timetable;

use App\Http\Controllers\Api\V1\Parent\TimetableController as ParentApiTimetable;
use App\Http\Controllers\Api\V1\Staff\DashboardController;
use App\Http\Controllers\School\Academics\SubstitutionController;
use App\Models\Timetable;
use App\Models\TimetableSubstitution;
use Carbon\Carbon;

/**
 * Phase 4 substitution / cover, its surfacing in the staff "today" dashboard,
 * and Phase 2 per-student elective resolution in the Parent API.
 */
class TimetableSubstitutionTest extends TimetableTestCase
{
    private function bookPeriod($section, $slot, $subject, $teacher, string $day, ?string $group = null): Timetable
    {
        return Timetable::create([
            'school_id' => $this->school->id, 'section_id' => $section->id, 'academic_session_id' => $this->sessionId,
            'day_of_week' => $day, 'time_slot_id' => $slot->id, 'subject_id' => $subject->id,
            'staff_id' => $teacher->id, 'elective_group_name' => $group,
        ]);
    }

    private function storeCover(string $date, int $absentId, array $assignments)
    {
        return (new SubstitutionController())->store($this->req([
            'date' => $date, 'original_staff_id' => $absentId, 'assignments' => $assignments, 'reason' => 'sick leave',
        ]));
    }

    public function test_store_cover_assigns_substitute(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $subject = $this->makeSubject($class, 'Maths');
        $absent = $this->makeTeacher('Absent');
        $cover = $this->makeTeacher('Cover');
        $slot = $this->makeSlot('P1', '09:00', '10:00', 'teaching', 1);

        $date = Carbon::parse('next monday')->toDateString();
        $period = $this->bookPeriod($section, $slot, $subject, $absent, 'Monday');

        $this->storeCover($date, $absent->id, [$period->id => $cover->id]);

        $this->assertDatabaseHas('timetable_substitutions', [
            'timetable_id' => $period->id, 'date' => $date,
            'original_staff_id' => $absent->id, 'substitute_staff_id' => $cover->id,
        ]);
    }

    public function test_busy_substitute_is_rejected(): void
    {
        $class = $this->makeClass();
        $sectionA = $this->makeSection($class, 'A');
        $sectionB = $this->makeSection($class, 'B');
        $subject = $this->makeSubject($class, 'Maths');
        $absent = $this->makeTeacher('Absent');
        $cover = $this->makeTeacher('Cover');
        $slot = $this->makeSlot('P1', '09:00', '10:00', 'teaching', 1);

        $date = Carbon::parse('next monday')->toDateString();
        $period = $this->bookPeriod($sectionA, $slot, $subject, $absent, 'Monday');
        // The cover teacher already has their own class at the same time on Mondays.
        $this->bookPeriod($sectionB, $slot, $subject, $cover, 'Monday');

        $this->storeCover($date, $absent->id, [$period->id => $cover->id]);

        $this->assertDatabaseMissing('timetable_substitutions', ['timetable_id' => $period->id, 'date' => $date]);
        $this->assertStringContainsString('already teaching', session('warning'));
    }

    public function test_destroy_removes_cover(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $subject = $this->makeSubject($class, 'Maths');
        $absent = $this->makeTeacher('Absent');
        $cover = $this->makeTeacher('Cover');
        $slot = $this->makeSlot('P1', '09:00', '10:00', 'teaching', 1);
        $period = $this->bookPeriod($section, $slot, $subject, $absent, 'Monday');

        $sub = TimetableSubstitution::create([
            'school_id' => $this->school->id, 'academic_session_id' => $this->sessionId,
            'timetable_id' => $period->id, 'date' => Carbon::parse('next monday')->toDateString(),
            'original_staff_id' => $absent->id, 'substitute_staff_id' => $cover->id,
        ]);

        (new SubstitutionController())->destroy($sub);
        $this->assertDatabaseMissing('timetable_substitutions', ['id' => $sub->id]);
    }

    public function test_staff_today_drops_covered_and_adds_cover(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $subject = $this->makeSubject($class, 'History');
        $absent = $this->makeTeacher('Absent');
        $cover = $this->makeTeacher('Cover');

        $today = Carbon::today();
        $weekday = $today->format('l');
        $slot = $this->makeSlot('P1', '09:00', '10:00', 'teaching', 1);
        $period = $this->bookPeriod($section, $slot, $subject, $absent, $weekday);

        TimetableSubstitution::create([
            'school_id' => $this->school->id, 'academic_session_id' => $this->sessionId,
            'timetable_id' => $period->id, 'date' => $today->toDateString(),
            'original_staff_id' => $absent->id, 'substitute_staff_id' => $cover->id,
        ]);

        // Absent teacher: the covered period drops off today's schedule.
        $absentData = $this->dashboardFor($absent->user)['data'];
        $this->assertEmpty(
            collect($absentData['todays_schedule'])->where('subject', 'History')->where('is_substitute', false),
            'Covered-out period should not appear for the absent teacher'
        );

        // Cover teacher: the period appears flagged as a substitution.
        $coverData = $this->dashboardFor($cover->user)['data'];
        $coverRow = collect($coverData['todays_schedule'])->firstWhere('subject', 'History');
        $this->assertNotNull($coverRow, 'Cover period should appear for the substitute');
        $this->assertTrue($coverRow['is_substitute']);
    }

    private function dashboardFor($user): array
    {
        $this->actingAs($user);
        $req = \Illuminate\Http\Request::create('/', 'GET');
        $req->setUserResolver(fn () => $user);
        return (new DashboardController())->index($req)->getData(true);
    }

    // ---------------- Phase 2: per-student elective resolution (Parent API) ----------------

    public function test_parent_api_resolves_students_chosen_elective(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $slot = $this->makeSlot('P1', '09:00', '10:00', 'teaching', 1);
        $french = $this->makeSubject($class, 'French', 'elective', 'Language');
        $german = $this->makeSubject($class, 'German', 'elective', 'Language');
        $t1 = $this->makeTeacher();
        $t2 = $this->makeTeacher();

        $this->bookPeriod($section, $slot, $french, $t1, 'Monday', 'Language');
        $this->bookPeriod($section, $slot, $german, $t2, 'Monday', 'Language');

        $student = $this->makeStudent($section);
        $this->enrollElective($student, $german); // student takes German

        $data = $this->parentApi($student->id);
        $monday = collect($data['Monday'] ?? []);
        $this->assertCount(1, $monday, 'Student should see exactly one resolved subject for the elective period');
        $this->assertSame('German', $monday->first()['subject']);
    }

    public function test_parent_api_shows_placeholder_when_elective_unassigned(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $slot = $this->makeSlot('P1', '09:00', '10:00', 'teaching', 1);
        $french = $this->makeSubject($class, 'French', 'elective', 'Language');
        $german = $this->makeSubject($class, 'German', 'elective', 'Language');
        $t1 = $this->makeTeacher();
        $t2 = $this->makeTeacher();

        $this->bookPeriod($section, $slot, $french, $t1, 'Monday', 'Language');
        $this->bookPeriod($section, $slot, $german, $t2, 'Monday', 'Language');

        $student = $this->makeStudent($section); // no elective chosen

        $data = $this->parentApi($student->id);
        $monday = collect($data['Monday'] ?? []);
        $this->assertCount(1, $monday);
        $this->assertStringContainsString('Elective: Language', $monday->first()['subject']);
    }

    private function parentApi(int $studentId): array
    {
        $req = $this->req(['student_id' => $studentId], 'GET');
        return (new ParentApiTimetable())->index($req)->getData(true)['data'] ?? [];
    }
}
