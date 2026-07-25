<?php

declare(strict_types=1);

namespace App\Services\LessonPlan;

use App\Models\Classwork;
use App\Models\LessonPlan;
use App\Models\LessonPlanTopic;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Post-week coverage reconciliation. When a teacher marks a planned topic as
 * Covered/Partial, an idempotent Classwork (logbook) entry is created/updated so
 * the platform's single "what was taught" record stays in sync with the plan.
 * Marking back to Not-covered/Pending removes the linked logbook entry.
 */
class LessonPlanCoverageService
{
    public const STATUSES = ['pending', 'covered', 'partial', 'not_covered'];

    /**
     * Apply a batch of coverage rows to a plan's topics.
     *
     * @param array<int, array{coverage_status?:string, coverage_reason?:?string, covered_on?:?string}> $rows
     *        keyed by lesson_plan_topic id
     * @return int number of topics updated
     */
    public function apply(LessonPlan $plan, array $rows): int
    {
        $topics = $plan->topics()->get()->keyBy('id');
        $updated = 0;

        DB::transaction(function () use ($plan, $topics, $rows, &$updated) {
            foreach ($rows as $topicId => $row) {
                $topic = $topics->get((int) $topicId);
                if (!$topic) {
                    continue;
                }

                $status = $row['coverage_status'] ?? 'pending';
                if (!in_array($status, self::STATUSES, true)) {
                    continue;
                }

                $topic->coverage_status = $status;
                $topic->coverage_reason = in_array($status, ['partial', 'not_covered'], true)
                    ? ($row['coverage_reason'] ?? null)
                    : null;
                $topic->covered_on = in_array($status, ['covered', 'partial'], true)
                    ? ($row['covered_on'] ?? $plan->week_end_date?->toDateString())
                    : null;

                $this->syncClasswork($plan, $topic);

                $topic->save();
                $updated++;
            }
        });

        return $updated;
    }

    /**
     * Keep a logbook Classwork row in lockstep with the topic's coverage:
     *  - covered/partial → create (or update) and link via classwork_id;
     *  - not_covered/pending → delete any linked row and clear the FK.
     */
    private function syncClasswork(LessonPlan $plan, LessonPlanTopic $topic): void
    {
        $shouldLog = in_array($topic->coverage_status, ['covered', 'partial'], true);

        if (!$shouldLog) {
            if ($topic->classwork_id) {
                Classwork::where('id', $topic->classwork_id)->delete();
                $topic->classwork_id = null;
            }
            return;
        }

        $date = $topic->covered_on
            ? Carbon::parse($topic->covered_on)
            : ($plan->week_end_date ?? Carbon::today());

        $content = $topic->coverage_status === 'partial'
            ? 'Partially covered' . ($topic->coverage_reason ? ': ' . $topic->coverage_reason : '')
            : 'Covered as planned';
        $content .= ' (auto-logged from lesson plan #' . $plan->id . ')';

        $attributes = [
            'school_id'       => $plan->school_id,
            'school_class_id' => $plan->school_class_id,
            'section_id'      => $plan->section_id,
            'subject_id'      => $plan->subject_id,
            'staff_id'        => $plan->staff_id,
            'type'            => 'logbook',
            'date'            => $date,
            'topic'           => $topic->topic_text,
            'content'         => $content,
        ];

        if ($topic->classwork_id && ($existing = Classwork::find($topic->classwork_id))) {
            $existing->update($attributes);
            return;
        }

        $classwork = Classwork::create($attributes + ['attachments' => []]);
        $topic->classwork_id = $classwork->id;
    }
}
