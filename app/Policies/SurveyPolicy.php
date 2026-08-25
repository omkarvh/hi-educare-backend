<?php

namespace App\Policies;

use App\Enums\Survey\SurveyStatus;
use App\Models\Survey\Survey;
use App\Models\User;

/**
 * Row-level access for surveys. Capability (may this user manage surveys at all)
 * is gated by route permission middleware; this policy adds the "which rows"
 * dimension. Tenant isolation is already handled by BelongsToSchool's global
 * scope, so these checks only refine within the school.
 */
class SurveyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('survey.view');
    }

    public function view(User $user, Survey $survey): bool
    {
        return $user->can('survey.view');
    }

    public function create(User $user): bool
    {
        return $user->can('survey.create');
    }

    public function update(User $user, Survey $survey): bool
    {
        // A closed/archived survey is read-only; reopen isn't a P0 flow.
        if (in_array($survey->status, [SurveyStatus::Closed, SurveyStatus::Archived], true)) {
            return false;
        }

        return $user->can('survey.create');
    }

    public function delete(User $user, Survey $survey): bool
    {
        return $user->can('survey.create');
    }

    public function publish(User $user, Survey $survey): bool
    {
        return $user->can('survey.publish');
    }

    /** Close an open survey (stop accepting responses). */
    public function close(User $user, Survey $survey): bool
    {
        return $user->can('survey.publish');
    }
}
