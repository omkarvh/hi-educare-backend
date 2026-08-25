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
 * classes / subjects / sections they are assigned in section_subject_staff,
 * plus every section they head as class coordinator or section in-charge.
 * Admins see everything in their school. Subjects are tied to a class via the
 * class_subject pivot so the two dropdowns always agree.
 */
trait ScopesAssessmentAudience
{
    protected function scopedToOwnClasses(User $user): bool
    {
        return !$user->can('assessment.marks.publish') && $user->staff !== null;
    }

    /**
     * Section IDs the staff member may assess: the ones they teach a subject in
     * (section_subject_staff) plus the ones they supervise. Supervision used to
     * be ignored here, which left a section in-charge holding
     * `assessment.marks.enter` with every dropdown empty.
     */
    protected function teacherSectionIds(int $staffId): Collection
    {
        $staff = \App\Models\Staff::find($staffId);

        if (!$staff) {
            return collect();
        }

        return $staff->getGradableSectionIds();
    }

    /** Classes the user may pick: their assigned classes, or all for admins. */
    protected function classesForUser(User $user): Collection
    {
        // orderedByLevel(), not orderBy('name'): the school's own class order
        // (Nursery → KG → Class I → XII), which every Assessment tab inherits
        // from this one query. See docs/class-ordering-consistency-plan.md.
        $query = SchoolClass::orderedByLevel();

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
                ->pluck('subject_id');

            // Every subject taught in a section they supervise is theirs to
            // assess, not just the ones they personally teach.
            $supervised = $user->staff->getSupervisedSectionIds();
            if ($supervised->isNotEmpty()) {
                $subjectIds = $subjectIds->merge(
                    DB::table('section_subject_staff')
                        ->whereIn('section_id', $supervised)
                        ->pluck('subject_id')
                );
            }

            $query->whereIn('id', $subjectIds->unique());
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
            $supervised = $user->staff->getSupervisedSectionIds()->intersect($sectionIds);

            // Supervising any section of the class means the whole class_subject
            // mapping is in scope — skip the personal-subject narrowing.
            if ($supervised->isEmpty()) {
                $teacherSubjectIds = DB::table('section_subject_staff')
                    ->where('staff_id', $user->staff->id)
                    ->whereIn('section_id', $sectionIds)
                    ->pluck('subject_id');
                $query->whereIn('id', $teacherSubjectIds);
            }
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
