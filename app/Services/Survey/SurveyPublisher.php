<?php

namespace App\Services\Survey;

use App\Enums\Survey\SurveyStatus;
use App\Models\AcademicSession;
use App\Models\Section;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Survey\Survey;
use App\Models\Survey\SurveyInvitation;
use App\Models\User;
use App\Notifications\SurveyPublishedNotification;
use App\Scopes\SchoolScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;

/**
 * Turns a survey's internal targets into concrete invitations at publish time.
 *
 * Each SurveyTarget (a Role, SchoolClass, Section or User) is resolved down to a
 * set of user ids; the union is de-duplicated and one survey_invitation is
 * created per new user. Re-publishing is idempotent — existing invitations for
 * the same user (within the same cycle) are left untouched.
 *
 * Resolution is scoped EXPLICITLY to the survey's school (not the auth scope), so
 * it is correct both from the web (an admin publishing) and from cron (the
 * recurrence command opening the next cycle, where there is no logged-in user).
 */
class SurveyPublisher
{
    /**
     * Publish (or re-sync) a survey for one cycle and return how many invitations
     * were created. $cycleKey is null for a one-off survey; for a recurring survey
     * it identifies the period (see SurveyCycle). Newly-invited users are notified
     * through the standard pipeline. Re-publishing never re-notifies users already
     * invited for the same cycle.
     */
    public function publish(Survey $survey, ?string $cycleKey = null): int
    {
        $cycleKey ??= $this->currentCycleKey($survey);

        $userIds = $this->resolveUserIds($survey);

        // firstOrCreate keyed on (user_id, cycle_key) makes re-publish idempotent and
        // never duplicates an invitation, even under concurrent publishes. Only the
        // rows actually created this run are treated as newly invited (→ notified).
        $newIds = [];
        foreach ($userIds as $userId) {
            $invitation = $survey->invitations()->firstOrCreate(
                ['user_id' => (int) $userId, 'cycle_key' => $cycleKey],
                ['token' => SurveyInvitation::newToken(), 'channel' => 'app'],
            );
            if ($invitation->wasRecentlyCreated) {
                $newIds[] = (int) $userId;
            }
        }

        $updates = [
            'status'       => SurveyStatus::Published->value,
            'published_at' => $survey->published_at ?? now(),
        ];
        // On first publish of a recurring survey, arm the next cycle.
        if ($freq = $this->frequency($survey)) {
            $recurrence = (array) $survey->recurrence;
            if (empty($recurrence['next_run_at'])) {
                $recurrence['next_run_at'] = SurveyCycle::nextRunAt($freq, now())->toIso8601String();
                $updates['recurrence'] = $recurrence;
            }
        }
        $survey->forceFill($updates)->save();

        $this->notifyNewRecipients($survey, $newIds, $cycleKey);

        return count($newIds);
    }

    /** The cycle key for the current period, or null when the survey isn't recurring. */
    public function currentCycleKey(Survey $survey): ?string
    {
        return ($freq = $this->frequency($survey))
            ? SurveyCycle::cycleKey($freq, now())
            : null;
    }

    private function frequency(Survey $survey): ?string
    {
        $freq = $survey->recurrence['freq'] ?? null;

        return SurveyCycle::isValidFrequency($freq) ? $freq : null;
    }

    /**
     * Fire the "you have a new survey" notification to the freshly-invited users
     * and stamp their invitations as sent. Failure here must never break the
     * publish itself (mirrors NoticeController's dispatch guard).
     *
     * @param array<int, int> $newIds
     */
    private function notifyNewRecipients(Survey $survey, array $newIds, ?string $cycleKey): void
    {
        if (empty($newIds)) {
            return;
        }

        try {
            $recipients = User::withoutGlobalScope(SchoolScope::class)
                ->where('school_id', $survey->school_id)
                ->whereIn('id', $newIds)->get();
            if ($recipients->isNotEmpty()) {
                Notification::send($recipients, new SurveyPublishedNotification($survey));
            }

            $survey->invitations()
                ->when($cycleKey === null, fn ($q) => $q->whereNull('cycle_key'), fn ($q) => $q->where('cycle_key', $cycleKey))
                ->whereIn('user_id', $newIds)
                ->whereNull('sent_at')
                ->update(['sent_at' => now()]);
        } catch (\Throwable $e) {
            Log::error('Survey publish notification failed: ' . $e->getMessage());
        }
    }

    /**
     * Resolve every target on the survey to a de-duplicated list of user ids,
     * explicitly scoped to the survey's school. A target that can't be resolved is
     * skipped rather than failing the whole publish.
     *
     * @return array<int, int>
     */
    public function resolveUserIds(Survey $survey): array
    {
        $ids = [];

        foreach ($survey->targets as $target) {
            $forParents = $target->audience === 'parents';

            $ids = array_merge($ids, match ($target->targetable_type) {
                Role::class         => $this->usersWithRole($survey, (int) $target->targetable_id),
                SchoolClass::class  => $forParents
                    ? $this->parentUsersInClass($survey, (int) $target->targetable_id)
                    : $this->studentUsersInClass($survey, (int) $target->targetable_id),
                Section::class      => $forParents
                    ? $this->parentUsersInSection($survey, (int) $target->targetable_id)
                    : $this->studentUsersInSection($survey, (int) $target->targetable_id),
                User::class         => [(int) $target->targetable_id],
                default             => [],
            });
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }

    /** @return array<int, int> */
    private function usersWithRole(Survey $survey, int $roleId): array
    {
        $role = Role::find($roleId);
        if (!$role) {
            return [];
        }

        return User::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $survey->school_id)
            ->role($role->name)
            ->pluck('id')->all();
    }

    /** @return array<int, int> */
    private function studentUsersInClass(Survey $survey, int $classId): array
    {
        return $this->studentUserIds($survey, fn ($q) => $q->where(Student::ENROLLMENT_ALIAS . '.school_class_id', $classId));
    }

    /** @return array<int, int> */
    private function studentUsersInSection(Survey $survey, int $sectionId): array
    {
        return $this->studentUserIds($survey, fn ($q) => $q->where(Student::ENROLLMENT_ALIAS . '.section_id', $sectionId));
    }

    /**
     * Student login accounts on the roster of the school's current session,
     * narrowed by $filter. School-explicit so it works without an auth context.
     *
     * @return array<int, int>
     */
    private function studentUserIds(Survey $survey, callable $filter): array
    {
        $sessionId = $survey->academic_session_id
            ?? optional(
                AcademicSession::withoutGlobalScopes()
                    ->where('school_id', $survey->school_id)
                    ->where('is_current', true)->first()
            )->id;

        if (!$sessionId) {
            return [];
        }

        $query = Student::withoutGlobalScopes()
            ->where('students.school_id', $survey->school_id)
            ->onRoster($sessionId)
            ->whereNotNull('students.user_id');
        $filter($query);

        return $query->pluck('students.user_id')->filter()->map(fn ($id) => (int) $id)->all();
    }

    /** @return array<int, int> */
    private function parentUsersInClass(Survey $survey, int $classId): array
    {
        return $this->parentUserIds($survey, fn ($q) => $q->where(Student::ENROLLMENT_ALIAS . '.school_class_id', $classId));
    }

    /** @return array<int, int> */
    private function parentUsersInSection(Survey $survey, int $sectionId): array
    {
        return $this->parentUserIds($survey, fn ($q) => $q->where(Student::ENROLLMENT_ALIAS . '.section_id', $sectionId));
    }

    /**
     * Guardian (parent) login accounts for the students on the roster matching
     * $filter. A parent User is linked to a student by guardian_email (see
     * Student::parent), so we collect the guardians' emails then resolve them to
     * parent-type users in the same school. School-explicit for cron safety.
     *
     * @return array<int, int>
     */
    private function parentUserIds(Survey $survey, callable $filter): array
    {
        $sessionId = $survey->academic_session_id
            ?? optional(
                AcademicSession::withoutGlobalScopes()
                    ->where('school_id', $survey->school_id)
                    ->where('is_current', true)->first()
            )->id;

        if (!$sessionId) {
            return [];
        }

        $query = Student::withoutGlobalScopes()
            ->where('students.school_id', $survey->school_id)
            ->onRoster($sessionId)
            ->whereNotNull('students.guardian_email');
        $filter($query);

        $emails = $query->pluck('students.guardian_email')
            ->filter()
            ->map(fn ($e) => mb_strtolower(trim((string) $e)))
            ->unique()
            ->all();

        if (empty($emails)) {
            return [];
        }

        return User::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $survey->school_id)
            ->where('user_type', 'parent')
            ->whereIn(DB::raw('LOWER(email)'), $emails)
            ->pluck('id')->map(fn ($id) => (int) $id)->all();
    }
}
