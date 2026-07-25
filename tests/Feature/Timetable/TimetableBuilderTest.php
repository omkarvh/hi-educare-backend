<?php

namespace Tests\Feature\Timetable;

use App\Http\Controllers\School\Academics\TimetableController;
use App\Models\Timetable;
use Illuminate\Support\Facades\DB;

/**
 * Phases 1–3: session scoping, breaks, elective blocks, conflict detection
 * (true time-overlap), partial-success save, and payload validation.
 */
class TimetableBuilderTest extends TimetableTestCase
{
    private function store(array $timetable, int $sectionId)
    {
        return (new TimetableController())->store($this->req([
            'section_id' => $sectionId,
            'timetable'  => $timetable,
        ]));
    }

    public function test_store_writes_session_scoped_rows(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $slot = $this->makeSlot('P1', '09:00', '10:00', 'teaching', 1);
        $subject = $this->makeSubject($class, 'Maths');
        $teacher = $this->makeTeacher();

        $this->store([
            'Monday' => [$slot->id => ['mode' => 'regular', 'subject_id' => $subject->id, 'staff_id' => $teacher->id, 'room_number' => 'R1']],
        ], $section->id);

        $row = Timetable::where('section_id', $section->id)->where('day_of_week', 'Monday')->where('time_slot_id', $slot->id)->first();
        $this->assertNotNull($row, 'Row should be written');
        $this->assertSame($this->sessionId, (int) $row->academic_session_id, 'Row must be scoped to the current session');
        $this->assertSame('R1', $row->room_number);
        $this->assertNull($row->elective_group_name);
    }

    public function test_break_slot_is_not_writable(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $break = $this->makeSlot('Lunch', '12:00', '13:00', 'break', 5);
        $subject = $this->makeSubject($class, 'Maths');
        $teacher = $this->makeTeacher();

        // Even if a payload targets a break slot, nothing should be written.
        $this->store([
            'Monday' => [$break->id => ['mode' => 'regular', 'subject_id' => $subject->id, 'staff_id' => $teacher->id]],
        ], $section->id);

        $this->assertSame(0, $this->cellCount($section->id, 'Monday', $break->id));
    }

    public function test_tampered_day_key_is_ignored(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $slot = $this->makeSlot('P1', '09:00', '10:00', 'teaching', 1);
        $subject = $this->makeSubject($class, 'Maths');
        $teacher = $this->makeTeacher();

        $this->store([
            'Funday' => [$slot->id => ['mode' => 'regular', 'subject_id' => $subject->id, 'staff_id' => $teacher->id]],
        ], $section->id);

        $this->assertSame(0, $this->cellCount($section->id, 'Funday', $slot->id));
    }

    public function test_invalid_subject_or_teacher_is_skipped(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $slot = $this->makeSlot('P1', '09:00', '10:00', 'teaching', 1);
        $teacher = $this->makeTeacher();

        // Subject belongs to a DIFFERENT class — must be rejected.
        $otherClass = $this->makeClass();
        $foreignSubject = $this->makeSubject($otherClass, 'Foreign');

        $this->store([
            'Monday' => [$slot->id => ['mode' => 'regular', 'subject_id' => $foreignSubject->id, 'staff_id' => $teacher->id]],
        ], $section->id);

        $this->assertSame(0, $this->cellCount($section->id, 'Monday', $slot->id));
    }

    public function test_elective_block_writes_parallel_rows(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $slot = $this->makeSlot('P1', '09:00', '10:00', 'teaching', 1);
        $e1 = $this->makeSubject($class, 'French', 'elective', 'Language');
        $e2 = $this->makeSubject($class, 'German', 'elective', 'Language');
        $t1 = $this->makeTeacher();
        $t2 = $this->makeTeacher();

        $this->store([
            'Monday' => [$slot->id => [
                'mode' => 'elective',
                'elective_group' => 'Language',
                'electives' => [
                    $e1->id => ['enabled' => 1, 'staff_id' => $t1->id, 'room_number' => 'L1'],
                    $e2->id => ['enabled' => 1, 'staff_id' => $t2->id, 'room_number' => 'L2'],
                ],
            ]],
        ], $section->id);

        $rows = Timetable::where('section_id', $section->id)->where('day_of_week', 'Monday')->where('time_slot_id', $slot->id)->get();
        $this->assertCount(2, $rows, 'Two parallel elective rows expected');
        $this->assertEqualsCanonicalizing([$e1->id, $e2->id], $rows->pluck('subject_id')->map(fn($i) => (int) $i)->all());
        $this->assertTrue($rows->every(fn($r) => $r->elective_group_name === 'Language'));
    }

    public function test_elective_subject_outside_chosen_group_is_rejected(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $slot = $this->makeSlot('P1', '09:00', '10:00', 'teaching', 1);
        $inGroup = $this->makeSubject($class, 'French', 'elective', 'Language');
        $otherGroup = $this->makeSubject($class, 'Painting', 'elective', 'Arts');
        $t1 = $this->makeTeacher();
        $t2 = $this->makeTeacher();

        $this->store([
            'Monday' => [$slot->id => [
                'mode' => 'elective',
                'elective_group' => 'Language',
                'electives' => [
                    $inGroup->id    => ['enabled' => 1, 'staff_id' => $t1->id],
                    $otherGroup->id => ['enabled' => 1, 'staff_id' => $t2->id], // wrong group
                ],
            ]],
        ], $section->id);

        $rows = Timetable::where('section_id', $section->id)->where('day_of_week', 'Monday')->where('time_slot_id', $slot->id)->get();
        $this->assertCount(1, $rows, 'Only the in-group elective should be written');
        $this->assertSame($inGroup->id, (int) $rows->first()->subject_id);
    }

    public function test_in_cell_duplicate_teacher_is_rejected(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $slot = $this->makeSlot('P1', '09:00', '10:00', 'teaching', 1);
        $e1 = $this->makeSubject($class, 'French', 'elective', 'Language');
        $e2 = $this->makeSubject($class, 'German', 'elective', 'Language');
        $t = $this->makeTeacher();

        // Same teacher on two parallel electives is physically impossible.
        $this->store([
            'Monday' => [$slot->id => [
                'mode' => 'elective',
                'elective_group' => 'Language',
                'electives' => [
                    $e1->id => ['enabled' => 1, 'staff_id' => $t->id],
                    $e2->id => ['enabled' => 1, 'staff_id' => $t->id],
                ],
            ]],
        ], $section->id);

        $this->assertSame(0, $this->cellCount($section->id, 'Monday', $slot->id), 'Whole cell must be skipped');
        $this->assertNotNull(session('warning'));
    }

    public function test_time_overlap_conflict_skips_cell_but_saves_clean_cell(): void
    {
        $class = $this->makeClass();
        $sectionA = $this->makeSection($class, 'A');
        $sectionB = $this->makeSection($class, 'B');
        // Two overlapping periods: 10:00-11:00 and 10:30-11:30.
        $slot1 = $this->makeSlot('P1', '10:00', '11:00', 'teaching', 1);
        $slot2 = $this->makeSlot('P2', '10:30', '11:30', 'teaching', 2);
        $subject = $this->makeSubject($class, 'Maths');
        $teacher = $this->makeTeacher();
        $freeTeacher = $this->makeTeacher();

        // Section A already books the teacher in the overlapping slot1.
        Timetable::create([
            'school_id' => $this->school->id, 'section_id' => $sectionA->id, 'academic_session_id' => $this->sessionId,
            'day_of_week' => 'Monday', 'time_slot_id' => $slot1->id, 'subject_id' => $subject->id, 'staff_id' => $teacher->id,
        ]);

        // Section B: slot2 conflicts (overlaps slot1, same teacher); slot1 is clean (free teacher).
        $this->store([
            'Monday' => [
                $slot1->id => ['mode' => 'regular', 'subject_id' => $subject->id, 'staff_id' => $freeTeacher->id],
                $slot2->id => ['mode' => 'regular', 'subject_id' => $subject->id, 'staff_id' => $teacher->id],
            ],
        ], $sectionB->id);

        $this->assertSame(1, $this->cellCount($sectionB->id, 'Monday', $slot1->id), 'Clean cell should save');
        $this->assertSame(0, $this->cellCount($sectionB->id, 'Monday', $slot2->id), 'Overlapping conflict cell should be skipped');
        $this->assertStringContainsString('already teaching', session('warning'));
    }

    public function test_check_conflict_endpoint_detects_teacher_and_room(): void
    {
        $class = $this->makeClass();
        $sectionA = $this->makeSection($class, 'A');
        $sectionB = $this->makeSection($class, 'B');
        $slot = $this->makeSlot('P1', '09:00', '10:00', 'teaching', 1);
        $subject = $this->makeSubject($class, 'Maths');
        $teacher = $this->makeTeacher();

        Timetable::create([
            'school_id' => $this->school->id, 'section_id' => $sectionA->id, 'academic_session_id' => $this->sessionId,
            'day_of_week' => 'Monday', 'time_slot_id' => $slot->id, 'subject_id' => $subject->id,
            'staff_id' => $teacher->id, 'room_number' => 'Lab-1',
        ]);

        // Teacher conflict
        $resp = (new TimetableController())->checkConflict($this->req([
            'section_id' => $sectionB->id, 'day' => 'Monday', 'time_slot_id' => $slot->id, 'staff_id' => $teacher->id,
        ]))->getData(true);
        $this->assertNotNull($resp['teacher'], 'Teacher clash should be reported');

        // Room conflict
        $resp2 = (new TimetableController())->checkConflict($this->req([
            'section_id' => $sectionB->id, 'day' => 'Monday', 'time_slot_id' => $slot->id, 'room_number' => 'Lab-1',
        ]))->getData(true);
        $this->assertNotNull($resp2['room'], 'Room clash should be reported');

        // No clash for an unrelated room / no teacher
        $resp3 = (new TimetableController())->checkConflict($this->req([
            'section_id' => $sectionB->id, 'day' => 'Monday', 'time_slot_id' => $slot->id, 'room_number' => 'Room-X',
        ]))->getData(true);
        $this->assertNull($resp3['room']);
    }
}
