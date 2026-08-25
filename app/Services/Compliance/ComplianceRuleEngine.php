<?php

namespace App\Services\Compliance;

use App\Models\ComplianceRuleResult;
use App\Models\ComplianceRuleRun;
use App\Models\ComplianceRuleWaiver;
use App\Models\Staff;
use App\Models\Student;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Runs the enabled deterministic rules over a school's records and returns
 * findings. The Data Validator persists a run; the government-report download
 * and dashboard read the results. Deterministic only — an AI explanation layer
 * sits on top later, never replacing these findings.
 */
class ComplianceRuleEngine
{
    public function __construct(private RuleRegistry $rules)
    {
    }

    /**
     * Validate all records of an owner type. Returns findings as arrays:
     * {record_id, label, rule_key, severity, message}.
     *
     * @return Collection<int, array>
     */
    public function validate(\App\Models\School $school, string $ownerType): Collection
    {
        $rules = $this->rules->activeFor($school, $ownerType);
        if (empty($rules)) {
            return collect();
        }

        $ctx = $this->buildContext($school, $ownerType);
        $findings = collect();

        $this->recordQuery($school, $ownerType)->chunkById(500, function ($records) use ($rules, $ctx, &$findings) {
            foreach ($records as $record) {
                foreach ($rules as $rule) {
                    $msg = $rule->check($record, $ctx);
                    if ($msg !== null) {
                        $findings->push([
                            'record_id' => $record->getKey(),
                            'label'     => $this->recordLabel($record),
                            'rule_key'  => $rule->key(),
                            'severity'  => $rule->severity(),
                            'message'   => $msg,
                        ]);
                    }
                }
            }
        });

        return $findings;
    }

    /**
     * Validate and PERSIST a run (replacing the previous results for this
     * owner type). Returns the run id + severity counts.
     *
     * @return array{run_id:string, errors:int, warnings:int, total:int}
     */
    public function runAndStore(\App\Models\School $school, string $ownerType): array
    {
        $findings = $this->validate($school, $ownerType);
        $runId = (string) Str::uuid();
        $now = now();

        $errors   = $findings->where('severity', 'error')->count();
        $warnings = $findings->where('severity', 'warning')->count();
        $checked  = $this->recordQuery($school, $ownerType)->count();

        DB::transaction(function () use ($school, $ownerType, $findings, $runId, $now, $errors, $warnings, $checked) {
            ComplianceRuleResult::where('school_id', $school->id)
                ->where('applies_to', $ownerType)->delete();

            foreach ($findings->chunk(500) as $chunk) {
                ComplianceRuleResult::insert($chunk->map(fn ($f) => [
                    'school_id'    => $school->id,
                    'applies_to'   => $ownerType,
                    'record_id'    => $f['record_id'],
                    'record_label' => $f['label'] ?? null,
                    'rule_key'     => $f['rule_key'],
                    'severity'     => $f['severity'],
                    'message'      => $f['message'],
                    'run_id'       => $runId,
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ])->all());
            }

            // Re-apply accepted exceptions. Results are wiped and rebuilt on
            // every run, so the waiver flag has to be stamped back on from the
            // waiver table or previously-accepted findings would reappear.
            $this->applyWaivers($school, $ownerType);

            // Log the run itself — a clean run stores no findings, and without
            // this row it would be indistinguishable from never having run.
            ComplianceRuleRun::create([
                'school_id'       => $school->id,
                'applies_to'      => $ownerType,
                'records_checked' => $checked,
                'errors'          => $errors,
                'warnings'        => $warnings,
                'ran_by'          => auth()->id(),
                'ran_at'          => $now,
            ]);
        });

        return [
            'run_id'   => $runId,
            'errors'   => $errors,
            'warnings' => $warnings,
            'total'    => $findings->count(),
        ];
    }

    /**
     * Latest stored severity counts for a school across all owner types.
     * EXCLUDES waived findings — an accepted exception is not an outstanding
     * problem, and counting it would keep the readiness score permanently wrong.
     */
    public function storedCounts(\App\Models\School $school): array
    {
        $rows = ComplianceRuleResult::where('school_id', $school->id)
            ->where('is_waived', false)
            ->selectRaw('severity, count(*) as c')->groupBy('severity')->pluck('c', 'severity');
        return [
            'errors'   => (int) ($rows['error'] ?? 0),
            'warnings' => (int) ($rows['warning'] ?? 0),
        ];
    }

    /**
     * Stamp the is_waived flag onto stored results from the waiver table.
     * Expired waivers deliberately do NOT suppress — a review date that has
     * passed means the exception needs looking at again.
     */
    public function applyWaivers(\App\Models\School $school, ?string $ownerType = null): int
    {
        $waivers = ComplianceRuleWaiver::where('school_id', $school->id)
            ->when($ownerType, fn ($q) => $q->where('applies_to', $ownerType))
            ->active()
            ->get(['applies_to', 'record_id', 'rule_key']);

        if ($waivers->isEmpty()) {
            return 0;
        }

        $touched = 0;
        foreach ($waivers->groupBy('applies_to') as $type => $group) {
            foreach ($group->groupBy('rule_key') as $ruleKey => $rows) {
                $touched += ComplianceRuleResult::where('school_id', $school->id)
                    ->where('applies_to', $type)
                    ->where('rule_key', $ruleKey)
                    ->whereIn('record_id', $rows->pluck('record_id')->all())
                    ->update(['is_waived' => true]);
            }
        }

        return $touched;
    }

    /**
     * Whether validation has ever been run for this school. Reads the run log,
     * NOT the findings table — a clean run stores no findings, so checking
     * results would report "never run" for a perfectly validated school.
     */
    public function hasEverRun(\App\Models\School $school, ?string $ownerType = null): bool
    {
        return ComplianceRuleRun::where('school_id', $school->id)
            ->when($ownerType, fn ($q) => $q->where('applies_to', $ownerType))
            ->exists();
    }

    /** The most recent run for an owner type, for "last checked" captions. */
    public function lastRun(\App\Models\School $school, string $ownerType): ?ComplianceRuleRun
    {
        return ComplianceRuleRun::where('school_id', $school->id)
            ->where('applies_to', $ownerType)
            ->orderByDesc('ran_at')->orderByDesc('id')
            ->first();
    }

    private function recordQuery(\App\Models\School $school, string $ownerType)
    {
        return $ownerType === 'staff'
            ? Staff::where('school_id', $school->id)->with('user')
            : Student::where('school_id', $school->id);
    }

    private function recordLabel($record): string
    {
        if ($record instanceof Student) {
            return trim($record->first_name . ' ' . $record->last_name) . ' (' . $record->admission_no . ')';
        }
        return (optional($record->user)->name ?? ('Staff #' . $record->id))
            . ($record->employee_code ? ' (' . $record->employee_code . ')' : '');
    }

    /** Precompute shared context (e.g. PEN duplicate counts) once per run. */
    private function buildContext(\App\Models\School $school, string $ownerType): array
    {
        $ctx = [];
        if ($ownerType === 'student') {
            $ctx['pen_counts'] = Student::where('school_id', $school->id)
                ->whereNotNull('pen_number')->where('pen_number', '!=', '')
                ->selectRaw('pen_number, count(*) as c')
                ->groupBy('pen_number')->pluck('c', 'pen_number')->all();
        }
        return $ctx;
    }
}
