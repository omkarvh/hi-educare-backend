<?php

declare(strict_types=1);

namespace Tests\Unit\Assessment;

use App\Models\AssessmentResult;
use Tests\TestCase;

/**
 * The denormalised `percentage` is the spine of every analytic (so tests with
 * different totals are comparable). syncPercentage() is the only write path —
 * pin its edge cases here.
 */
class AssessmentResultPercentageTest extends TestCase
{
    private function pct(?float $marks, ?float $max): ?float
    {
        $r = new AssessmentResult();
        $r->marks_obtained = $marks;
        $r->max_marks = $max;
        $r->syncPercentage();

        return $r->percentage;
    }

    public function test_basic_percentage(): void
    {
        $this->assertSame(50.0, $this->pct(10.0, 20.0));
        $this->assertSame(100.0, $this->pct(20.0, 20.0));
        $this->assertSame(0.0, $this->pct(0.0, 20.0));
    }

    public function test_rounds_to_two_decimals(): void
    {
        // 1/3 → 33.333… rounds to 33.33
        $this->assertSame(33.33, $this->pct(1.0, 3.0));
        // 2/3 → 66.666… rounds to 66.67
        $this->assertSame(66.67, $this->pct(2.0, 3.0));
    }

    public function test_null_marks_yield_null_percentage(): void
    {
        $this->assertNull($this->pct(null, 20.0));
    }

    public function test_zero_or_missing_max_is_safe(): void
    {
        // Division-by-zero guard: no total means no percentage, never an error.
        $this->assertNull($this->pct(10.0, 0.0));
        $this->assertNull($this->pct(10.0, null));
    }

    public function test_over_total_marks_exceeds_hundred(): void
    {
        // The model itself does not clamp; over-cap rejection lives in the
        // controller. Percentage is a faithful ratio.
        $this->assertSame(120.0, $this->pct(24.0, 20.0));
    }
}
