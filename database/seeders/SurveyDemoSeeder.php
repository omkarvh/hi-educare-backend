<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Survey\FeedbackAction;
use App\Models\Survey\Survey;
use App\Models\Survey\SurveyInvitation;
use App\Models\Survey\SurveyQuestion;
use App\Models\User;
use App\Services\Survey\SurveyCycle;
use App\Services\Survey\SurveyReportService;
use App\Services\Survey\SurveyTemplateLibrary;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * Realistic demo data for the Feedback & Surveys module so the whole flow can be
 * browser-tested without hand-building anything: surveys in every state, real
 * responses + answers (positive-skewed with some detractors), a published report
 * snapshot, a recurring feedback form with two cycles, a public-link survey, and
 * a populated triage board.
 *
 * Run:  php artisan db:seed --class=SurveyDemoSeeder
 *
 * Safe & idempotent: force-removes any previous "DEMO —" surveys (cascades to
 * questions/invitations/responses/answers/snapshots) and their feedback actions.
 * NOTE: seeders run without an authenticated user, so SchoolScope is inactive —
 * every write sets school_id explicitly. Notifications are NOT triggered (rows
 * are created directly, bypassing the publisher's dispatch).
 */
class SurveyDemoSeeder extends Seeder
{
    private const PREFIX = 'DEMO —';

    /** @var string[] Positive-leaning free-text comments; a few are critical to feed triage. */
    private array $comments = [
        'Really happy with the teachers this term.',
        'Communication has improved a lot, thank you.',
        'The new library is fantastic.',
        'Transport is often late in the mornings — please look into it.',
        'Canteen food quality has dropped recently.',
        'More updates on my child’s progress would help.',
        'Great sports day, kids loved it!',
        'Homework load feels a bit heavy some weeks.',
        'Very approachable staff, always helpful.',
        'Would love more parent-teacher interaction.',
    ];

    public function run(): void
    {
        $school = School::first();
        if (!$school) {
            $this->command->warn('No schools found — nothing to seed.');
            return;
        }

        $admin = User::where('school_id', $school->id)
            ->whereHas('roles', fn ($q) => $q->where('name', 'school_admin'))->first();
        if (!$admin) {
            $this->command->warn("School #{$school->id} has no school_admin user — nothing to seed.");
            return;
        }

        // Staff-side recipients (can log into /school to try "My Surveys").
        $recipients = User::where('school_id', $school->id)
            ->whereHas('roles', fn ($q) => $q->whereNotIn('name', ['parent', 'student']))
            ->take(25)->get();
        if ($recipients->isEmpty()) {
            $recipients = User::where('school_id', $school->id)->take(25)->get();
        }

        // Parent-side recipients (can log into the parent app to try "My Surveys").
        $parents = User::where('school_id', $school->id)
            ->where('user_type', 'parent')
            ->take(15)->get();

        $sessionId = AcademicSession::where('school_id', $school->id)->where('is_current', true)->value('id')
            ?? AcademicSession::where('school_id', $school->id)->orderByDesc('id')->value('id');

        DB::transaction(function () use ($school, $admin, $recipients, $parents, $sessionId) {
            $this->cleanup($school->id);

            $count = 0;
            $count += $this->seedParentSatisfaction($school, $admin, $recipients, $parents, $sessionId) ? 1 : 0;
            $count += $this->seedTeacherEvaluation($school, $admin, $recipients, $sessionId) ? 1 : 0;
            $count += $this->seedClosedPoll($school, $admin, $recipients, $sessionId) ? 1 : 0;
            $count += $this->seedDraft($school, $admin, $sessionId) ? 1 : 0;
            $count += $this->seedRecurring($school, $admin, $recipients, $sessionId) ? 1 : 0;
            $count += $this->seedPublic($school, $admin, $sessionId) ? 1 : 0;

            $this->command->info("Seeded Survey demo: {$count} surveys for school #{$school->id} ({$school->name}).");
        });
    }

    // ── individual surveys ──────────────────────────────────────────────────

    /** Published, identified, fully answered + published report snapshot + triage. */
    private function seedParentSatisfaction(School $school, User $admin, $recipients, $parents, ?int $sessionId): bool
    {
        $survey = $this->makeSurvey($school, $admin, $sessionId, 'parent_satisfaction', [
            'title'        => self::PREFIX . ' Parent Satisfaction (Term 1)',
            'status'       => 'published',
            'published_at' => now()->subDays(6),
            'force_popup'  => true, // demo the "important survey" launch popup in the apps
        ]);

        // Invite everyone; leave the admin's own invitation pending so "My Surveys" has an item.
        $invites = $this->invite($survey, $recipients, null);
        $this->attachRoleTarget($survey, 'teacher');

        foreach ($invites as $i => $invitation) {
            if ($invitation->user_id === $admin->id) {
                continue; // pending for the demo admin
            }
            if ($i % 10 === 3) {
                continue; // ~10% never respond → realistic response rate
            }
            $this->respond($survey, $invitation, anonymous: false, seed: $i);
        }

        // Parent-app QA: invite a handful of guardians so the parent "My Surveys"
        // inbox has data. Leave the first two pending; the rest respond.
        if ($parents && $parents->isNotEmpty()) {
            $this->attachClassParentTarget($survey, $school, $sessionId);
            foreach ($this->invite($survey, $parents, null) as $j => $invitation) {
                if ($j < 2) {
                    continue; // pending in the parent app
                }
                $this->respond($survey, $invitation, anonymous: false, seed: $j + 500);
            }
        }

        // Publish a real report snapshot from the collected answers.
        $payload = app(SurveyReportService::class)->build($survey->fresh());
        $survey->reportSnapshots()->create([
            'generated_at' => now()->subDays(1),
            'payload'      => $payload,
            'published_by' => $admin->id,
            'is_public'    => false,
        ]);
        $survey->update(['report_visibility' => 'respondents']);

        $this->seedTriage($school, $admin, $survey);

        return true;
    }

    /** Published, anonymous — responses carry no respondent. */
    private function seedTeacherEvaluation(School $school, User $admin, $recipients, ?int $sessionId): bool
    {
        $survey = $this->makeSurvey($school, $admin, $sessionId, 'teacher_evaluation', [
            'title'        => self::PREFIX . ' Teacher Evaluation (Anonymous)',
            'status'       => 'published',
            'is_anonymous' => true,
            'published_at' => now()->subDays(4),
        ]);

        $invites = $this->invite($survey, $recipients, null);
        foreach ($invites as $i => $invitation) {
            if ($i % 4 === 0) {
                continue;
            }
            $this->respond($survey, $invitation, anonymous: true, seed: $i + 100);
        }

        return true;
    }

    /** A quick poll, now closed, with responses. */
    private function seedClosedPoll(School $school, User $admin, $recipients, ?int $sessionId): bool
    {
        $survey = Survey::create($this->base($school, $admin, $sessionId, [
            'kind'         => 'poll',
            'title'        => self::PREFIX . ' Poll — Preferred PTM day',
            'description'  => 'Which day suits you best for the next parent-teacher meeting?',
            'status'       => 'closed',
            'published_at' => now()->subDays(20),
            'closes_at'    => now()->subDays(2),
        ]));
        $q = $this->addQuestion($survey, 0, [
            'type' => 'single_choice', 'prompt' => 'Preferred day', 'required' => true,
            'choices' => ['Friday afternoon', 'Saturday morning', 'Saturday afternoon'],
        ]);

        foreach ($this->invite($survey, $recipients, null) as $i => $invitation) {
            if ($i % 5 === 0) {
                continue;
            }
            $this->respond($survey, $invitation, anonymous: false, seed: $i + 200);
        }

        return true;
    }

    /** A draft (no responses) so the builder + publish flow can be exercised. */
    private function seedDraft(School $school, User $admin, ?int $sessionId): bool
    {
        $survey = $this->makeSurvey($school, $admin, $sessionId, 'event_feedback', [
            'title'  => self::PREFIX . ' Event Feedback — Annual Day (Draft)',
            'status' => 'draft',
        ]);
        $this->attachRoleTarget($survey, 'teacher');

        return true;
    }

    /** A monthly recurring feedback form with TWO cycles of responses. */
    private function seedRecurring(School $school, User $admin, $recipients, ?int $sessionId): bool
    {
        $lastMonth = now()->subMonthNoOverflow();
        $survey = $this->makeSurvey($school, $admin, $sessionId, 'student_wellbeing', [
            'title'        => self::PREFIX . ' Monthly Wellbeing Pulse (Recurring)',
            'status'       => 'published',
            'is_anonymous' => true,
            'published_at' => $lastMonth,
            'recurrence'   => [
                'freq'        => 'monthly',
                'next_run_at' => SurveyCycle::nextRunAt('monthly', now())->toIso8601String(),
                'last_cycle'  => SurveyCycle::cycleKey('monthly', now()),
            ],
        ]);

        // Previous month's cycle + this month's cycle, each with its own invitations.
        foreach ([$lastMonth, now()] as $c => $when) {
            $cycleKey = SurveyCycle::cycleKey('monthly', $when);
            $invites = $this->invite($survey, $recipients, $cycleKey);
            foreach ($invites as $i => $invitation) {
                if ($i % 3 === 0) {
                    continue;
                }
                $this->respond($survey, $invitation, anonymous: true, seed: $i + 300 + $c * 50, cycleKey: $cycleKey, at: $when);
            }
        }

        return true;
    }

    /** A public (no-login) survey with a token + a handful of public responses. */
    private function seedPublic(School $school, User $admin, ?int $sessionId): bool
    {
        $survey = Survey::create($this->base($school, $admin, $sessionId, [
            'kind'          => 'survey',
            'title'         => self::PREFIX . ' Public — Community Feedback',
            'description'   => 'Open feedback from our wider community. No login required.',
            'status'        => 'published',
            'audience_type' => 'public',
            'published_at'  => now()->subDays(3),
            'settings'      => ['one_per_device' => true],
        ]));
        $survey->ensurePublicToken();

        $qRate = $this->addQuestion($survey, 0, ['type' => 'rating', 'prompt' => 'How would you rate our school overall?', 'required' => true, 'min' => 1, 'max' => 5]);
        $qText = $this->addQuestion($survey, 1, ['type' => 'long_text', 'prompt' => 'Any comments for us?']);
        $survey->load('questions');

        // Public responses: no respondent, no invitation.
        for ($i = 0; $i < 12; $i++) {
            $response = $survey->responses()->create([
                'invitation_id' => null,
                'respondent_id' => null,
                'submitted_at'  => now()->subDays(3)->addHours($i * 3),
                'meta'          => ['source' => 'public', 'device' => hash('sha256', 'demo-device-' . $i)],
            ]);
            $response->answers()->create(['question_id' => $qRate->id, 'rating_value' => $this->rating(1, 5, $i)]);
            if ($i % 2 === 0) {
                $response->answers()->create(['question_id' => $qText->id, 'text_value' => $this->comments[$i % count($this->comments)]]);
            }
        }

        $this->command->info('  Public survey link: ' . $survey->publicUrl());

        return true;
    }

    // ── builders / helpers ──────────────────────────────────────────────────

    /** Build a survey from a template in the library, overriding with $attrs. */
    private function makeSurvey(School $school, User $admin, ?int $sessionId, string $templateKey, array $attrs): Survey
    {
        $tpl = SurveyTemplateLibrary::find($templateKey);

        $survey = Survey::create($this->base($school, $admin, $sessionId, array_merge([
            'kind'         => $tpl['kind'],
            'description'  => $tpl['description'],
            'is_anonymous' => $tpl['is_anonymous'],
        ], $attrs)));

        foreach (array_values($tpl['questions']) as $order => $def) {
            $this->addQuestion($survey, $order, $def);
        }
        $survey->load('questions');

        return $survey;
    }

    /** @return array<string, mixed> */
    private function base(School $school, User $admin, ?int $sessionId, array $attrs): array
    {
        return array_merge([
            'school_id'           => $school->id,
            'academic_session_id' => $sessionId,
            'created_by'          => $admin->id,
            'audience_type'       => 'internal',
            'settings'            => ['one_per_device' => true],
        ], $attrs);
    }

    /** @param array<string, mixed> $def */
    private function addQuestion(Survey $survey, int $order, array $def): SurveyQuestion
    {
        $type = $def['type'];
        $options = null;

        if (in_array($type, ['single_choice', 'multi_choice', 'dropdown'], true)) {
            $options = ['choices' => collect($def['choices'] ?? [])
                ->map(fn ($label) => ['id' => (string) Str::uuid(), 'label' => $label])->values()->all()];
        } elseif ($type === 'rating') {
            $options = ['min' => (int) ($def['min'] ?? 1), 'max' => (int) ($def['max'] ?? 5)];
        }

        return $survey->questions()->create([
            'order'       => $order,
            'type'        => $type,
            'prompt'      => $def['prompt'],
            'is_required' => (bool) ($def['required'] ?? false),
            'options'     => $options,
        ]);
    }

    /**
     * Create one invitation per recipient (for a given cycle) and return them.
     *
     * @return \Illuminate\Support\Collection<int, SurveyInvitation>
     */
    private function invite(Survey $survey, $recipients, ?string $cycleKey)
    {
        return $recipients->map(fn (User $u) => $survey->invitations()->create([
            'user_id'   => $u->id,
            'cycle_key' => $cycleKey,
            'token'     => SurveyInvitation::newToken(),
            'channel'   => 'app',
            'sent_at'   => now(),
        ]));
    }

    /** Create a realistic response (+ answers) and mark the invitation responded. */
    private function respond(Survey $survey, SurveyInvitation $invitation, bool $anonymous, int $seed, ?string $cycleKey = null, ?Carbon $at = null): void
    {
        $at ??= now()->subDays(2)->addMinutes($seed);

        $response = $survey->responses()->create([
            'invitation_id' => $anonymous ? null : $invitation->id,
            'respondent_id' => $anonymous ? null : $invitation->user_id,
            'cycle_key'     => $cycleKey,
            'submitted_at'  => $at,
            'meta'          => ['source' => 'app'],
        ]);

        foreach ($survey->questions as $q) {
            if (!$q->type->isAnswerable()) {
                continue;
            }
            $payload = $this->answerFor($q, $seed);
            if ($payload !== null) {
                $response->answers()->create(array_merge(['question_id' => $q->id], $payload));
            }
        }

        $invitation->forceFill(['responded_at' => $at, 'opened_at' => $at])->save();
    }

    /** A plausible, positive-skewed answer for a question. @return array<string, mixed>|null */
    private function answerFor(SurveyQuestion $q, int $seed): ?array
    {
        switch ($q->type->value) {
            case 'rating':
                return ['rating_value' => $this->rating($q->scaleMin(), $q->scaleMax(), $seed)];
            case 'yes_no':
                return ['rating_value' => ($seed % 6 === 0) ? 0 : 1]; // mostly yes
            case 'single_choice':
            case 'dropdown':
                $choices = $q->choices();
                if (!$choices) {
                    return null;
                }
                return ['option_ids' => [$choices[$seed % count($choices)]['id']]];
            case 'multi_choice':
                $choices = $q->choices();
                if (!$choices) {
                    return null;
                }
                $pick = [$choices[$seed % count($choices)]['id']];
                if (count($choices) > 1 && $seed % 2 === 0) {
                    $pick[] = $choices[($seed + 1) % count($choices)]['id'];
                }
                return ['option_ids' => array_values(array_unique($pick))];
            case 'long_text':
            case 'short_text':
                // ~60% leave a comment.
                return ($seed % 5 < 3) ? ['text_value' => $this->comments[$seed % count($this->comments)]] : null;
            case 'date':
                return ['date_value' => now()->subDays($seed % 20)->toDateString()];
            default:
                return null;
        }
    }

    /** Positive-skewed rating within [min,max]; 0-10 scales lean promoter with a few detractors. */
    private function rating(int $min, int $max, int $seed): int
    {
        $span = $max - $min;
        // pseudo-random 0..1 from the seed, skewed toward the top of the scale
        $r = (($seed * 2654435761) % 1000) / 1000.0;
        $skewed = 1 - ($r * $r); // bias high
        $value = $min + (int) round($span * (0.45 + 0.55 * $skewed));

        // sprinkle a few low scores so triage/detractors are visible
        if ($seed % 11 === 0) {
            $value = $min + (int) round($span * 0.15);
        }

        return max($min, min($max, $value));
    }

    private function attachRoleTarget(Survey $survey, string $roleName): void
    {
        if ($role = Role::where('name', $roleName)->first()) {
            $survey->targets()->firstOrCreate(['targetable_type' => Role::class, 'targetable_id' => $role->id]);
        }
    }

    /** Attach a "parents of class X" target so the builder shows the parent audience. */
    private function attachClassParentTarget(Survey $survey, School $school, ?int $sessionId): void
    {
        $class = SchoolClass::where('school_id', $school->id)->orderBy('id')->first();
        if ($class) {
            $survey->targets()->firstOrCreate(
                ['targetable_type' => SchoolClass::class, 'targetable_id' => $class->id],
                ['audience' => 'parents'],
            );
        }
    }

    /** A small, varied triage board tied to this survey. */
    private function seedTriage(School $school, User $admin, Survey $survey): void
    {
        $responses = $survey->responses()->latest('id')->take(3)->get();

        $rows = [
            ['title' => 'Follow up: transport delays raised by a parent', 'status' => 'new', 'priority' => 'high', 'tags' => ['transport']],
            ['title' => 'Canteen food quality complaint', 'status' => 'in_progress', 'priority' => 'urgent', 'tags' => ['canteen', 'facilities'], 'notes' => 'Spoke to the vendor; sampling meals this week.'],
            ['title' => 'Positive: several parents praised the new library', 'status' => 'actioned', 'priority' => 'low', 'tags' => ['library'], 'notes' => 'Shared with the librarian and in the newsletter.', 'resolved' => true],
        ];

        foreach ($rows as $i => $row) {
            FeedbackAction::create([
                'school_id'      => $school->id,
                'survey_id'      => $survey->id,
                'response_id'    => $responses[$i]->id ?? null,
                'title'          => self::PREFIX . ' ' . $row['title'],
                'status'         => $row['status'],
                'priority'       => $row['priority'],
                'assigned_to'    => $i === 0 ? null : $admin->id,
                'created_by'     => $admin->id,
                'tags'           => $row['tags'],
                'internal_notes' => $row['notes'] ?? null,
                'resolved_at'    => !empty($row['resolved']) ? now()->subDay() : null,
            ]);
        }
    }

    private function cleanup(int $schoolId): void
    {
        $surveyIds = Survey::withTrashed()
            ->where('school_id', $schoolId)
            ->where('title', 'like', self::PREFIX . '%')
            ->pluck('id');

        FeedbackAction::where('school_id', $schoolId)
            ->where(function ($q) use ($surveyIds) {
                $q->whereIn('survey_id', $surveyIds)->orWhere('title', 'like', self::PREFIX . '%');
            })->delete();

        // forceDelete triggers the FK cascades (questions/targets/invitations/responses/answers/snapshots).
        Survey::withTrashed()->whereIn('id', $surveyIds)->forceDelete();
    }
}
