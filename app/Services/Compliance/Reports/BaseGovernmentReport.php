<?php

namespace App\Services\Compliance\Reports;

use App\Models\School;

/**
 * A government report builder — self-describing (header columns + row generator)
 * so the download route stays generic. Enabled per school via a pack's
 * reportKeys(). Output is a validated, schema-shaped CSV.
 *
 * NOTE: official UDISE+/SARAS import layouts change yearly. These builders
 * produce a UDISE-*format* export to verify against the current official
 * template — not a live government API submission.
 */
abstract class BaseGovernmentReport
{
    abstract public function key(): string;

    abstract public function label(): string;

    abstract public function description(): string;

    /** student | staff | school — drives which validator run gates the export. */
    abstract public function appliesTo(): string;

    /** Ordered header row. @return string[] */
    abstract public function columns(): array;

    /**
     * Yield data rows aligned to columns(). Use a generator to stream large sets.
     *
     * @return iterable<int, array>
     */
    abstract public function rows(School $school): iterable;

    public function filename(School $school): string
    {
        return $this->key() . '_' . $school->id . '_' . now()->format('Ymd_His') . '.csv';
    }
}
