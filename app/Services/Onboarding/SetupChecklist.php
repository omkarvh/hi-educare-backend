<?php

namespace App\Services\Onboarding;

use App\Models\School;

/**
 * What "this school is actually set up" means, in one place.
 *
 * Three things need to agree on this and previously did not:
 *   - the wizard, deciding which step to resume on,
 *   - OnboardingController::complete(), deciding whether onboarding may be marked done
 *     (it used to accept ANY school, so a school with no session, no classes and no
 *     subjects could be flagged "onboarded" and would never be offered the wizard again),
 *   - the dashboard, deciding whether to nag.
 *
 * Items are ordered: the first incomplete REQUIRED item is where the wizard resumes.
 */
class SetupChecklist
{
    /**
     * @return array<int, array{key: string, label: string, hint: string, done: bool, required: bool, route: string|null}>
     */
    public function for(School $school): array
    {
        $hasSession = $school->academicSessions()->where('is_current', true)->exists();

        return [
            [
                'key' => 'session',
                'label' => 'Academic session',
                'hint' => 'Everything else — attendance, exams, fees — hangs off the current session.',
                'done' => $hasSession,
                'required' => true,
                'route' => 'school.academic-sessions.index',
            ],
            [
                'key' => 'profile',
                'label' => 'School profile & logo',
                'hint' => 'Your logo appears on receipts, ID cards and the parent app.',
                'done' => (bool) $school->logo,
                'required' => false,
                'route' => null,
            ],
            [
                'key' => 'classes',
                'label' => 'Classes & sections',
                'hint' => 'You cannot admit a student without a class to admit them into.',
                'done' => $school->schoolClasses()->exists(),
                'required' => true,
                'route' => 'school.classes.index',
            ],
            [
                'key' => 'subjects',
                'label' => 'Subjects',
                'hint' => 'Needed before you can build a timetable or enter marks.',
                'done' => $school->subjects()->exists(),
                'required' => false,
                'route' => 'school.subjects.index',
            ],
            [
                'key' => 'grades',
                'label' => 'Grading scale',
                'hint' => 'Marks cannot be converted into grades on a report card without this.',
                'done' => $school->grades()->exists(),
                'required' => false,
                'route' => 'school.grades.index',
            ],
            [
                'key' => 'fee_types',
                'label' => 'Fee heads',
                'hint' => 'Tuition, transport, exam fees — required before you can collect anything.',
                'done' => $school->feeTypes()->exists(),
                'required' => false,
                'route' => 'school.fee-types.index',
            ],
            [
                'key' => 'students',
                'label' => 'Students',
                'hint' => 'Admit your first students, or bulk-import them from a spreadsheet.',
                'done' => $school->students()->exists(),
                'required' => false,
                'route' => 'school.students.index',
            ],
            [
                'key' => 'staff',
                'label' => 'Staff',
                'hint' => 'Add teachers so they can take attendance and enter marks.',
                'done' => $school->staff()->exists(),
                'required' => false,
                'route' => 'school.staff.index',
            ],
        ];
    }

    /**
     * May onboarding be marked complete? Requires the items the school genuinely cannot
     * operate without — not merely that the admin clicked through to the last screen.
     */
    public function canComplete(School $school): bool
    {
        foreach ($this->for($school) as $item) {
            if ($item['required'] && ! $item['done']) {
                return false;
            }
        }

        return true;
    }

    /** Percentage of all checklist items done (0-100). */
    public function progress(School $school): int
    {
        $items = $this->for($school);
        $done = count(array_filter($items, fn ($i) => $i['done']));

        return (int) round($done / max(1, count($items)) * 100);
    }

    /** @return array<int, array{key: string, label: string, hint: string, done: bool, required: bool, route: string|null}> */
    public function remaining(School $school): array
    {
        return array_values(array_filter($this->for($school), fn ($i) => ! $i['done']));
    }
}
