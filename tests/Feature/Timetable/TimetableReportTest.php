<?php

namespace Tests\Feature\Timetable;

use App\Http\Controllers\School\Academics\TimetableController;
use App\Http\Controllers\School\Academics\TimetableReportController;
use App\Models\Timetable;
use App\Models\User;

/**
 * Phase 4: teacher schedule view, workload, free-teacher finder, printable
 * exports, and the optional load rules (max periods/day, consecutive periods).
 */
class TimetableReportTest extends TimetableTestCase
{
    private function bookPeriod($section, $slot, $subject, $teacher, string $day): Timetable
    {
        return Timetable::create([
            'school_id' => $this->school->id, 'section_id' => $section->id, 'academic_session_id' => $this->sessionId,
            'day_of_week' => $day, 'time_slot_id' => $slot->id, 'subject_id' => $subject->id, 'staff_id' => $teacher->id,
        ]);
    }

    private function store(array $timetable, int $sectionId)
    {
        return (new TimetableController())->store($this->req(['section_id' => $sectionId, 'timetable' => $timetable]));
    }

    /** Re-authenticate after mutating school settings so the controller reads fresh values. */
    private function setLoadRules(?int $perDay, ?int $consecutive): void
    {
        $this->school->update([
            'timetable_max_periods_per_day' => $perDay,
            'timetable_max_consecutive_periods' => $consecutive,
        ]);
        $this->admin = User::find($this->admin->id);
        $this->actingAs($this->admin);
    }

    public function test_workload_counts_periods_per_week(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $subject = $this->makeSubject($class, 'Maths');
        $teacher = $this->makeTeacher();
        $slot1 = $this->makeSlot('P1', '09:00', '10:00', 'teaching', 1);
        $slot2 = $this->makeSlot('P2', '10:00', '11:00', 'teaching', 2);

        $this->bookPeriod($section, $slot1, $subject, $teacher, 'Monday');
        $this->bookPeriod($section, $slot2, $subject, $teacher, 'Monday');
        $this->bookPeriod($section, $slot1, $subject, $teacher, 'Tuesday');

        $view = (new TimetableReportController())->teachers($this->req([], 'GET'));
        $workload = $view->getData()['workload'];

        $this->assertSame(3, (int) ($workload[$teacher->id] ?? 0));
    }

    public function test_teacher_schedule_grid_contains_booked_period(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $subject = $this->makeSubject($class, 'Science');
        $teacher = $this->makeTeacher();
        $slot = $this->makeSlot('P1', '09:00', '10:00', 'teaching', 1);
        $this->bookPeriod($section, $slot, $subject, $teacher, 'Monday');

        $req = $this->req(['staff_id' => $teacher->id], 'GET');
        $data = (new TimetableReportController())->teachers($req)->getData();

        $this->assertNotNull($data['selectedTeacher']);
        $cell = $data['grid']->get('Monday-' . $slot->id);
        $this->assertNotNull($cell, 'Teacher grid should contain the booked Monday period');
        $this->assertSame('Science', $cell->first()->subject->name);
    }

    public function test_free_teacher_finder_excludes_busy_includes_free(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $subject = $this->makeSubject($class, 'Maths');
        $busy = $this->makeTeacher('Busy');
        $free = $this->makeTeacher('Free');
        $slot = $this->makeSlot('P1', '09:00', '10:00', 'teaching', 1);

        $this->bookPeriod($section, $slot, $subject, $busy, 'Monday');

        $resp = (new TimetableReportController())->freeTeachers($this->req([
            'day' => 'Monday', 'time_slot_id' => $slot->id,
        ], 'GET'))->getData(true);

        $ids = collect($resp['free'])->pluck('id')->all();
        $this->assertContains($free->id, $ids, 'Free teacher should be listed');
        $this->assertNotContains($busy->id, $ids, 'Busy teacher must be excluded');
    }

    public function test_print_class_and_master_render_html(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class, 'A');
        $subject = $this->makeSubject($class, 'Geography');
        $teacher = $this->makeTeacher();
        $slot = $this->makeSlot('P1', '09:00', '10:00', 'teaching', 1);
        $this->bookPeriod($section, $slot, $subject, $teacher, 'Monday');

        $classHtml = (new TimetableReportController())->printClass($this->req(['section_id' => $section->id], 'GET'))->getContent();
        $this->assertStringContainsString('Geography', $classHtml);
        $this->assertStringContainsString('Class Timetable', $classHtml);

        $masterHtml = (new TimetableReportController())->master($this->req([], 'GET'))->getContent();
        $this->assertStringContainsString('Master Timetable', $masterHtml);
        $this->assertStringContainsString('Geography', $masterHtml);
    }

    public function test_load_rule_max_periods_per_day_skips_excess(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $subject = $this->makeSubject($class, 'Maths');
        $teacher = $this->makeTeacher();
        $slot1 = $this->makeSlot('P1', '09:00', '10:00', 'teaching', 1);
        $slot2 = $this->makeSlot('P2', '10:00', '11:00', 'teaching', 2);

        $this->setLoadRules(1, null); // max 1 period/day per teacher

        $this->store([
            'Monday' => [
                $slot1->id => ['mode' => 'regular', 'subject_id' => $subject->id, 'staff_id' => $teacher->id],
                $slot2->id => ['mode' => 'regular', 'subject_id' => $subject->id, 'staff_id' => $teacher->id],
            ],
        ], $section->id);

        $this->assertSame(1, $this->cellCount($section->id, 'Monday', $slot1->id));
        $this->assertSame(0, $this->cellCount($section->id, 'Monday', $slot2->id));
        $this->assertStringContainsString('over 1 periods', session('warning'));
    }

    public function test_load_rule_max_consecutive_periods_skips(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $subject = $this->makeSubject($class, 'Maths');
        $teacher = $this->makeTeacher();
        // Place these after any seeded slots, contiguous, so they form a real consecutive
        // run in the school-wide period ordering used by the load rule.
        $slot1 = $this->makeSlot('L1', '16:00', '17:00', 'teaching', 91);
        $slot2 = $this->makeSlot('L2', '17:00', '18:00', 'teaching', 92);
        $slot3 = $this->makeSlot('L3', '18:00', '19:00', 'teaching', 93);

        $this->setLoadRules(null, 2); // max 2 consecutive

        $this->store([
            'Monday' => [
                $slot1->id => ['mode' => 'regular', 'subject_id' => $subject->id, 'staff_id' => $teacher->id],
                $slot2->id => ['mode' => 'regular', 'subject_id' => $subject->id, 'staff_id' => $teacher->id],
                $slot3->id => ['mode' => 'regular', 'subject_id' => $subject->id, 'staff_id' => $teacher->id],
            ],
        ], $section->id);

        $this->assertSame(1, $this->cellCount($section->id, 'Monday', $slot1->id));
        $this->assertSame(1, $this->cellCount($section->id, 'Monday', $slot2->id));
        $this->assertSame(0, $this->cellCount($section->id, 'Monday', $slot3->id), 'Third consecutive period must be skipped');
        $this->assertStringContainsString('consecutive', session('warning'));
    }

    public function test_update_rules_persists_to_school(): void
    {
        (new TimetableController())->updateRules($this->req([
            'timetable_max_periods_per_day' => 6,
            'timetable_max_consecutive_periods' => 3,
        ]));

        $this->school->refresh();
        $this->assertSame(6, (int) $this->school->timetable_max_periods_per_day);
        $this->assertSame(3, (int) $this->school->timetable_max_consecutive_periods);
    }
}
