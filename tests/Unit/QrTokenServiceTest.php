<?php

namespace Tests\Unit;

use App\Exceptions\QrResolveException;
use App\Services\Attendance\QrTokenService;
use Tests\TestCase;

/**
 * Strict, exhaustive coverage of the signed-token FORMAT and SIGNATURE rules.
 * Every case here short-circuits before any DB lookup, so no database is needed.
 * (DB-backed resolution — plain codes, collisions, inactive, tenancy — lives in
 *  tests/Feature/Attendance/QrTokenResolutionTest.php.)
 */
class QrTokenServiceTest extends TestCase
{
    private QrTokenService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->svc = new QrTokenService();
    }

    // ── make() ───────────────────────────────────────────────────────────────

    public function test_make_format_student_and_staff(): void
    {
        $this->assertMatchesRegularExpression('/^SSQR1:STU:5:42:[A-Za-z0-9_-]{16}$/', $this->svc->make('student', 5, 42));
        $this->assertMatchesRegularExpression('/^SSQR1:STF:5:7:[A-Za-z0-9_-]{16}$/', $this->svc->make('staff', 5, 7));
    }

    public function test_make_is_deterministic(): void
    {
        $this->assertSame($this->svc->make('student', 5, 42), $this->svc->make('student', 5, 42));
    }

    public function test_signature_varies_by_type_school_and_id(): void
    {
        $base = $this->svc->make('student', 5, 42);
        $this->assertNotSame($base, $this->svc->make('staff', 5, 42), 'type must change signature');
        $this->assertNotSame($base, $this->svc->make('student', 6, 42), 'school must change signature');
        $this->assertNotSame($base, $this->svc->make('student', 5, 43), 'id must change signature');
    }

    // ── tampering (all caught before DB) ─────────────────────────────────────

    public function test_tampered_signature_is_invalid(): void
    {
        $this->assertReason(QrResolveException::INVALID, $this->svc->make('student', 5, 42) . 'x', 5);
    }

    public function test_tampered_type_segment_is_invalid(): void
    {
        $token = $this->svc->make('student', 5, 42);
        $forged = str_replace(':STU:', ':STF:', $token); // keep old signature
        $this->assertReason(QrResolveException::INVALID, $forged, 5);
    }

    public function test_tampered_id_segment_is_invalid(): void
    {
        $token = $this->svc->make('student', 5, 42);
        $forged = preg_replace('/:42:/', ':43:', $token);
        $this->assertReason(QrResolveException::INVALID, $forged, 5);
    }

    public function test_tampered_school_segment_is_invalid(): void
    {
        // Rewriting the school breaks the signature → caught as INVALID (sig is checked first).
        $token = $this->svc->make('student', 5, 42);
        $forged = preg_replace('/^SSQR1:STU:5:/', 'SSQR1:STU:6:', $token);
        $this->assertReason(QrResolveException::INVALID, $forged, 6);
    }

    // ── malformed structure ──────────────────────────────────────────────────

    public function test_too_few_segments_is_invalid(): void
    {
        $this->assertReason(QrResolveException::INVALID, 'SSQR1:STU:5:42', 5);
    }

    public function test_too_many_segments_is_invalid(): void
    {
        $this->assertReason(QrResolveException::INVALID, $this->svc->make('student', 5, 42) . ':extra', 5);
    }

    public function test_non_numeric_school_is_invalid(): void
    {
        $this->assertReason(QrResolveException::INVALID, 'SSQR1:STU:abc:42:zzzzzzzzzzzzzzzz', 5);
    }

    public function test_non_numeric_id_is_invalid(): void
    {
        $this->assertReason(QrResolveException::INVALID, 'SSQR1:STU:5:abc:zzzzzzzzzzzzzzzz', 5);
    }

    public function test_unknown_type_segment_is_invalid(): void
    {
        $this->assertReason(QrResolveException::INVALID, 'SSQR1:XXX:5:42:zzzzzzzzzzzzzzzz', 5);
    }

    public function test_empty_and_whitespace_codes_are_invalid(): void
    {
        $this->assertReason(QrResolveException::INVALID, '', 5);
        $this->assertReason(QrResolveException::INVALID, '    ', 5);
    }

    // ── tenancy + strict mode (pre-DB) ───────────────────────────────────────

    public function test_valid_token_from_other_school_is_wrong_school(): void
    {
        $this->assertReason(QrResolveException::WRONG_SCHOOL, $this->svc->make('student', 5, 42), 9);
    }

    public function test_surrounding_whitespace_is_trimmed(): void
    {
        // Padding a valid (school-5) token still resolves far enough to hit the
        // tenant check when asked for school 9 — proving trim() ran.
        $padded = '   ' . $this->svc->make('student', 5, 42) . "  \n";
        $this->assertReason(QrResolveException::WRONG_SCHOOL, $padded, 9);
    }

    public function test_plain_code_rejected_in_strict_mode(): void
    {
        $this->assertReason(QrResolveException::SIGNED_REQUIRED, 'ADM-0042', 5, true);
    }

    // ── helper ───────────────────────────────────────────────────────────────

    private function assertReason(string $reason, string $code, int $schoolId, bool $requireSigned = false): void
    {
        try {
            $this->svc->resolve($schoolId, $code, $requireSigned);
            $this->fail("Expected QrResolveException ({$reason}) was not thrown for code: {$code}");
        } catch (QrResolveException $e) {
            $this->assertSame($reason, $e->reason, "Wrong reason for code: {$code}");
        }
    }
}
