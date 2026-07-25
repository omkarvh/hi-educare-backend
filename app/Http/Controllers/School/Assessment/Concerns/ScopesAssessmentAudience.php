<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Assessment\Concerns;

use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Shared audience scoping for the Assessment module's forms and reports.
 *
 * A "scoped teacher" (someone who can't publish marks) is limited to the
 * classes / subjects / sections they are assigned in section_subject_staff.
 * Admins & coordinators see everything in their school. Subjects are tied to a
 * class via the class_subject pivot so the two dropdowns always agree.
 */
trait ScopesAssessmentAudience
{
    protected function scopedToOwnClasses(User $user): bool
    {
        return !$user->can('assessment.marks.publish') && $user->staff !== null;
    }

    /** Section IDs the staff member teaches (section_subject_staff). */
    protected function teacherSectionIds(int $staffId): Collection
    {
        return DB::table('section_subject_staff')
            ->where('staff_id', $staffId)
            ->pluck('section_id')
            ->unique()
            ->values();
    }

    /** Classes the user may pick: their assigned classes, or all for admins. */
    protected function classesForUser(User $user): Collection
    {
        $query = SchoolClass::orderBy('name');

        if ($this->scopedToOwnClasses($user)) {
            $classIds = Section::whereIn('id', $this->teacherSectionIds($user->staff->id))
                ->pluck('school_class_id')
                ->unique();
            $query->whereIn('id', $classIds);
        }

        return $query->get();
    }

    /** Flat subject list (e.g. a browse filter where "all classes" is valid) — teacher-scoped. */
    protected function subjectsForUser(User $user): Collection
    {
        $query = Subject::orderBy('name');

        if ($this->scopedToOwnClasses($user)) {
            $subjectIds = DB::table('section_subject_staff')
                ->where('staff_id', $user->staff->id)
                ->pluck('subject_id')
                ->unique();
            $query->whereIn('id', $subjectIds);
        }

        return $query->get();
    }

    /**
     * Subjects valid for a class: those mapped via class_subject, further
     * narrowed to the teacher's taught subjects when scoped. When a class has no
     * class_subject mapping, fall back to all (admins) so the module still works.
     */
    protected function subjectsForClass(User $user, ?int $classId): Collection
    {
        if (!$classId) {
            return collect();
        }

        $query = Subject::orderBy('name');

        $mappedIds = DB::table('class_subject')
            ->where('school_class_id', $classId)
            ->pluck('subject_id');

        if ($mappedIds->isNotEmpty()) {
            $query->whereIn('id', $mappedIds);
        }

        if ($this->scopedToOwnClasses($user)) {
            $sectionIds = Section::where('school_class_id', $classId)->pluck('id');
            $teacherSubjectIds = DB::table('section_subject_staff')
                ->where('staff_id', $user->staff->id)
                ->whereIn('section_id', $sectionIds)
                ->pluck('subject_id');
            $query->whereIn('id', $teacherSubjectIds);
        }

        return $query->get();
    }

    /** Sections of a class, narrowed to the teacher's assigned sections. */
    protected function sectionsForClass(User $user, ?int $classId): Collection
    {
        if (!$classId) {
            return collect();
        }

        $query = Section::where('school_class_id', $classId)->orderBy('name');

        if ($this->scopedToOwnClasses($user)) {
            $query->whereIn('id', $this->teacherSectionIds($user->staff->id));
        }

        return $query->get();
    }
}
