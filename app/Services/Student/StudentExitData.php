<?php

declare(strict_types=1);

namespace App\Services\Student;

use App\Models\Student;
use Carbon\CarbonInterface;

/**
 * Everything an exit records, in one immutable value object.
 *
 * The TC fields are all optional and all manually entered. There is no number
 * generator on purpose: schools carry legacy numbering that no generator will
 * ever match, and an exit with no certificate at all (struck off, relocated,
 * simply stopped coming) is a completely normal case.
 *
 * @see docs/student-exit-tc-plan.md
 */
readonly class StudentExitData
{
    public function __construct(
        public string $exitType,
        public CarbonInterface $leavingDate,
        public ?string $reason = null,
        public ?string $tcNumber = null,
        public ?CarbonInterface $tcIssuedOn = null,
        public ?int $tcDocumentId = null,
    ) {}

    /** The person status this exit type produces (`left` for all but a graduate). */
    public function resultingStatus(): string
    {
        return Student::statusForExitType($this->exitType);
    }

    public function isGraduation(): bool
    {
        return $this->exitType === Student::EXIT_PASSED_OUT;
    }
}
