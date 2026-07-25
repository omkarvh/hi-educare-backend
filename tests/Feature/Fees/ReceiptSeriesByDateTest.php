<?php

declare(strict_types=1);

namespace Tests\Feature\Fees;

use App\Models\AcademicSession;
use App\Models\School;
use App\Services\ReceiptNumberService;
use App\Support\AcademicContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Receipt numbering must follow the PAYMENT DATE's covering session — never
 * the pinned viewing context. Schools keep their configured format (prefix,
 * session segment, padding); only the session-resolution rule is under test.
 *
 * Runs against the dev MySQL database inside a rolled-back transaction.
 */
class ReceiptSeriesByDateTest extends TestCase
{
    use DatabaseTransactions;

    private School $school;
    private AcademicSession $current;
    private AcademicSession $future;

    protected function setUp(): void
    {
        foreach (['DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'backend-webx'] as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        parent::setUp();

        $this->school = School::query()->orderBy('id')->firstOrFail();

        // A dated current session covering today (reuse the school's real one,
        // forcing dates if a legacy row lacks them — rolled back afterwards).
        $this->current = AcademicSession::where('school_id', $this->school->id)->where('is_current', true)->first()
            ?? AcademicSession::create(['school_id' => $this->school->id, 'name' => '2026-2027', 'is_current' => true]);
        if (!$this->current->start_date || !$this->current->end_date || !$this->current->covers(Carbon::today())) {
            $this->current->forceFill([
                'start_date' => Carbon::today()->startOfYear(),
                'end_date'   => Carbon::today()->endOfYear(),
            ])->save();
        }

        // A far-future dated session nobody's data can collide with.
        $this->future = AcademicSession::create([
            'school_id'  => $this->school->id,
            'name'       => '2097-2098',
            'is_current' => false,
            'start_date' => '2097-04-01',
            'end_date'   => '2098-03-31',
        ]);

        // Deterministic school format: prefix + session + padded counter.
        $this->school->fee_receipt_config = [
            'prefix'          => 'TST',
            'separator'       => '/',
            'include_session' => true,
            'session_format'  => 'short',
            'include_date'    => false,
            'padding'         => 4,
        ];
        $this->school->save();
    }

    protected function tearDown(): void
    {
        AcademicContext::reset();
        parent::tearDown();
    }

    private function shortLabel(AcademicSession $session): string
    {
        return $session->displayShortLabel();
    }

    public function test_receipt_series_ignores_the_pin_and_follows_the_payment_date(): void
    {
        // Accountant is pinned to the future session, but the money arrives today.
        AcademicContext::setSession($this->future->id);

        $receipt = app(ReceiptNumberService::class)->generate($this->school->fresh(), Carbon::today());

        $this->assertStringContainsString('/' . $this->shortLabel($this->current) . '/', $receipt,
            "Receipt must use today's covering session series, got: {$receipt}");
        $this->assertStringNotContainsString($this->shortLabel($this->future), $receipt,
            "The pinned session must not leak into the receipt series, got: {$receipt}");
    }

    public function test_future_dated_payment_uses_the_covering_sessions_series(): void
    {
        AcademicContext::reset(); // Live mode — the date alone decides.

        $receipt = app(ReceiptNumberService::class)->generate(
            $this->school->fresh(),
            Carbon::parse('2097-06-15')
        );

        $this->assertStringContainsString('/' . $this->shortLabel($this->future) . '/', $receipt,
            "A payment dated inside 2097-2098 must use that session's series, got: {$receipt}");
    }

    public function test_each_session_keeps_its_own_counter(): void
    {
        AcademicContext::reset();
        $service = app(ReceiptNumberService::class);

        $first  = $service->generate($this->school->fresh(), Carbon::today());
        $second = $service->generate($this->school->fresh(), Carbon::today());

        $firstNo  = (int) substr($first, -4);
        $secondNo = (int) substr($second, -4);
        $this->assertSame($firstNo + 1, $secondNo, "Same-session receipts must be sequential: {$first} → {$second}");

        // A future-session receipt starts its own book, leaving today's counter alone.
        $service->generate($this->school->fresh(), Carbon::parse('2097-06-15'));
        $third = $service->generate($this->school->fresh(), Carbon::today());
        $this->assertSame($secondNo + 1, (int) substr($third, -4),
            "The future session's book must not disturb the current one: {$third}");
    }
}
