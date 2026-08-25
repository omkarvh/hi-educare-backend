<?php

namespace App\Services\Compliance;

use App\Models\ComplianceDocument;
use App\Models\School;
use App\Models\Staff;
use App\Models\Student;
use Carbon\Carbon;

/**
 * Turns everything the module captures into the headline readiness scores
 * (UDISE % / CBSE % / School Health %) and a risk summary — the "School is X%
 * ready" story. Computed cheaply from already-stored data:
 *   - profile completeness (ComplianceProfile)
 *   - document readiness (DocumentExpiryService::checklist)
 *   - data quality (cached validator counts vs record totals)
 *   - SQAAF & infrastructure (ComplianceProfile blobs)
 *
 * Each headline score is a weighted average of components; unavailable
 * components are dropped and weights renormalised so a score is never unfairly
 * dragged down by something that does not apply.
 */
class ReadinessScoreService
{
    public function __construct(
        private FieldLayerService $fields,
        private ComplianceProfileService $profiles,
        private DocumentExpiryService $documents,
        private ComplianceRuleEngine $engine,
    ) {
    }

    public function forSchool(School $school): array
    {
        $profile   = $this->profiles->forSchool($school);
        $checklist = $this->documents->checklist($school, ComplianceDocument::OWNER_SCHOOL)
            ->concat($this->documents->checklist($school, ComplianceDocument::OWNER_STAFF));

        $components = [
            'profile'        => $this->profileComponent($profile),
            'documents'      => $this->documentComponent($checklist),
            'data'           => $this->dataComponent($school),
            'sqaaf'          => $this->sqaafComponent($profile),
            'infrastructure' => $this->infraComponent($profile),
            'affiliation'    => $this->affiliationComponent($profile),
        ];

        $weights = config('compliance.score_weights');
        $isCbse  = $this->isCbse($school);

        $scores = [
            'udise'  => $this->weighted($components, $weights['udise']),
            'health' => $this->weighted($components, $weights['health']),
        ];
        $scores['cbse'] = $isCbse
            ? $this->weighted($components, $weights['cbse'])
            : ['percent' => null, 'available' => false, 'components' => []];

        return [
            'scores'     => $scores,
            'risk'       => $this->risk($school, $checklist, $profile),
            'components' => $components,
        ];
    }

    // ------------------------------------------------------------------ components

    /** Each component: ['label','percent'(0-100|null),'detail','available']. */
    private function profileComponent($profile): array
    {
        $keys = config('compliance.profile_key_fields', []);
        $filled = 0;
        foreach ($keys as $k) {
            if (!empty($profile->{$k})) {
                $filled++;
            }
        }
        $total = max(1, count($keys));
        return [
            'label'     => 'School profile',
            'percent'   => (int) round($filled / $total * 100),
            'detail'    => "{$filled}/{$total} key fields filled",
            'available' => true,
        ];
    }

    private function documentComponent($checklist): array
    {
        $total = $checklist->count();
        if ($total === 0) {
            return ['label' => 'Statutory documents', 'percent' => null, 'detail' => 'No expected documents', 'available' => false];
        }
        $ok = $checklist->whereIn('status', [ComplianceDocument::STATUS_VALID, ComplianceDocument::STATUS_NO_EXPIRY])->count();
        return [
            'label'     => 'Statutory documents',
            'percent'   => (int) round($ok / $total * 100),
            'detail'    => "{$ok}/{$total} on file & valid",
            'available' => true,
        ];
    }

    private function dataComponent(School $school): array
    {
        $records = Student::where('school_id', $school->id)->count()
            + Staff::where('school_id', $school->id)->count();
        if ($records === 0) {
            return ['label' => 'Data quality', 'percent' => null, 'detail' => 'No records', 'available' => false];
        }
        $counts = $this->engine->storedCounts($school);
        $errors = $counts['errors'];
        // Error rate capped at 1; 0 errors → 100%.
        $percent = (int) round(100 * (1 - min(1, $errors / max(1, $records))));
        return [
            'label'     => 'Data quality',
            'percent'   => $percent,
            'detail'    => $errors === 0 ? 'No validation errors' : "{$errors} validation error(s)",
            'available' => true,
        ];
    }

    private function sqaafComponent($profile): array
    {
        $domains = config('compliance.sqaaf_domains', []);
        $total = count($domains);
        if ($total === 0) {
            return ['label' => 'SQAAF', 'percent' => null, 'detail' => '', 'available' => false];
        }
        $sqaaf = (array) $profile->sqaaf;
        $sum = 0;
        foreach (array_keys($domains) as $k) {
            $sum += (int) ($sqaaf[$k] ?? 0);
        }
        $percent = (int) round($sum / ($total * 4) * 100); // 4 = max score
        $rated = count(array_filter($sqaaf, fn ($v) => $v !== null && $v !== ''));
        return [
            'label'     => 'SQAAF self-assessment',
            'percent'   => $percent,
            'detail'    => "{$rated}/{$total} domains rated",
            'available' => true,
        ];
    }

    private function infraComponent($profile): array
    {
        $items = collect(config('compliance.infrastructure', []))->flatMap(fn ($g) => array_keys($g))->all();
        $total = count($items);
        if ($total === 0) {
            return ['label' => 'Infrastructure', 'percent' => null, 'detail' => '', 'available' => false];
        }
        $infra = (array) $profile->infra;
        $positive = 0;
        foreach ($items as $k) {
            $v = $infra[$k] ?? null;
            if ($v === true || (is_numeric($v) && (int) $v > 0) || (is_string($v) && $v !== '')) {
                $positive++;
            }
        }
        return [
            'label'     => 'Infrastructure',
            'percent'   => (int) round($positive / $total * 100),
            'detail'    => "{$positive}/{$total} facilities present",
            'available' => true,
        ];
    }

    private function affiliationComponent($profile): array
    {
        if (empty($profile->affiliation_valid_to)) {
            return ['label' => 'Affiliation', 'percent' => 0, 'detail' => 'No validity date set', 'available' => true];
        }
        $daysLeft = Carbon::today()->diffInDays(Carbon::parse($profile->affiliation_valid_to), false);
        $percent = $daysLeft < 0 ? 0 : ($daysLeft < 90 ? 50 : 100);
        $detail = $daysLeft < 0 ? 'Expired' : ($daysLeft < 90 ? "Expires in {$daysLeft} days" : 'Valid');
        return ['label' => 'Affiliation', 'percent' => $percent, 'detail' => $detail, 'available' => true];
    }

    // ------------------------------------------------------------------ helpers

    /** Weighted average over available components; renormalises weights. */
    private function weighted(array $components, array $weights): array
    {
        $sum = 0.0;
        $wsum = 0.0;
        $used = [];
        foreach ($weights as $key => $w) {
            $c = $components[$key] ?? null;
            if (!$c || !$c['available'] || $c['percent'] === null) {
                continue;
            }
            $sum += $c['percent'] * $w;
            $wsum += $w;
            $used[$key] = $c;
        }
        return [
            'percent'    => $wsum > 0 ? (int) round($sum / $wsum) : null,
            'available'  => $wsum > 0,
            'components' => $used,
        ];
    }

    private function isCbse(School $school): bool
    {
        foreach ($this->fields->installedPacks($school) as $pack) {
            if (strtoupper((string) $pack->board()) === 'CBSE') {
                return true;
            }
        }
        return false;
    }

    private function risk(School $school, $checklist, $profile): array
    {
        $items = [];

        $expired = $checklist->where('status', ComplianceDocument::STATUS_EXPIRED);
        foreach ($expired as $row) {
            $items[] = ['label' => $row['label'] . ' expired', 'severity' => 'high'];
        }
        $missing = $checklist->where('status', 'missing')->where('expires', true);
        if ($missing->count() > 0) {
            $items[] = ['label' => $missing->count() . ' expected document(s) missing', 'severity' => 'medium'];
        }
        $expiring = $checklist->where('status', ComplianceDocument::STATUS_EXPIRING);
        if ($expiring->count() > 0) {
            $items[] = ['label' => $expiring->count() . ' document(s) expiring soon', 'severity' => 'medium'];
        }

        if (!empty($profile->affiliation_valid_to) && Carbon::parse($profile->affiliation_valid_to)->isPast()) {
            $items[] = ['label' => 'Affiliation has expired', 'severity' => 'high'];
        }

        $errors = $this->engine->storedCounts($school)['errors'];
        if ($errors > 0) {
            $items[] = ['label' => "{$errors} data validation error(s)", 'severity' => $errors > 20 ? 'high' : 'medium'];
        }

        $level = 'low';
        if (collect($items)->contains(fn ($i) => $i['severity'] === 'high')) {
            $level = 'high';
        } elseif (collect($items)->contains(fn ($i) => $i['severity'] === 'medium')) {
            $level = 'medium';
        }

        return ['level' => $level, 'items' => array_slice($items, 0, 8)];
    }
}
