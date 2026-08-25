<?php

namespace App\Policies;

use App\Models\OnlineExam;
use App\Models\OnlineExamAttempt;
use App\Models\User;

/**
 * Row-level access for online exams. Capability (may this user manage online
 * exams at all) is gated by the `permission:exam.online_exam.*` middleware on
 * the route group; this policy adds the *which rows* dimension.
 *
 * The four controllers previously each hand-rolled
 * `$model->school_id !== auth()->user()->school_id` — with the school controller
 * checking it on one action and not the others. Centralising it means the
 * tenant check cannot be forgotten on the next action someone adds.
 */
class OnlineExamPolicy
{
    /** The tenant check every other method depends on. */
    protected function sameSchool(User $user, ?int $schoolId): bool
    {
        return $schoolId !== null && (int) $user->school_id === (int) $schoolId;
    }

    public function viewAny(User $user): bool
    {
        return $user->can('exam.online_exam.manage');
    }

    public function view(User $user, OnlineExam $exam): bool
    {
        return $this->sameSchool($user, $exam->school_id)
            && $user->can('exam.online_exam.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('exam.online_exam.manage');
    }

    public function update(User $user, OnlineExam $exam): bool
    {
        return $this->view($user, $exam);
    }

    public function delete(User $user, OnlineExam $exam): bool
    {
        return $this->view($user, $exam);
    }

    /** Viewing the whole cohort's results for a paper. */
    public function viewResults(User $user, OnlineExam $exam): bool
    {
        return $this->view($user, $exam);
    }

    /**
     * Viewing one student's answer sheet. Keyed off the attempt because that is
     * what the route model-binds, and the attempt carries its own school_id.
     */
    public function viewAttempt(User $user, OnlineExamAttempt $attempt): bool
    {
        return $this->sameSchool($user, $attempt->school_id)
            && $user->can('exam.online_exam.manage');
    }

    /** Re-running the grader after an answer key is corrected. */
    public function regrade(User $user, OnlineExam $exam): bool
    {
        return $this->view($user, $exam);
    }
}
