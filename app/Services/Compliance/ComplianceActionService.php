<?php

namespace App\Services\Compliance;

use App\Models\ComplianceDocument;
use App\Models\ComplianceFieldValue;
use App\Models\School;
use App\Models\Staff;
use App\Models\Student;
use App\Services\Compliance\Packs\FieldDefinition;
use App\Support\AcademicContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Turns the module's state into a RANKED LIST OF NEXT ACTIONS.
 *
 * The dashboard used to show scores and then four links to other screens, which
 * left the compliance officer to work out what to actually do. This service
 * answers "what do I fix first?" directly: every finding across the profile,
 * document vault, validator and record data becomes a task with a severity, a
 * deadline where one exists, and a deep link that lands on the exact screen —
 * pre-filtered — where the fix happens.
 *
 * Cheap by construction (counts, not row scans) and cached briefly, because it
 * runs on every dashboard load.
 */
class ComplianceActionService
{
    /** Ranking weight per severity — higher sorts first. */
    private const SEVERITY_RANK = ['critical' => 4, 'high' => 3, 'medium' => 2, 'low' => 1];

    /** Dashboard-load cache. Short: the officer fixes things and expects movement. */
    private const CACHE_TTL_SECONDS = 300;

    public function __construct(
        private FieldLayerService $fields,
        private ComplianceProfileService $profiles,
        private DocumentExpiryService $documents,
        private ComplianceRuleEngine $engine,
    ) {
    }

    /**
     * @return array<int, array{key:string, title:string, detail:string, severity:string,
     *         due:?string, url:string, cta:string, icon:string, count:?int}>
     */
    public function forSchool(School $school, bool $fresh = false): array
    {
        $key = "compliance:actions:{$school->id}:" . (AcademicContext::effectiveId() ?: 0);

        if ($fresh) {
            Cache::forget($key);
        }

        return Cache::remember($key, self::CACHE_TTL_SECONDS, fn () => $this->build($school));
    }

    public function forget(School $school): void
    {
        Cache::forget("compliance:actions:{$school->id}:" . (AcademicContext::effectiveId() ?: 0));
    }

    // ---------------------------------------------------------------------

    private function build(School $school): array
    {
        $actions = [];

        // 0. Nothing works without a pack — this is the only action until then.
        if (empty($this->fields->installedPacks($school))) {
            return [[
                'key'      => 'install_pack',
                'title'    => 'Install a Compliance Pack',
                'detail'   => 'Pick your country and board so the right statutory fields, documents and reports switch on.',
                'severity' => 'critical',
                'due'      => null,
                'url'      => route('school.compliance.packs.index'),
                'cta'      => 'Choose a pack',
                'icon'     => 'fa-box-open',
                'count'    => null,
            ]];
        }

        $profile   = $this->profiles->forSchool($school);
        $checklist = $this->documents->checklist($school, ComplianceDocument::OWNER_SCHOOL)
            ->concat($this->documents->checklist($school, ComplianceDocument::OWNER_STAFF));

        $actions = array_merge(
            $actions,
            $this->documentActions($checklist),
            $this->affiliationActions($profile),
            $this->profileActions($profile),
            $this->validatorActions($school),
            $this->dataGapActions($school),
        );

        usort($actions, function ($a, $b) {
            $rank = (self::SEVERITY_RANK[$b['severity']] ?? 0) <=> (self::SEVERITY_RANK[$a['severity']] ?? 0);
            if ($rank !== 0) {
                return $rank;
            }
            // Then by deadline (soonest first; undated last), then by size.
            $aDue = $a['due'] ? strtotime($a['due']) : PHP_INT_MAX;
            $bDue = $b['due'] ? strtotime($b['due']) : PHP_INT_MAX;
            if ($aDue !== $bDue) {
                return $aDue <=> $bDue;
            }
            return ($b['count'] ?? 0) <=> ($a['count'] ?? 0);
        });

        return $actions;
    }

    /** Expired / expiring / missing statutory documents. */
    private function documentActions($checklist): array
    {
        $actions = [];

        $expired = $checklist->where('status', ComplianceDocument::STATUS_EXPIRED);
        if ($expired->count() > 0) {
            $actions[] = [
                'key'      => 'documents_expired',
                'title'    => $expired->count() === 1
                    ? 'Renew ' . $expired->first()['label']
                    : 'Renew ' . $expired->count() . ' expired documents',
                'detail'   => $expired->pluck('label')->take(3)->implode(', ')
                    . ($expired->count() > 3 ? ' and ' . ($expired->count() - 3) . ' more' : ''),
                'severity' => 'critical',
                'due'      => optional($expired->first()['document'] ?? null)?->expiry_date?->toDateString(),
                'url'      => route('school.compliance.documents.index', ['status' => ComplianceDocument::STATUS_EXPIRED]),
                'cta'      => 'Open vault',
                'icon'     => 'fa-times-circle',
                'count'    => $expired->count(),
            ];
        }

        $expiring = $checklist->where('status', ComplianceDocument::STATUS_EXPIRING);
        if ($expiring->count() > 0) {
            $soonest = $expiring
                ->filter(fn ($r) => ($r['document'] ?? null) && $r['document']->expiry_date)
                ->sortBy(fn ($r) => $r['document']->expiry_date)
                ->first();

            $actions[] = [
                'key'      => 'documents_expiring',
                'title'    => $expiring->count() . ' document(s) expiring soon',
                'detail'   => $soonest
                    ? 'Soonest: ' . $soonest['label'] . ' on ' . $soonest['document']->expiry_date->format('d M Y')
                    : 'Renew before the expiry window closes.',
                'severity' => 'high',
                'due'      => $soonest ? $soonest['document']->expiry_date->toDateString() : null,
                'url'      => route('school.compliance.documents.index', ['status' => ComplianceDocument::STATUS_EXPIRING]),
                'cta'      => 'Open vault',
                'icon'     => 'fa-exclamation-circle',
                'count'    => $expiring->count(),
            ];
        }

        $missing = $checklist->where('status', 'missing');
        if ($missing->count() > 0) {
            $actions[] = [
                'key'      => 'documents_missing',
                'title'    => 'Upload ' . $missing->count() . ' missing statutory document(s)',
                'detail'   => $missing->pluck('label')->take(3)->implode(', ')
                    . ($missing->count() > 3 ? ' and ' . ($missing->count() - 3) . ' more' : ''),
                'severity' => 'high',
                'due'      => null,
                'url'      => route('school.compliance.checklist'),
                'cta'      => 'Open checklist',
                'icon'     => 'fa-folder-plus',
                'count'    => $missing->count(),
            ];
        }

        return $actions;
    }

    private function affiliationActions($profile): array
    {
        if (empty($profile->affiliation_valid_to)) {
            return [];
        }

        $validTo = Carbon::parse($profile->affiliation_valid_to);
        $days = (int) Carbon::today()->diffInDays($validTo, false);

        if ($days < 0) {
            return [[
                'key'      => 'affiliation_expired',
                'title'    => 'Affiliation has expired',
                'detail'   => 'Validity ended ' . $validTo->format('d M Y') . ' (' . abs($days) . ' days ago).',
                'severity' => 'critical',
                'due'      => $validTo->toDateString(),
                'url'      => route('school.compliance.profile.edit'),
                'cta'      => 'Update profile',
                'icon'     => 'fa-certificate',
                'count'    => null,
            ]];
        }

        if ($days <= 180) {
            return [[
                'key'      => 'affiliation_expiring',
                'title'    => 'Start affiliation renewal',
                'detail'   => 'Affiliation is valid until ' . $validTo->format('d M Y') . ' — ' . $days . ' days left.',
                'severity' => $days <= 90 ? 'high' : 'medium',
                'due'      => $validTo->toDateString(),
                'url'      => route('school.compliance.inspections.index'),
                'cta'      => 'Renewal checklist',
                'icon'     => 'fa-certificate',
                'count'    => null,
            ]];
        }

        return [];
    }

    private function profileActions($profile): array
    {
        $keys = config('compliance.profile_key_fields', []);
        $missing = [];
        foreach ($keys as $k) {
            if (empty($profile->{$k})) {
                $missing[] = $k;
            }
        }

        if (empty($missing)) {
            return [];
        }

        return [[
            'key'      => 'profile_incomplete',
            'title'    => 'Complete the school compliance profile',
            'detail'   => count($missing) . ' of ' . count($keys) . ' key fields are still blank ('
                . collect($missing)->take(3)->map(fn ($k) => str_replace('_', ' ', $k))->implode(', ') . ').',
            'severity' => count($missing) > (count($keys) / 2) ? 'high' : 'medium',
            'due'      => null,
            'url'      => route('school.compliance.profile.edit'),
            'cta'      => 'Edit profile',
            'icon'     => 'fa-school',
            'count'    => count($missing),
        ]];
    }

    private function validatorActions(School $school): array
    {
        $counts = $this->engine->storedCounts($school);
        $actions = [];

        if (($counts['errors'] ?? 0) > 0) {
            $actions[] = [
                'key'      => 'validator_errors',
                'title'    => 'Fix ' . $counts['errors'] . ' data validation error(s)',
                'detail'   => 'These block a clean government export — invalid Aadhaar, duplicate APAAR, bad dates.',
                'severity' => $counts['errors'] > 20 ? 'critical' : 'high',
                'due'      => null,
                'url'      => route('school.compliance.validator.index', ['owner_type' => 'student']),
                'cta'      => 'Open validator',
                'icon'     => 'fa-check-double',
                'count'    => $counts['errors'],
            ];
        }

        if (($counts['errors'] ?? 0) === 0 && ($counts['warnings'] ?? 0) === 0 && !$this->engine->hasEverRun($school)) {
            $actions[] = [
                'key'      => 'validator_never_run',
                'title'    => 'Run the data validator',
                'detail'   => 'Nothing has been checked yet — run it to find missing APAAR, bad Aadhaar and date issues.',
                'severity' => 'medium',
                'due'      => null,
                'url'      => route('school.compliance.validator.index', ['owner_type' => 'student']),
                'cta'      => 'Open validator',
                'icon'     => 'fa-play',
                'count'    => null,
            ];
        }

        return $actions;
    }

    /**
     * The biggest real-world gap: statutory fields blank across many records.
     *
     * Emits ONE task per owner type, not one per field. Eleven near-identical
     * "254 students missing X" rows technically describe the data but bury every
     * other finding and give the officer nothing to decide on — the fix for all
     * of them is the same single trip to the bulk grid anyway.
     *
     * Severity comes from COVERAGE, not the pack's `required` flag. A field
     * blank on every record blocks the filing whether or not a pack author
     * marked it mandatory — APAAR at 0/254 is not a "low priority" item.
     */
    private function dataGapActions(School $school): array
    {
        $actions = [];

        foreach ([FieldDefinition::APPLIES_STUDENT, FieldDefinition::APPLIES_STAFF] as $ownerType) {
            $active = $this->fields->activeFields($school, $ownerType);
            if ($active->isEmpty()) {
                continue;
            }

            $ids = $this->cohortIds($school, $ownerType);
            $total = count($ids);
            if ($total === 0) {
                continue;
            }

            // One grouped query covers every EAV-backed field at once.
            $eavFilled = ComplianceFieldValue::where('school_id', $school->id)
                ->where('applies_to', $ownerType)
                ->whereIn('record_id', $ids)
                ->where('value', '!=', '')
                ->whereNotNull('value')
                ->selectRaw('field_key, COUNT(DISTINCT record_id) as c')
                ->groupBy('field_key')
                ->pluck('c', 'field_key');

            $gaps = [];
            foreach ($active as $f) {
                if ($f['storage'] === FieldDefinition::STORAGE_COLUMN) {
                    $table = $ownerType === FieldDefinition::APPLIES_STUDENT ? 'students' : 'staff';
                    $filled = DB::table($table)
                        ->whereIn('id', $ids)
                        ->whereNotNull($f['column'])
                        ->where($f['column'], '!=', '')
                        ->count();
                } else {
                    $filled = (int) ($eavFilled[$f['key']] ?? 0);
                }

                $missing = $total - $filled;
                if ($missing <= 0) {
                    continue;
                }

                $share = $missing / $total;
                // Only surface a gap that is actually worth a trip to the grid.
                if ($share < 0.05 && $missing < 5) {
                    continue;
                }

                $gaps[] = ['label' => $f['label'], 'missing' => $missing, 'share' => $share, 'required' => $f['required']];
            }

            if (empty($gaps)) {
                continue;
            }

            usort($gaps, fn ($a, $b) => $b['missing'] <=> $a['missing']);
            $worstShare = max(array_column($gaps, 'share'));
            $anyRequired = (bool) array_filter(array_column($gaps, 'required'));

            $severity = match (true) {
                $worstShare >= 0.9 || ($anyRequired && $worstShare > 0.5) => 'high',
                $worstShare >= 0.3 => 'medium',
                default => 'low',
            };

            $noun = $ownerType === FieldDefinition::APPLIES_STUDENT ? 'student' : 'staff';
            $names = collect($gaps)->take(3)->map(fn ($g) => $g['label'])->implode(', ');

            $actions[] = [
                'key'      => 'data_gap_' . $ownerType,
                'title'    => count($gaps) === 1
                    ? $gaps[0]['missing'] . ' ' . $noun . ' record(s) missing ' . $gaps[0]['label']
                    : count($gaps) . ' statutory ' . $noun . ' field(s) incomplete',
                'detail'   => $names . (count($gaps) > 3 ? ' and ' . (count($gaps) - 3) . ' more' : '')
                    . ' — worst gap ' . $gaps[0]['missing'] . ' of ' . $total
                    . '. Fill them on one grid, or import a CSV.',
                'severity' => $severity,
                'due'      => null,
                'url'      => route('school.compliance.records.grid', ['owner_type' => $ownerType]),
                'cta'      => 'Bulk entry',
                'icon'     => 'fa-table',
                'count'    => $gaps[0]['missing'],
            ];
        }

        return $actions;
    }

    /**
     * The cohort compliance actually reports on — roster students for the pinned
     * session, serving staff. Same definition the records screens use.
     *
     * @return int[]
     */
    private function cohortIds(School $school, string $ownerType): array
    {
        if ($ownerType === FieldDefinition::APPLIES_STUDENT) {
            return Student::onRoster(AcademicContext::effectiveId())
                ->pluck('students.id')->map(fn ($v) => (int) $v)->all();
        }

        return Staff::where('school_id', $school->id)
            ->whereNotIn('status', Staff::BLOCKED_LOGIN_STATUSES)
            ->pluck('id')->map(fn ($v) => (int) $v)->all();
    }
}
