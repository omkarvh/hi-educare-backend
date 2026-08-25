<?php

namespace App\Services\Compliance;

use App\Models\School;
use App\Services\Compliance\Reports\BaseGovernmentReport;
use App\Services\Compliance\Reports\UdiseSchoolReport;
use App\Services\Compliance\Reports\UdiseStudentReport;
use App\Services\Compliance\Reports\UdiseTeacherReport;

/**
 * Registry of government report builders. Adding a report = one class + one line.
 * A report is offered to a school only when an installed pack enables it via
 * reportKeys().
 */
class ReportRegistry
{
    /** @var array<int, class-string<BaseGovernmentReport>> */
    private const REPORTS = [
        UdiseStudentReport::class,
        UdiseTeacherReport::class,
        UdiseSchoolReport::class,
    ];

    /** @var array<string, BaseGovernmentReport>|null */
    private static ?array $instances = null;

    public function __construct(private FieldLayerService $fields)
    {
    }

    /** @return array<string, BaseGovernmentReport> */
    public function all(): array
    {
        if (self::$instances === null) {
            self::$instances = [];
            foreach (self::REPORTS as $class) {
                /** @var BaseGovernmentReport $r */
                $r = new $class();
                self::$instances[$r->key()] = $r;
            }
        }
        return self::$instances;
    }

    public function find(string $key): ?BaseGovernmentReport
    {
        return $this->all()[$key] ?? null;
    }

    /**
     * Reports the school has enabled via installed packs' reportKeys().
     *
     * @return BaseGovernmentReport[]
     */
    public function activeFor(School $school): array
    {
        $enabled = [];
        foreach ($this->fields->installedPacks($school) as $pack) {
            foreach ($pack->reportKeys() as $key) {
                $enabled[$key] = true;
            }
        }
        return array_values(array_filter($this->all(), fn ($r) => isset($enabled[$r->key()])));
    }
}
