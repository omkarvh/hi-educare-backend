<?php

namespace Tests\Feature\Exam;

use App\Http\Controllers\School\Exam\ExamMarksController;
use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\ExamMarkDistribution;
use App\Models\ExamType;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Staff;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Timetable;
use Illuminate\Http\Request;
use Tests\Feature\Timetable\TimetableTestCase;

/**
 * Phase 3 — marks integrity & RBAC:
 *  - locked distributions are read-only (saveAjax 423)
 *  - teachers may only edit subjects they teach (saveAjax 403)
 *  - submit → teacher read-only; admin lock/unlock lifecycle
 */
class ExamMarksLockTest extends TimetableTestCase
{
    private function scenario(): array
    {
        $class   = $this->makeClass();
        $section = $this->makeSection($class);
        $subject = $this->makeSubject($class, 'Maths');
        $type    = ExamType::create(['school_id' => $this->school->id, 'name' => 'Theory', 'abbreviation' => 'TH']);
        $exam    = Exam::create([
            'school_id' => $this->school->id, 'academic_session_id' => $this->sessionId,
            'name' => 'Exam ' . uniqid(), 'start_date' => now()->toDateString(), 'end_date' => now()->addDay()->toDateString(),
        ]);
        $dist = ExamMarkDistribution::create([
            'school_id' => $this->school->id, 'exam_id' => $exam->id, 'school_class_id' => $class->id,
            'subject_id' => $subject->id, 'exam_type_id' => $type->id, 'max_marks' => 100, 'passing_marks' => 33,
        ]);
        $student = $this->makeStudent($section);

        return compact('class', 'section', 'subject', 'exam', 'dist', 'student');
    }

    private function reqAs($user, array $data): Request
    {
        $this->actingAs($user);
        $r = Request::create('/', 'POST', $data);
        $r->setUserResolver(fn () => $user);
        return $r;
    }

    private function saveData(array $s, $marks = 50): array
    {
        return [
            'student_id'      => $s['student']->id,
            'distribution_id' => $s['dist']->id,
            'marks_obtained'  => $marks,
            'attendance'      => 'present',
        ];
    }

    private function mapTeacher(Staff $teacher, array $s): void
    {
        $slot = $this->makeSlot('P1-' . uniqid(), '09:00', '09:45');
        Timetable::create([
            'section_id'          => $s['section']->id,
            'academic_session_id' => $this->sessionId,
            'subject_id'          => $s['subject']->id,
            'staff_id'            => $teacher->id,
            'time_slot_id'        => $slot->id,
            'day_of_week'         => 'Monday',
        ]);
    }

    public function test_locked_distribution_is_read_only(): void
    {
        $s = $this->scenario();
        $s['dist']->update(['locked_at' => now()]);

        $resp = (new ExamMarksController())->saveAjax($this->reqAs($this->admin, $this->saveData($s)));
        $this->assertSame(423, $resp->getStatusCode());
    }

    public function test_teacher_cannot_edit_unassigned_subject_but_can_when_assigned(): void
    {
        $s = $this->scenario();
        $teacher = $this->makeTeacher();
        $teacherUser = $teacher->user;

        // Not assigned to teach this subject → forbidden.
        $denied = (new ExamMarksController())->saveAjax($this->reqAs($teacherUser, $this->saveData($s)));
        $this->assertSame(403, $denied->getStatusCode());

        // Map the teacher to this subject/section, then it succeeds.
        $this->actingAs($this->admin);
        $this->mapTeacher($teacher, $s);

        $ok = (new ExamMarksController())->saveAjax($this->reqAs($teacherUser, $this->saveData($s, 70)));
        $this->assertSame(200, $ok->getStatusCode());
        $this->assertDatabaseHas('exam_marks', [
            'exam_mark_distribution_id' => $s['dist']->id,
            'student_id'                => $s['student']->id,
            'marks_obtained'            => 70,
        ]);
    }

    public function test_submit_makes_teacher_read_only_then_admin_lock_unlock(): void
    {
        $s = $this->scenario();
        $teacher = $this->makeTeacher();
        $teacherUser = $teacher->user;
        $this->mapTeacher($teacher, $s);

        $controller = new ExamMarksController();
        $scopeData = ['exam_id' => $s['exam']->id, 'class_id' => $s['class']->id, 'subject_id' => $s['subject']->id];

        // Teacher submits → distribution gets submitted_at, and teacher edits are blocked.
        $controller->submit($this->reqAs($teacherUser, $scopeData));
        $this->assertNotNull($s['dist']->fresh()->submitted_at);

        $blocked = $controller->saveAjax($this->reqAs($teacherUser, $this->saveData($s, 80)));
        $this->assertSame(423, $blocked->getStatusCode());

        // Admin locks → even admin edits are blocked.
        $controller->lock($this->reqAs($this->admin, $scopeData));
        $this->assertNotNull($s['dist']->fresh()->locked_at);
        $lockedResp = $controller->saveAjax($this->reqAs($this->admin, $this->saveData($s, 80)));
        $this->assertSame(423, $lockedResp->getStatusCode());

        // Admin unlocks (reopen) → editing resumes and submit flag cleared.
        $controller->unlock($this->reqAs($this->admin, $scopeData));
        $fresh = $s['dist']->fresh();
        $this->assertNull($fresh->locked_at);
        $this->assertNull($fresh->submitted_at);
        $reopened = $controller->saveAjax($this->reqAs($this->admin, $this->saveData($s, 88)));
        $this->assertSame(200, $reopened->getStatusCode());
    }
}
