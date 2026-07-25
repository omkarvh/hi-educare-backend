<?php

declare(strict_types=1);

namespace Tests\Unit\Assessment;

use App\Enums\Assessment\AssessmentType;
use App\Enums\Assessment\ConductedVia;
use App\Enums\Assessment\Frequency;
use App\Enums\Assessment\OccurrenceStatus;
use App\Services\Assessment\AssessmentAnalytics;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

/**
 * Pure-logic coverage for the assessment enums + grade banding. No database,
 * so these run on the default sqlite suite and are the fast first line of
 * defence against a stray label/value/recurrence regression.
 */
class AssessmentEnumsTest extends TestCase
{
    public function test_assessment_type_options_cover_every_case_with_labels(): void
    {
        $options = AssessmentType::options();

        $this->assertCount(count(AssessmentType::cases()), $options);
        foreach (AssessmentType::cases() as $case) {
            $this->assertArrayHasKey($case->value, $options);
            $this->assertNotEmpty($options[$case->value]);
            $this->assertSame($case->label(), $options[$case->value]);
        }
        $this->assertSame('Quiz', AssessmentType::Quiz->label());
        $this->assertSame('Assignment', AssessmentType::Assignment->label());
    }

    public function test_conducted_via_options_cover_every_case(): void
    {
        $options = ConductedVia::options();
        $this->assertCount(count(ConductedVia::cases()), $options);
        $this->assertSame('Online Exam module', ConductedVia::OnlineExam->label());
    }

    public function test_frequency_recurring_flags(): void
    {
        $this->assertTrue(Frequency::Weekly->isRecurring());
        $this->assertTrue(Frequency::Fortnightly->isRecurring());
        $this->assertTrue(Frequency::Monthly->isRecurring());
        $this->assertFalse(Frequency::Once->isRecurring());
        $this->assertFalse(Frequency::Custom->isRecurring());
    }

    public function test_frequency_next_date_math(): void
    {
        $from = Carbon::parse('2026-01-15');

        $this->assertSame('2026-01-22', Frequency::Weekly->nextDate($from)->toDateString());
        $this->assertSame('2026-01-29', Frequency::Fortnightly->nextDate($from)->toDateString());
        $this->assertSame('2026-02-15', Frequency::Monthly->nextDate($from)->toDateString());

        // Non-recurring cadences never produce a next date.
        $this->assertNull(Frequency::Once->nextDate($from));
        $this->assertNull(Frequency::Custom->nextDate($from));
    }

    public function test_monthly_next_date_does_not_overflow_month(): void
    {
        // 31 Jan + 1 month must clamp to 28 Feb, not skip to March.
        $this->assertSame('2026-02-28', Frequency::Monthly->nextDate(Carbon::parse('2026-01-31'))->toDateString());
    }

    public function test_occurrence_status_lock_and_publish_semantics(): void
    {
        $this->assertTrue(OccurrenceStatus::Published->isPublished());
        $this->assertTrue(OccurrenceStatus::Published->isLocked());
        $this->assertTrue(OccurrenceStatus::Cancelled->isLocked());

        foreach ([OccurrenceStatus::Scheduled, OccurrenceStatus::Open, OccurrenceStatus::Grading] as $open) {
            $this->assertFalse($open->isLocked(), "{$open->value} must be editable");
            $this->assertFalse($open->isPublished(), "{$open->value} must not be published");
        }
    }

    public function test_grade_bands_map_percentages_correctly(): void
    {
        $this->assertNull(AssessmentAnalytics::gradeFor(null));
        $this->assertSame('A+', AssessmentAnalytics::gradeFor(95.0)['letter']);
        $this->assertSame('A+', AssessmentAnalytics::gradeFor(90.0)['letter']);
        $this->assertSame('A', AssessmentAnalytics::gradeFor(80.0)['letter']);
        $this->assertSame('B', AssessmentAnalytics::gradeFor(70.0)['letter']);
        $this->assertSame('C', AssessmentAnalytics::gradeFor(60.0)['letter']);
        $this->assertSame('D', AssessmentAnalytics::gradeFor(50.0)['letter']);
        $this->assertSame('E', AssessmentAnalytics::gradeFor(40.0)['letter']);
        $this->assertSame('F', AssessmentAnalytics::gradeFor(39.9)['letter']);
        $this->assertSame('F', AssessmentAnalytics::gradeFor(0.0)['letter']);
    }
}
