<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Staff\Concerns;

use App\Models\OnlineExam;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Module gate + teacher scope for the staff app's online-exam surface.
 *
 * Two jobs, both of which every action in this feature needs:
 *
 *  1. The module check, in the `module_disabled` shape the Flutter repositories
 *     key off — the same convention as ChecksAssessmentModule. Route-level
 *     `module:online_exam` middleware returns a 403 body the app does not
 *     recognise, so it is done per action instead.
 *
 *  2. The class scope. A teacher sees only the classes they are allotted
 *     (`Staff::getAllottedClassIds()`); a school admin using the staff app sees
 *     the whole school. This is exactly the `?array $classIds` hook every
 *     OnlineExamDashboardService method was built to take, so scoping the
 *     dashboard is passing one argument rather than rewriting the queries.
 *
 * `null` means unscoped — do NOT confuse it with an empty array, which is a
 * teacher allotted nothing and must see nothing rather than everything. That
 * distinction is the whole reason this returns `?array` and not `array`.
 */
trait ScopesOnlineExams
{
    protected function ensureOnlineExamModule(Request $request): void
    {
        $school = $request->user()?->school;

        if (!$school || !$school->isModuleEnabled('online_exam')) {
            abort(response()->json([
                'error'   => 'module_disabled',
                'message' => 'The Online Exams module is currently disabled for your school.',
            ], 403));
        }
    }

    /**
     * Which classes this user may see, or null for "all of them".
     *
     * @return array<int, int>|null
     */
    protected function scopedClassIds(Request $request): ?array
    {
        $user = $request->user();

        if ($this->seesWholeSchool($user)) {
            return null;
        }

        $staff = $user?->staff;

        // A teacher with no allotment gets an empty array, not null: they teach
        // nothing, so they see nothing. Returning null here would hand them the
        // entire school.
        return $staff
            ? $staff->getAllottedClassIds()->map(fn ($id) => (int) $id)->values()->all()
            : [];
    }

    /**
     * A school admin driving the staff app is still an admin — the same
     * behaviour NoticeController and ExamMarksController already have.
     */
    protected function seesWholeSchool(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return in_array($user->user_type, ['school_admin', 'admin'], true)
            || $user->can('exam.online_exam.settings');
    }

    /**
     * Refuse a paper outside the caller's classes.
     *
     * A paper reaches a class two ways since P2 — its own `school_class_id`
     * (legacy, and still what every paper carries) or a schedule target. Both
     * count: a teacher scheduled to run someone else's paper for their own
     * class must be able to open it.
     *
     * 404 rather than 403 on purpose: a teacher has no business learning that a
     * paper exists for a class they do not teach.
     */
    protected function guardExam(Request $request, OnlineExam $exam): void
    {
        $classIds = $this->scopedClassIds($request);

        if ($classIds === null) {
            return;
        }

        if (in_array((int) $exam->school_class_id, $classIds, true)) {
            return;
        }

        $targeted = $exam->schedules()
            ->whereHas('targets', fn ($q) => $q->whereIn('school_class_id', $classIds))
            ->exists();

        if (!$targeted) {
            abort(404);
        }
    }

    /**
     * The same rule as an Eloquent filter, for list queries.
     *
     * @param  array<int, int>|null $classIds
     */
    protected function applyClassScope($query, ?array $classIds)
    {
        if ($classIds === null) {
            return $query;
        }

        return $query->where(function ($q) use ($classIds) {
            $q->whereIn('school_class_id', $classIds)
                ->orWhereHas(
                    'schedules.targets',
                    fn ($t) => $t->whereIn('school_class_id', $classIds)
                );
        });
    }
}
