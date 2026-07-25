<?php

namespace App\Services;

use App\Models\School;
use App\Services\FeeReceiptFallbackService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Generates unique, sequential, school-customizable receipt numbers.
 *
 * Uses an atomic row-level lock on the school record to prevent
 * duplicate numbers under concurrent payment operations.
 */
class ReceiptNumberService
{
    /**
     * Generate the next receipt number for the given school.
     *
     * If no custom config is set, falls back to the legacy format: RCPT-{UNIQID}.
     *
     * @param School $school  The school model (can be a fresh instance; we re-read with lock).
     * @param Carbon|null $paymentDate  Optional payment date for date-segment formatting.
     * @return string  The generated receipt number.
     */
    public function generate(School $school, ?Carbon $paymentDate = null): string
    {
        // If no custom config exists, auto-provision defaults instead of falling
        // back to the legacy RCPT-UNIQID format. This ensures clean sequential
        // receipt numbers for schools that haven't configured settings yet.
        if (empty($school->fee_receipt_config)) {
            app(FeeReceiptFallbackService::class)->ensureReceiptConfig($school);
            $school->refresh();
        }

        $paymentDate = $paymentDate ?? Carbon::now();

        return DB::transaction(function () use ($school, $paymentDate): string {
            // Acquire an exclusive row-level lock on this specific school row.
            // This serializes concurrent receipt generation for the same school.
            /** @var School $lockedSchool */
            $lockedSchool = School::withoutGlobalScopes()
                ->where('id', $school->id)
                ->lockForUpdate()
                ->firstOrFail();

            $config = $lockedSchool->fee_receipt_config;

            // Defensive: config should always exist at this point due to the
            // outer ensureReceiptConfig() call, but handle gracefully if not.
            if (empty($config)) {
                return 'RCPT-' . strtoupper(uniqid());
            }

            // ─── Sequence Generation ───
            // The receipt series follows the PAYMENT DATE's covering session,
            // never the viewing context — a pinned session must not change
            // financial numbering. Falls back to the is_current session when
            // no dated session covers the payment date (legacy undated
            // sessions, gaps between years).
            $currentSession = $this->sessionForDate($lockedSchool->id, $paymentDate);
            $currentSessionName = $currentSession ? $currentSession->name : null;
            // Stable per-session counter key, by id — immune to renames. Keying by
            // the mutable name caused counters to reset/collide on rename (L6).
            $sessionKey = $currentSession ? 'sid_' . $currentSession->id : null;

            $nextNumber = 1; // Default fallback

            // If the receipt includes the session, we must track counters per-session
            // to prevent duplicate collisions when a school toggles between active sessions.
            if (!empty($config['include_session']) && $sessionKey) {
                $sessionCounters = $config['session_counters'] ?? [];

                // First use of the id-keyed counter: carry continuity forward from a
                // legacy name-keyed counter (or the old global next_number) so existing
                // schools never restart their receipt numbering.
                if (!isset($sessionCounters[$sessionKey])) {
                    if (isset($sessionCounters[$currentSessionName])) {
                        $sessionCounters[$sessionKey] = (int)$sessionCounters[$currentSessionName];
                    } elseif (($config['last_session_name'] ?? null) === $currentSessionName && isset($config['next_number'])) {
                        $sessionCounters[$sessionKey] = (int)$config['next_number'];
                    } else {
                        $sessionCounters[$sessionKey] = 1;
                    }
                }

                $nextNumber = max(1, (int)$sessionCounters[$sessionKey]);

                // Increment and save back
                $sessionCounters[$sessionKey] = $nextNumber + 1;
                $config['session_counters'] = $sessionCounters;
                $config['last_session_name'] = $currentSessionName; // Track for legacy/info purposes

            } else {
                // Global counter for receipts that do not include the session in the number
                $nextNumber = max(1, (int)($config['next_number'] ?? 1));
                $config['next_number'] = $nextNumber + 1;
            }

            // ─── Assemble Receipt Number Segments ───
            $segments = [];
            $separator = $config['separator'] ?? '/';

            // 1. Prefix (e.g., "YIS/FEE")
            $prefix = trim($config['prefix'] ?? '');
            if ($prefix !== '') {
                // Remove trailing separator if user accidentally added one
                $segments[] = rtrim($prefix, $separator);
            }

            // 2. Academic Session (e.g., "26-27" or "2026-2027") — prefer stored labels.
            if (!empty($config['include_session']) && $currentSession) {
                $sessionSegment = $this->sessionSegment($currentSession, $config['session_format'] ?? 'short');
                if ($sessionSegment !== '') {
                    $segments[] = $sessionSegment;
                }
            }

            // 3. Date Segment (e.g., "APR26", "2026", "04-26")
            if (!empty($config['include_date'])) {
                $dateSegment = $this->formatDate($paymentDate, $config['date_format'] ?? 'MY');
                if ($dateSegment !== '') {
                    $segments[] = $dateSegment;
                }
            }

            // 4. Sequential Number with Padding
            $padding = max(1, (int)($config['padding'] ?? 4));
            $segments[] = str_pad((string)$nextNumber, $padding, '0', STR_PAD_LEFT);

            // ─── Build Final Receipt Number ───
            $receiptNo = implode($separator, $segments);

            // ─── BULLETPROOF UNIQUENESS CHECK ───
            // Guarantee 100% uniqueness by checking the database directly. 
            // If the number already exists (due to past bugs or manual DB edits), bump it until it's unique.
            while (\App\Models\FeeDeposit::withTrashed()->where('receipt_no', $receiptNo)->exists()) {
                $nextNumber++;
                $segments[count($segments) - 1] = str_pad((string)$nextNumber, $padding, '0', STR_PAD_LEFT);
                $receiptNo = implode($separator, $segments);
                
                // Keep the config updated with the safely bumped number
                if (!empty($config['include_session']) && $sessionKey) {
                    $sessionCounters[$sessionKey] = $nextNumber + 1;
                    $config['session_counters'] = $sessionCounters;
                } else {
                    $config['next_number'] = $nextNumber + 1;
                }
            }

            // ─── Persist ───
            $lockedSchool->fee_receipt_config = $config;
            $lockedSchool->saveQuietly(); // Avoid triggering observers for a counter bump

            return $receiptNo;
        });
    }

    /**
     * The school's academic session whose date range covers the given payment
     * date — the receipt-book year. Ignores any pinned viewing context and,
     * when several sessions overlap the date, prefers the is_current one.
     * Falls back to the is_current session for dates no dated session covers.
     */
    private function sessionForDate(int $schoolId, Carbon $date): ?\App\Models\AcademicSession
    {
        // Bypass only the school scope (webhook/gateway flows run without a
        // school context); soft-deleted sessions stay excluded.
        $base = \App\Models\AcademicSession::withoutGlobalScope(\App\Scopes\SchoolScope::class)
            ->where('school_id', $schoolId);

        return (clone $base)
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->orderByDesc('is_current')
            ->orderByDesc('start_date')
            ->first()
            ?? (clone $base)->where('is_current', true)->first();
    }

    /**
     * Build the session segment from a session model, preferring the stored
     * normalized labels (code / short_label) over re-parsing the mutable name.
     * Falls back to name parsing for legacy sessions without labels.
     */
    private function sessionSegment(\App\Models\AcademicSession $session, string $format): string
    {
        if ($format === 'full') {
            return $session->code ?: (string) $session->name;
        }

        if (! empty($session->short_label)) {
            return $session->short_label;
        }

        return $this->formatSession($session->code ?: (string) $session->name, $format);
    }

    /**
     * Format the academic session name into the desired display format.
     *
     * Input session names are expected as "2026-2027" or similar.
     * - "short" → "26-27"
     * - "full"  → "2026-2027"
     */
    private function formatSession(string $sessionName, string $format): string
    {
        if ($format === 'full') {
            return $sessionName;
        }

        // "short" format: Extract last 2 digits of each year part
        // Handle formats like "2026-2027", "2026-27", "2026/2027"
        $parts = preg_split('/[\-\/]/', $sessionName);
        if (count($parts) >= 2) {
            return substr(trim($parts[0]), -2) . '-' . substr(trim($parts[1]), -2);
        }

        // Single year session like "2026"
        return substr($sessionName, -2);
    }

    /**
     * Format the payment date into the desired segment.
     *
     * - "MY"  → "APR26"
     * - "Y"   → "2026"
     * - "mY"  → "04-26"
     */
    private function formatDate(Carbon $date, string $format): string
    {
        return match ($format) {
            'MY'  => strtoupper($date->format('M')) . $date->format('y'),
            'Y'   => $date->format('Y'),
            'mY'  => $date->format('m') . '-' . $date->format('y'),
            default => strtoupper($date->format('M')) . $date->format('y'),
        };
    }

    /**
     * Preview what the next receipt number would look like without consuming it.
     * Used by the settings UI live preview.
     *
     * @param array $config  The proposed configuration array.
     * @param string|null $sessionName  The current academic session name.
     * @return string  A sample receipt number.
     */
    public function preview(array $config, ?string $sessionName = null): string
    {
        $separator = $config['separator'] ?? '/';
        $segments = [];

        $prefix = trim($config['prefix'] ?? '');
        if ($prefix !== '') {
            $segments[] = rtrim($prefix, $separator);
        }

        if (!empty($config['include_session']) && $sessionName) {
            $sessionSegment = $this->formatSession($sessionName, $config['session_format'] ?? 'short');
            if ($sessionSegment !== '') {
                $segments[] = $sessionSegment;
            }
        }

        if (!empty($config['include_date'])) {
            $dateSegment = $this->formatDate(Carbon::now(), $config['date_format'] ?? 'MY');
            if ($dateSegment !== '') {
                $segments[] = $dateSegment;
            }
        }

        $padding = max(1, (int)($config['padding'] ?? 4));
        $nextNumber = max(1, (int)($config['next_number'] ?? 1));
        $segments[] = str_pad((string)$nextNumber, $padding, '0', STR_PAD_LEFT);

        return implode($separator, $segments);
    }
}
