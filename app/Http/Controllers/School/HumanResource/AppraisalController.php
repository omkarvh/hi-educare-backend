<?php

namespace App\Http\Controllers\School\HumanResource;

use App\Http\Controllers\Controller;
use App\Models\Appraisal;
use App\Models\AppraisalCriteria;
use App\Models\AppraisalCycle;
use App\Models\AppraisalScore;
use App\Models\Staff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AppraisalController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeManageOrReview($request);

        $cycles = AppraisalCycle::latest()->get();
        $selectedCycleId = $request->integer('cycle_id') ?: optional($cycles->first())->id;

        $appraisals = Appraisal::with(['staff.user', 'reviewer', 'cycle'])
            ->when($selectedCycleId, fn ($q) => $q->where('appraisal_cycle_id', $selectedCycleId))
            ->get();

        $activeCriteriaCount = AppraisalCriteria::where('is_active', true)->count();
        $staffMembers = Staff::with('user')->get();

        return view('school.human-resource.appraisal.index', compact(
            'cycles', 'selectedCycleId', 'appraisals', 'activeCriteriaCount', 'staffMembers'
        ));
    }

    /**
     * Bulk-create appraisals for selected staff in a cycle, snapshotting the active rubric.
     */
    public function generate(Request $request)
    {
        $this->authorizeManage($request);

        $validated = $request->validate([
            'appraisal_cycle_id' => ['required', Rule::exists('appraisal_cycles', 'id')->where(fn ($q) => $q->where('school_id', Auth::user()->school_id))],
            'staff_ids'          => 'required|array|min:1',
            'staff_ids.*'        => ['integer', Rule::exists('staff', 'id')->where(fn ($q) => $q->where('school_id', Auth::user()->school_id))],
            'reviewer_id'        => 'nullable|integer|exists:users,id',
        ]);

        $criteria = AppraisalCriteria::where('is_active', true)->orderBy('sort_order')->get();
        if ($criteria->isEmpty()) {
            return back()->with('error', 'Add at least one active appraisal criterion before generating.');
        }

        $created = 0;
        DB::transaction(function () use ($validated, $criteria, &$created) {
            foreach ($validated['staff_ids'] as $staffId) {
                // Skip staff already appraised in this cycle (the unique index also guards this).
                $exists = Appraisal::where('appraisal_cycle_id', $validated['appraisal_cycle_id'])
                    ->where('staff_id', $staffId)->exists();
                if ($exists) {
                    continue;
                }

                $appraisal = Appraisal::create([
                    'appraisal_cycle_id' => $validated['appraisal_cycle_id'],
                    'staff_id'           => $staffId,
                    'reviewer_id'        => $validated['reviewer_id'] ?? null,
                    'status'             => 'pending',
                ]);

                foreach ($criteria as $criterion) {
                    AppraisalScore::create([
                        'appraisal_id'          => $appraisal->id,
                        'appraisal_criteria_id' => $criterion->id,
                        'criterion_name'        => $criterion->name,
                        'weight'                => $criterion->weight,
                        'max_score'             => $criterion->max_score,
                    ]);
                }
                $created++;
            }
        });

        return back()->with('success', "{$created} appraisal(s) generated.");
    }

    public function show(Request $request, Appraisal $appraisal)
    {
        $appraisal->load(['staff.user', 'reviewer', 'cycle', 'scores.criteria']);

        $isOwner = optional($appraisal->staff)->user_id === $request->user()->id;
        $canReview = $request->user()->can('hr.appraisal.review') || $request->user()->can('hr.appraisal.manage');

        if (!$canReview && !($isOwner && $request->user()->can('hr.appraisal.view'))) {
            abort(403, 'Unauthorized action.');
        }

        return view('school.human-resource.appraisal.show', compact('appraisal', 'isOwner', 'canReview'));
    }

    /**
     * Reviewer saves per-criterion scores + comments. Recomputes the weighted overall + grade.
     */
    public function update(Request $request, Appraisal $appraisal)
    {
        $this->authorizeManageOrReview($request);

        $validated = $request->validate([
            'scores'             => 'required|array',
            'scores.*.score'     => 'nullable|numeric|min:0',
            'scores.*.comment'   => 'nullable|string',
            'reviewer_comments'  => 'nullable|string',
        ]);

        DB::transaction(function () use ($validated, $appraisal) {
            foreach ($validated['scores'] as $scoreId => $row) {
                $score = $appraisal->scores()->whereKey($scoreId)->first();
                if (!$score) {
                    continue;
                }
                $value = $row['score'] ?? null;
                // Clamp to the criterion's max.
                if ($value !== null && $value !== '') {
                    $value = min((float) $value, (float) $score->max_score);
                } else {
                    $value = null;
                }
                $score->update(['score' => $value, 'comment' => $row['comment'] ?? null]);
            }

            $appraisal->reviewer_comments = $validated['reviewer_comments'] ?? $appraisal->reviewer_comments;
            $this->recompute($appraisal);
            if (in_array($appraisal->status, ['pending', 'self_review'])) {
                $appraisal->status = 'in_review';
            }
            $appraisal->save();
        });

        return back()->with('success', 'Scores saved.');
    }

    /**
     * Reviewer finalises the appraisal.
     */
    public function submit(Request $request, Appraisal $appraisal)
    {
        $this->authorizeManageOrReview($request);

        if ($appraisal->scores()->whereNull('score')->exists()) {
            return back()->with('error', 'Score every criterion before submitting.');
        }

        $this->recompute($appraisal);
        $appraisal->status = 'completed';
        $appraisal->submitted_at = now();
        $appraisal->save();

        return back()->with('success', 'Appraisal submitted.');
    }

    /**
     * The employee acknowledges their completed appraisal.
     */
    public function acknowledge(Request $request, Appraisal $appraisal)
    {
        $isOwner = optional($appraisal->staff)->user_id === $request->user()->id;
        if (!$isOwner) {
            abort(403, 'Only the appraised employee can acknowledge.');
        }
        if ($appraisal->status !== 'completed') {
            return back()->with('error', 'This appraisal is not ready to acknowledge yet.');
        }

        $validated = $request->validate(['employee_comments' => 'nullable|string']);

        $appraisal->employee_comments = $validated['employee_comments'] ?? null;
        $appraisal->status = 'acknowledged';
        $appraisal->acknowledged_at = now();
        $appraisal->save();

        return back()->with('success', 'Appraisal acknowledged.');
    }

    /**
     * Weighted score → percentage (0–100) → grade band.
     */
    private function recompute(Appraisal $appraisal): void
    {
        $scores = $appraisal->scores;
        $weightSum = 0.0;
        $weighted = 0.0;

        foreach ($scores as $s) {
            if ($s->score === null || $s->max_score <= 0) {
                continue;
            }
            $weightSum += (float) $s->weight;
            $weighted += ((float) $s->score / (float) $s->max_score) * (float) $s->weight;
        }

        if ($weightSum > 0) {
            $percentage = round(($weighted / $weightSum) * 100, 2);
            $appraisal->overall_score = $percentage;
            $appraisal->grade = Appraisal::gradeForPercentage($percentage);
        } else {
            $appraisal->overall_score = null;
            $appraisal->grade = null;
        }
    }

    private function authorizeManage(Request $request): void
    {
        if (!$request->user()->can('hr.appraisal.manage')) {
            abort(403, 'Unauthorized action.');
        }
    }

    private function authorizeManageOrReview(Request $request): void
    {
        if (!$request->user()->can('hr.appraisal.manage') && !$request->user()->can('hr.appraisal.review')) {
            abort(403, 'Unauthorized action.');
        }
    }
}
