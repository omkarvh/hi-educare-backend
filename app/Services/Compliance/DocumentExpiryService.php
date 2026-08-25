<?php

namespace App\Services\Compliance;

use App\Models\ComplianceDocument;
use App\Models\School;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Computes document status (no_expiry / valid / expiring / expired) and builds
 * the pack-driven compliance checklist. The status engine is what the vault,
 * checklist and dashboard read in real time; the scheduled scan just persists
 * fresh statuses and surfaces a per-school summary (see ScanComplianceDocuments).
 */
class DocumentExpiryService
{
    /** Default reminder windows (days before expiry) when a doc sets none. */
    public const DEFAULT_REMINDER_DAYS = [30, 7];

    public function __construct(private PackRegistry $registry, private FieldLayerService $fields)
    {
    }

    /** Compute the status a document should have as of $asOf. */
    public function computeStatus(ComplianceDocument $doc, ?Carbon $asOf = null): string
    {
        if ($doc->expiry_date === null) {
            return ComplianceDocument::STATUS_NO_EXPIRY;
        }

        $asOf = ($asOf ?? Carbon::today())->copy()->startOfDay();
        $expiry = $doc->expiry_date->copy()->startOfDay();

        if ($expiry->lt($asOf)) {
            return ComplianceDocument::STATUS_EXPIRED;
        }

        $windows = $doc->reminder_days ?: self::DEFAULT_REMINDER_DAYS;
        $leadDays = $windows ? max($windows) : 0;

        if ($expiry->lte($asOf->copy()->addDays($leadDays))) {
            return ComplianceDocument::STATUS_EXPIRING;
        }

        return ComplianceDocument::STATUS_VALID;
    }

    /** Recompute and persist a single document's status. Returns true if changed. */
    public function refresh(ComplianceDocument $doc): bool
    {
        $status = $this->computeStatus($doc);
        if ($doc->status !== $status) {
            $doc->status = $status;
            $doc->saveQuietly();
            return true;
        }
        return false;
    }

    /**
     * Recompute statuses for one school (or all when null — scheduler context,
     * where SchoolScope is inert). Returns a per-school summary of counts.
     *
     * @return array<int, array{expiring:int, expired:int, total:int}>
     */
    public function scan(?int $schoolId = null): array
    {
        $query = ComplianceDocument::query()->withExpiry();
        if ($schoolId) {
            $query->where('school_id', $schoolId);
        }

        $summary = [];
        $query->chunkById(500, function (Collection $docs) use (&$summary) {
            foreach ($docs as $doc) {
                $this->refresh($doc);
                $sid = $doc->school_id;
                $summary[$sid] ??= ['expiring' => 0, 'expired' => 0, 'total' => 0];
                $summary[$sid]['total']++;
                if ($doc->status === ComplianceDocument::STATUS_EXPIRING) {
                    $summary[$sid]['expiring']++;
                } elseif ($doc->status === ComplianceDocument::STATUS_EXPIRED) {
                    $summary[$sid]['expired']++;
                }
            }
        });

        return $summary;
    }

    /**
     * The compliance checklist for a school: every document category the
     * installed packs expect (for the given owner type), matched against the
     * latest document on file. This is the "are we inspection-ready?" view.
     *
     * @return Collection<int, array{category:string, label:string, expires:bool,
     *         document:?ComplianceDocument, status:string}>
     *         status ∈ missing | no_expiry | valid | expiring | expired
     */
    public function checklist(School $school, string $ownerType = ComplianceDocument::OWNER_SCHOOL): Collection
    {
        $categories = $this->expectedCategories($school, $ownerType);

        // Latest document per category for this owner type (school-level only here).
        $docs = ComplianceDocument::where('school_id', $school->id)
            ->where('owner_type', $ownerType)
            ->whereIn('category', array_keys($categories))
            ->orderByDesc('expiry_date')
            ->orderByDesc('updated_at')
            ->get()
            ->groupBy('category');

        $rows = [];
        foreach ($categories as $key => $meta) {
            /** @var ComplianceDocument|null $doc */
            $doc = optional($docs->get($key))->first();
            $rows[] = [
                'category' => $key,
                'label'    => $meta['label'],
                'expires'  => (bool) ($meta['expires'] ?? false),
                'document' => $doc,
                'status'   => $doc ? $doc->status : 'missing',
            ];
        }

        return collect($rows);
    }

    /**
     * Document categories the installed packs expect for an owner type.
     *
     * @return array<string, array> key => ['label' => ..., 'owner' => ..., 'expires' => bool]
     */
    public function expectedCategories(School $school, string $ownerType): array
    {
        $out = [];
        foreach ($this->fields->installedPacks($school) as $pack) {
            foreach ($pack->documentCategories() as $key => $meta) {
                if (($meta['owner'] ?? 'school') !== $ownerType) {
                    continue;
                }
                $out[$key] ??= $meta; // first pack to declare a category wins
            }
        }
        return $out;
    }
}
