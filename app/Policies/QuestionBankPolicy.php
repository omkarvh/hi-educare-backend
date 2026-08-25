<?php

namespace App\Policies;

use App\Models\QuestionBank;
use App\Models\User;

/**
 * Row-level access for the question bank. The `exam.online_exam.settings`
 * permission on the route group decides who may touch the bank at all; this
 * adds the tenant check, which the controller previously did by hand in four
 * separate places (as abort(404) in one and abort(403) in the others).
 */
class QuestionBankPolicy
{
    protected function sameSchool(User $user, ?int $schoolId): bool
    {
        return $schoolId !== null && (int) $user->school_id === (int) $schoolId;
    }

    public function viewAny(User $user): bool
    {
        return $user->can('exam.online_exam.settings') || $user->can('exam.online_exam.manage');
    }

    public function view(User $user, QuestionBank $question): bool
    {
        return $this->sameSchool($user, $question->school_id) && $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('exam.online_exam.settings');
    }

    public function update(User $user, QuestionBank $question): bool
    {
        return $this->sameSchool($user, $question->school_id)
            && $user->can('exam.online_exam.settings');
    }

    public function delete(User $user, QuestionBank $question): bool
    {
        return $this->update($user, $question);
    }
}
