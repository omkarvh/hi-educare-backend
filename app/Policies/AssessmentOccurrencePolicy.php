<?php

namespace App\Policies;

use App\Models\AssessmentOccurrence;
use App\Models\User;

/**
 * Row-level access for a single dated sitting. Delegates row-scoping to the
 * parent assessment (admins/coordinators see all; teachers see their own),
 * and owns the publish capability gate.
 */
class AssessmentOccurrencePolicy
{
    protected function actsAsAdmin(User $user): bool
    {
        return $user->can('assessment.marks.publish');
    }

    protected function owns(User $user, AssessmentOccurrence $occurrence): bool
    {
        return $user->staff
            && (int) optional($occurrence->assessment)->created_by === (int) $user->staff->id;
    }

    public function view(User $user, AssessmentOccurrence $occurrence): bool
    {
        if (!$user->can('assessment.report.view') && !$user->can('assessment.manage')) {
            return false;
        }

        return $this->actsAsAdmin($user) || $this->owns($user, $occurrence);
    }

    /** Enter marks — only while the sitting is not locked (published/cancelled). */
    public function enterMarks(User $user, AssessmentOccurrence $occurrence): bool
    {
        if (!$user->can('assessment.marks.enter') || $occurrence->isLocked()) {
            return false;
        }

        return $this->actsAsAdmin($user) || $this->owns($user, $occurrence);
    }

    /** Publish / unpublish — admin/coordinator capability only. */
    public function publish(User $user, AssessmentOccurrence $occurrence): bool
    {
        return $user->can('assessment.marks.publish');
    }
}
