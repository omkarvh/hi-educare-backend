<?php

namespace App\Services\Accounting;

use App\Models\AccountGroup;
use App\Models\FinancialYear;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\LedgerAccount;
use App\Scopes\SchoolScope;
use Carbon\Carbon;
use Database\Seeders\AccountGroupSeeder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * The double-entry engine. Every financial event in the system funnels through
 * createJournalEntry(), which guarantees balanced, audit-safe postings.
 *
 * Design guarantees:
 *  - Balanced-or-throw: sum(debits) must equal sum(credits) (2-dp tolerance).
 *  - Idempotent: a source record is posted at most once (retries are no-ops).
 *  - Locked-FY guard: nothing posts into a closed financial year.
 *  - Reversal, never delete: corrections create a mirror entry for the audit trail.
 *  - Self-healing: if a school's chart is missing, it is provisioned on demand.
 *
 * All reads bypass the global SchoolScope and filter school_id explicitly, so
 * the service behaves identically in web, console, and queued contexts.
 */
class AccountingService
{
    private const VOUCHER_PREFIX = [
        'receipt'  => 'RCT',
        'payment'  => 'PMT',
        'journal'  => 'JV',
        'contra'   => 'CNT',
        'sales'    => 'SAL',
        'purchase' => 'PUR',
    ];

    private const EPSILON = 0.001;

    /**
     * Create a balanced journal entry and update ledger balances.
     *
     * @param array<int, array{ledger_account_id:int, debit?:float, credit?:float, narration?:string, cost_center?:string}> $lines
     *
     * @throws AccountingException
     */
    public function createJournalEntry(
        int $schoolId,
        string $voucherType,
        $date,
        array $lines,
        string $narration = '',
        ?Model $source = null
    ): JournalEntry {
        if (!isset(self::VOUCHER_PREFIX[$voucherType])) {
            throw new AccountingException("Unknown voucher type [{$voucherType}].");
        }

        // Idempotency: a source posted once is never posted twice.
        if ($source && ($existing = $this->existingFor($source))) {
            return $existing;
        }

        $normalized = $this->normalizeLines($lines);
        if (count($normalized) < 2) {
            throw new AccountingException('A journal entry needs at least two lines.');
        }

        $totalDebit  = round(array_sum(array_column($normalized, 'debit_amount')), 2);
        $totalCredit = round(array_sum(array_column($normalized, 'credit_amount')), 2);

        if (abs($totalDebit - $totalCredit) > self::EPSILON) {
            throw new AccountingException(
                "Unbalanced journal: debit {$totalDebit} ≠ credit {$totalCredit}."
            );
        }

        if ($totalDebit <= 0) {
            throw new AccountingException('A journal entry must move a non-zero amount.');
        }

        $voucherDate = Carbon::parse($date)->toDateString();

        return DB::transaction(function () use (
            $schoolId, $voucherType, $voucherDate, $normalized, $narration, $source, $totalDebit
        ) {
            $fy = $this->resolveFinancialYear($schoolId, $voucherDate);

            $entry = JournalEntry::create([
                'school_id'         => $schoolId,
                'financial_year_id' => $fy->id,
                'voucher_type'      => $voucherType,
                'voucher_number'    => $this->nextVoucherNumber($schoolId, $fy, $voucherType),
                'voucher_date'      => $voucherDate,
                'narration'         => $narration,
                'source_type'       => $source ? $source->getMorphClass() : null,
                'source_id'         => $source?->getKey(),
                'total_amount'      => $totalDebit,
                'is_posted'         => true,
                'is_reversed'       => false,
                'created_by'        => Auth::id(),
            ]);

            $this->writeLines($entry, $normalized);

            return $entry->load('lines');
        });
    }

    /**
     * Reverse a posted entry by creating a mirror entry with debits/credits
     * flipped. The original is marked reversed and linked to the reversal.
     *
     * @throws AccountingException
     */
    public function reverseJournalEntry(JournalEntry $entry): JournalEntry
    {
        if ($entry->is_reversed) {
            // Already reversed — return the existing reversal to stay idempotent.
            if ($entry->reversed_by && ($existing = JournalEntry::withoutGlobalScope(SchoolScope::class)->find($entry->reversed_by))) {
                return $existing;
            }
            throw new AccountingException("Entry {$entry->voucher_number} is already reversed.");
        }

        return DB::transaction(function () use ($entry) {
            $fy = $this->resolveFinancialYear($entry->school_id, $entry->voucher_date->toDateString());

            $reversal = JournalEntry::create([
                'school_id'         => $entry->school_id,
                'financial_year_id' => $fy->id,
                'voucher_type'      => $entry->voucher_type,
                'voucher_number'    => $this->nextVoucherNumber($entry->school_id, $fy, $entry->voucher_type),
                'voucher_date'      => $entry->voucher_date->toDateString(),
                'narration'         => 'Reversal of ' . $entry->voucher_number
                    . ($entry->narration ? ' — ' . $entry->narration : ''),
                // Reversals carry no source link, so source idempotency stays clean.
                'source_type'       => null,
                'source_id'         => null,
                'total_amount'      => $entry->total_amount,
                'is_posted'         => true,
                'is_reversed'       => false,
                'created_by'        => Auth::id(),
            ]);

            $flipped = $entry->lines->map(fn (JournalEntryLine $line) => [
                'ledger_account_id' => $line->ledger_account_id,
                'debit_amount'      => (float) $line->credit_amount,
                'credit_amount'     => (float) $line->debit_amount,
                'narration'         => $line->narration,
                'cost_center'       => $line->cost_center,
            ])->all();

            $this->writeLines($reversal, $flipped);

            $entry->update(['is_reversed' => true, 'reversed_by' => $reversal->id]);

            return $reversal->load('lines');
        });
    }

    /**
     * Resolve a ledger account for a posting "kind". Self-heals by provisioning
     * the chart if a system ledger is unexpectedly missing.
     *
     * Supported kinds: cash, bank (refId = school_bank_account_id), fee_advance,
     * fee_income, late_fee, discount, other_income, general_expense, code.
     */
    public function resolveLedgerFor(int $schoolId, string $kind, ?int $refId = null): LedgerAccount
    {
        if ($kind === 'bank') {
            if ($refId) {
                $bankLedger = LedgerAccount::withoutGlobalScope(SchoolScope::class)
                    ->where('school_id', $schoolId)
                    ->where('school_bank_account_id', $refId)
                    ->first();
                if ($bankLedger) {
                    return $bankLedger;
                }
            }
            // No specific bank ledger — fall back to Cash.
            return $this->ledgerByCode($schoolId, AccountGroupSeeder::LEDGER_CASH);
        }

        $codeMap = [
            'cash'            => AccountGroupSeeder::LEDGER_CASH,
            'fee_advance'     => AccountGroupSeeder::LEDGER_FEE_ADVANCE,
            'fee_income'      => AccountGroupSeeder::LEDGER_FEE_INCOME,
            'late_fee'        => AccountGroupSeeder::LEDGER_LATE_FEE,
            'discount'        => AccountGroupSeeder::LEDGER_DISCOUNT,
            'other_income'    => AccountGroupSeeder::LEDGER_OTHER_INCOME,
            'general_expense' => AccountGroupSeeder::LEDGER_GENERAL_EXP,
        ];

        if ($kind === 'code') {
            if (!$refId) {
                throw new AccountingException('resolveLedgerFor(code) requires a ledger id.');
            }
            $ledger = LedgerAccount::withoutGlobalScope(SchoolScope::class)
                ->where('school_id', $schoolId)->whereKey($refId)->first();
            if (!$ledger) {
                throw new AccountingException("Ledger #{$refId} not found for school {$schoolId}.");
            }
            return $ledger;
        }

        if (!isset($codeMap[$kind])) {
            throw new AccountingException("Unknown ledger kind [{$kind}].");
        }

        return $this->ledgerByCode($schoolId, $codeMap[$kind]);
    }

    /**
     * Resolve (and lazily create) the ledger that a mapped master record posts
     * to — e.g. a FeeType → its own income ledger, an ExpenseHead → its expense
     * ledger. The mapping is cached on the owner's ledger_account_id column.
     *
     * @param Model $owner A model with a `name`, `school_id` and nullable
     *                     `ledger_account_id` column.
     */
    public function resolveLedgerForModel(
        int $schoolId,
        Model $owner,
        string $groupName,
        string $nature
    ): LedgerAccount {
        $mappedId = $owner->getAttribute('ledger_account_id');
        if ($mappedId) {
            $ledger = LedgerAccount::withoutGlobalScope(SchoolScope::class)
                ->where('school_id', $schoolId)->whereKey($mappedId)->first();
            if ($ledger) {
                return $ledger;
            }
        }

        $group = $this->groupByName($schoolId, $groupName, $nature);

        $ledger = LedgerAccount::withoutGlobalScope(SchoolScope::class)->create([
            'school_id'        => $schoolId,
            'account_group_id' => $group->id,
            'name'             => (string) ($owner->getAttribute('name') ?: 'Account #' . $owner->getKey()),
            'nature'           => $nature,
            'is_system'        => false,
        ]);

        // Persist the mapping without firing the owner's own model events.
        $owner->setAttribute('ledger_account_id', $ledger->id);
        $owner->saveQuietly();

        return $ledger;
    }

    /**
     * Trial balance: per-ledger closing balance (opening ± movements) placed on
     * its natural side. Total Debit equals Total Credit whenever opening
     * balances net to zero (i.e. opening balances were posted via a balanced
     * opening journal). Movements alone always balance.
     *
     * @return \Illuminate\Support\Collection<int, array{ledger_account_id:int, name:string, nature:string, debit:float, credit:float}>
     */
    public function getTrialBalance(int $schoolId, ?int $financialYearId = null, ?string $asOf = null)
    {
        $ledgers = LedgerAccount::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $schoolId)
            ->orderBy('account_group_id')
            ->get();

        return $ledgers->map(function (LedgerAccount $ledger) use ($financialYearId, $asOf) {
            $closing = $this->closingBalance($ledger, $financialYearId, $asOf);
            $onDebitSide = $ledger->isDebitNature();

            // A positive natural balance sits on its own side; a negative one flips.
            $debit  = 0.0;
            $credit = 0.0;
            if ($onDebitSide) {
                $closing >= 0 ? $debit = $closing : $credit = -$closing;
            } else {
                $closing >= 0 ? $credit = $closing : $debit = -$closing;
            }

            return [
                'ledger_account_id' => $ledger->id,
                'name'              => $ledger->name,
                'nature'            => $ledger->nature,
                'debit'             => round($debit, 2),
                'credit'            => round($credit, 2),
            ];
        })->filter(fn ($row) => $row['debit'] > 0 || $row['credit'] > 0)->values();
    }

    /**
     * Closing balance of a ledger on its natural side: opening + net movements,
     * optionally bounded by financial year and an as-of date.
     */
    public function getAccountBalance(int $ledgerId, ?string $from = null, ?string $to = null): float
    {
        $ledger = LedgerAccount::withoutGlobalScope(SchoolScope::class)->findOrFail($ledgerId);

        $query = $this->movementQuery($ledger->id)
            ->when($from, fn ($q) => $q->where('journal_entries.voucher_date', '>=', $from))
            ->when($to, fn ($q) => $q->where('journal_entries.voucher_date', '<=', $to));

        [$debit, $credit] = $this->sumMovements($query);

        return round((float) $ledger->opening_balance + $ledger->balanceDelta($debit, $credit), 2);
    }

    /**
     * The live (non-reversed) journal entry posted for a source record, if any.
     */
    public function existingFor(Model $source): ?JournalEntry
    {
        return JournalEntry::withoutGlobalScope(SchoolScope::class)
            ->where('source_type', $source->getMorphClass())
            ->where('source_id', $source->getKey())
            ->where('is_reversed', false)
            ->latest('id')
            ->first();
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Internals
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Persist lines and apply their signed effect to each ledger's denormalized
     * current_balance. Ledgers are row-locked to keep concurrent posts correct.
     *
     * @param array<int, array<string, mixed>> $lines
     */
    private function writeLines(JournalEntry $entry, array $lines): void
    {
        // Aggregate per ledger so each balance is touched once under one lock.
        $byLedger = [];
        foreach ($lines as $line) {
            $entry->lines()->create([
                'ledger_account_id' => $line['ledger_account_id'],
                'debit_amount'      => $line['debit_amount'],
                'credit_amount'     => $line['credit_amount'],
                'narration'         => $line['narration'] ?? null,
                'cost_center'       => $line['cost_center'] ?? null,
            ]);

            $id = $line['ledger_account_id'];
            $byLedger[$id] ??= ['debit' => 0.0, 'credit' => 0.0];
            $byLedger[$id]['debit']  += $line['debit_amount'];
            $byLedger[$id]['credit'] += $line['credit_amount'];
        }

        foreach ($byLedger as $ledgerId => $sums) {
            $ledger = LedgerAccount::withoutGlobalScope(SchoolScope::class)
                ->whereKey($ledgerId)->lockForUpdate()->first();
            if (!$ledger) {
                throw new AccountingException("Ledger #{$ledgerId} not found while posting.");
            }
            $ledger->current_balance = round(
                (float) $ledger->current_balance + $ledger->balanceDelta($sums['debit'], $sums['credit']),
                2
            );
            $ledger->save();
        }
    }

    /**
     * @param array<int, array<string, mixed>> $lines
     * @return array<int, array{ledger_account_id:int, debit_amount:float, credit_amount:float, narration:?string, cost_center:?string}>
     */
    private function normalizeLines(array $lines): array
    {
        $out = [];
        foreach ($lines as $i => $line) {
            $ledgerId = $line['ledger_account_id']
                ?? (isset($line['ledger']) && $line['ledger'] instanceof LedgerAccount ? $line['ledger']->id : null);

            if (!$ledgerId) {
                throw new AccountingException("Line {$i} is missing a ledger_account_id.");
            }

            $debit  = round((float) ($line['debit'] ?? $line['debit_amount'] ?? 0), 2);
            $credit = round((float) ($line['credit'] ?? $line['credit_amount'] ?? 0), 2);

            if ($debit < 0 || $credit < 0) {
                throw new AccountingException("Line {$i} has a negative amount.");
            }
            if ($debit > 0 && $credit > 0) {
                throw new AccountingException("Line {$i} cannot be both debit and credit.");
            }
            if ($debit === 0.0 && $credit === 0.0) {
                continue; // silently drop zero lines
            }

            $out[] = [
                'ledger_account_id' => (int) $ledgerId,
                'debit_amount'      => $debit,
                'credit_amount'     => $credit,
                'narration'         => $line['narration'] ?? null,
                'cost_center'       => $line['cost_center'] ?? null,
            ];
        }

        return $out;
    }

    /**
     * Find the financial year covering $date for the school, falling back to the
     * current FY. Provisions a chart (incl. a default FY) if none exists.
     *
     * @throws AccountingException
     */
    private function resolveFinancialYear(int $schoolId, string $date): FinancialYear
    {
        $find = fn () => FinancialYear::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $schoolId)
            ->where(function ($q) use ($date) {
                $q->where(function ($q2) use ($date) {
                    $q2->where('start_date', '<=', $date)->where('end_date', '>=', $date);
                })->orWhere('is_current', true);
            })
            ->orderByRaw('(start_date <= ? AND end_date >= ?) DESC', [$date, $date])
            ->orderByDesc('is_current')
            ->first();

        $fy = $find();

        if (!$fy) {
            // School predates accounting — provision its chart, then retry once.
            AccountGroupSeeder::seedForSchool($schoolId);
            $fy = $find();
        }

        if (!$fy) {
            throw new AccountingException("No financial year found for school {$schoolId} on {$date}.");
        }

        if ($fy->is_locked) {
            throw new AccountingException("Financial year {$fy->name} is locked; posting on {$date} is not allowed.");
        }

        return $fy;
    }

    /**
     * Gap-tolerant per-(school, FY, type) voucher number, e.g. RCT/26-27/0001.
     *
     * Uses MAX of existing sequence suffixes (not COUNT) to avoid collisions
     * caused by reversals, soft-deletes, or manual edits. A uniqueness-check
     * retry loop acts as a final safety net.
     */
    private function nextVoucherNumber(int $schoolId, FinancialYear $fy, string $voucherType): string
    {
        $prefix = self::VOUCHER_PREFIX[$voucherType];
        $fyLabel = $fy->start_date->format('y') . '-' . $fy->end_date->format('y');
        $voucherPrefix = $prefix . '/' . $fyLabel . '/';

        // Lock all rows of this type so concurrent transactions serialize.
        // Extract the max trailing sequence number from existing voucher numbers
        // that match the expected pattern (e.g. "RCT/26-27/0042" → 42).
        $maxSeq = (int) JournalEntry::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $schoolId)
            ->where('financial_year_id', $fy->id)
            ->where('voucher_type', $voucherType)
            ->where('voucher_number', 'LIKE', $voucherPrefix . '%')
            ->lockForUpdate()
            ->selectRaw(
                'MAX(CAST(SUBSTRING(voucher_number, ?) AS UNSIGNED)) as max_seq',
                [mb_strlen($voucherPrefix) + 1]
            )
            ->value('max_seq');

        $seq = $maxSeq + 1;
        $voucherNumber = sprintf('%s/%s/%04d', $prefix, $fyLabel, $seq);

        // Safety net: if the number already exists (e.g. due to past bugs,
        // manual DB edits, or voucher_number patterns that don't match the
        // LIKE filter above), bump until unique within this school.
        while (
            JournalEntry::withoutGlobalScope(SchoolScope::class)
                ->where('school_id', $schoolId)
                ->where('voucher_number', $voucherNumber)
                ->exists()
        ) {
            $seq++;
            $voucherNumber = sprintf('%s/%s/%04d', $prefix, $fyLabel, $seq);
        }

        return $voucherNumber;
    }

    private function ledgerByCode(int $schoolId, string $code): LedgerAccount
    {
        $find = fn () => LedgerAccount::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $schoolId)->where('code', $code)->first();

        $ledger = $find();
        if (!$ledger) {
            AccountGroupSeeder::seedForSchool($schoolId);
            $ledger = $find();
        }

        if (!$ledger) {
            throw new AccountingException("System ledger [{$code}] missing for school {$schoolId}.");
        }

        return $ledger;
    }

    private function groupByName(int $schoolId, string $name, string $nature): AccountGroup
    {
        $find = fn () => AccountGroup::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $schoolId)->where('name', $name)->first();

        $group = $find();
        if (!$group) {
            AccountGroupSeeder::seedForSchool($schoolId);
            $group = $find();
        }

        // Last resort: create the group so posting never hard-fails.
        return $group ?? AccountGroup::withoutGlobalScope(SchoolScope::class)->create([
            'school_id'  => $schoolId,
            'name'       => $name,
            'nature'     => $nature,
            'is_system'  => false,
            'sort_order' => 99,
        ]);
    }

    private function closingBalance(LedgerAccount $ledger, ?int $financialYearId, ?string $asOf): float
    {
        $query = $this->movementQuery($ledger->id)
            ->when($financialYearId, fn ($q) => $q->where('journal_entries.financial_year_id', $financialYearId))
            ->when($asOf, fn ($q) => $q->where('journal_entries.voucher_date', '<=', $asOf));

        [$debit, $credit] = $this->sumMovements($query);

        return round((float) $ledger->opening_balance + $ledger->balanceDelta($debit, $credit), 2);
    }

    /** Base query: posted, non-reversed line movements for a ledger. */
    private function movementQuery(int $ledgerId)
    {
        return JournalEntryLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')
            ->where('journal_entry_lines.ledger_account_id', $ledgerId)
            ->where('journal_entries.is_posted', true);
    }

    /** @return array{0: float, 1: float} [debit, credit] */
    private function sumMovements($query): array
    {
        $row = $query->selectRaw('COALESCE(SUM(journal_entry_lines.debit_amount),0) as d, COALESCE(SUM(journal_entry_lines.credit_amount),0) as c')
            ->first();

        return [(float) ($row->d ?? 0), (float) ($row->c ?? 0)];
    }
}
