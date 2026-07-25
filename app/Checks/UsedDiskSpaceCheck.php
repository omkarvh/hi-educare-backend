<?php

namespace App\Checks;

use Spatie\Health\Checks\Check;
use Spatie\Health\Checks\Result;

/**
 * Cross-platform replacement for Spatie's UsedDiskSpaceCheck.
 *
 * Spatie's version shells out to `df -P`, which does not exist on Windows.
 * The empty output makes its `/(\d*)%/` regex throw RegexFailed, so the
 * whole System Health page reports the check as "did not complete".
 *
 * This uses PHP's disk_total_space()/disk_free_space(), which work on both
 * Windows and Linux, and keeps the same fluent API so it's a drop-in swap.
 */
class UsedDiskSpaceCheck extends Check
{
    protected int $warningThreshold = 70;

    protected int $errorThreshold = 90;

    protected ?string $path = null;

    public function filesystemName(string $path): self
    {
        $this->path = $path;

        return $this;
    }

    public function warnWhenUsedSpaceIsAbovePercentage(int $percentage): self
    {
        $this->warningThreshold = $percentage;

        return $this;
    }

    public function failWhenUsedSpaceIsAbovePercentage(int $percentage): self
    {
        $this->errorThreshold = $percentage;

        return $this;
    }

    public function run(): Result
    {
        $this->label('Used Disk Space');

        $diskSpaceUsedPercentage = $this->getDiskUsagePercentage();

        if ($diskSpaceUsedPercentage === null) {
            return Result::make()->failed('Unable to determine disk usage.');
        }

        $result = Result::make()
            ->meta(['disk_space_used_percentage' => $diskSpaceUsedPercentage])
            ->shortSummary($diskSpaceUsedPercentage.'%');

        if ($diskSpaceUsedPercentage > $this->errorThreshold) {
            return $result->failed("The disk is almost full ({$diskSpaceUsedPercentage}% used).");
        }

        if ($diskSpaceUsedPercentage > $this->warningThreshold) {
            return $result->warning("The disk is almost full ({$diskSpaceUsedPercentage}% used).");
        }

        return $result->ok("Disk usage is healthy ({$diskSpaceUsedPercentage}% used).");
    }

    protected function getDiskUsagePercentage(): ?int
    {
        $path = $this->path ?: base_path();

        $total = @disk_total_space($path);
        $free = @disk_free_space($path);

        if ($total === false || $free === false || $total <= 0) {
            return null;
        }

        return (int) round((($total - $free) / $total) * 100);
    }
}
