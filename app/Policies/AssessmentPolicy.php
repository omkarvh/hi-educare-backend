<?php

namespace App\Policies;

use App\Models\Assessment;
use App\Models\User;

/**
 * Row-level access for assessments. Capability (can this user do X at all) is
 * gated by route permission middleware; this policy adds the *which rows*
 * dimension: admins/coordinators see everything in their school, teachers are
 * scoped to assessments they created.
 *
 * Teacher class/subject scoping (via Timetable) lands with TeacherScopeResolver
 * in P1; until then ownership (`created_by`) is the scope.
 */
class AssessmentPolicy
{
    /** Admins & coordinators (anyone who may publish) see all rows in the school. */
    protected function actsAsAdmin(User $user): bool
    {
        return $user->can('assessment.marks.publish');
    }

    /** A teacher owns the assessment they created. */
    protected function owns(User $user, Assessment $assessment): bool
    {
        return $user->staff && (int) $assessment->created_by === (int) $user->staff->id;
    }

    public function viewAny(User $user): bool
    {
        return $user->can('assessment.dashboard.view');
    }

    public function view(User $user, Assessment $assessment): bool
    {
        if (!$user->can('assessment.report.view') && !$user->can('assessment.manage')) {
            return false;
        }

        return $this->actsAsAdmin($user) || $this->owns($user, $assessment);
    }

    public function create(User $user): bool
    {
        return $user->can('assessment.manage');
    }

    public function update(User $user, Assessment $assessment): bool
    {
        if (!$user->can('assessment.manage')) {
            return false;
        }

        return $this->actsAsAdmin($user) || $this->owns($user, $assessment);
    }

    public function delete(User $user, Assessment $assessment): bool
    {
        return $this->update($user, $assessment);
    }

    public function enterMarks(User $user, Assessment $assessment): bool
    {
        if (!$user->can('assessment.marks.enter')) {
            return false;
        }

        return $this->actsAsAdmin($user) || $this->owns($user, $assessment);
    }
}
