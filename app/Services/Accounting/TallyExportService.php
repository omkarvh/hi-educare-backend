<?php

namespace App\Services\Accounting;

use App\Models\JournalEntry;
use App\Models\LedgerAccount;
use App\Scopes\SchoolScope;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Generates import-grade Tally XML (and a CSV fallback) straight from the
 * General Ledger. One exporter for the whole system — replaces the two
 * hand-rolled exports that previously lived in FAExportController and
 * FinanceReportController.
 *
 * Tally amount convention (matches Tally Prime import):
 *   debit  → ISDEEMEDPOSITIVE Yes, AMOUNT negative
 *   credit → ISDEEMEDPOSITIVE No,  AMOUNT positive
 */
class TallyExportService
{
    /** Our voucher_type → Tally voucher type name. */
    private const VCH_TYPE = [
        'receipt'  => 'Receipt',
        'payment'  => 'Payment',
        'journal'  => 'Journal',
        'contra'   => 'Contra',
        'sales'    => 'Sales',
        'purchase' => 'Purchase',
    ];

    public const DEFAULT_TYPES = ['receipt', 'payment', 'journal'];

    /**
     * Tally XML for all posted vouchers in the range.
     *
     * @param string[] $types subset of voucher types to include
     * @throws AccountingException if a voucher is unbalanced (should never happen)
     */
    public function vouchersXml(int $schoolId, string $from, string $to, array $types = self::DEFAULT_TYPES, string $company = 'School'): string
    {
        $entries = $this->entries($schoolId, $from, $to, $types);

        $body = '';
        foreach ($entries as $entry) {
            $body .= $this->voucherXml($entry);
        }

        return $this->envelope($company, $body);
    }

    /**
     * Tally XML for ledger masters, each parented to a Tally primary group so
     * vouchers (which reference ledgers by name) import cleanly.
     */
    public function mastersXml(int $schoolId, string $company = 'School'): string
    {
        $ledgers = LedgerAccount::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $schoolId)
            ->with('accountGroup')
            ->orderBy('name')
            ->get();

        $body = '';
        foreach ($ledgers as $ledger) {
            $name   = $this->esc($ledger->name);
            $parent = $this->esc($this->tallyParent($ledger));
            $isDebit = $ledger->isDebitNature();
            // Opening balance: positive = debit side in Tally.
            $opening = round((float) $ledger->opening_balance * ($isDebit ? 1 : -1), 2);

            $body .= '        <TALLYMESSAGE xmlns:UDF="TallyUDF">' . "\n";
            $body .= '          <LEDGER NAME="' . $name . '" ACTION="Create">' . "\n";
            $body .= '            <NAME>' . $name . '</NAME>' . "\n";
            $body .= '            <PARENT>' . $parent . '</PARENT>' . "\n";
            $body .= '            <ISDEEMEDPOSITIVE>' . ($isDebit ? 'Yes' : 'No') . '</ISDEEMEDPOSITIVE>' . "\n";
            $body .= '            <OPENINGBALANCE>' . number_format($opening, 2, '.', '') . '</OPENINGBALANCE>' . "\n";
            $body .= '          </LEDGER>' . "\n";
            $body .= '        </TALLYMESSAGE>' . "\n";
        }

        return $this->envelope($company, $body);
    }

    /**
     * CSV fallback (one row per ledger line) for accountants who prefer Excel.
     */
    public function vouchersCsv(int $schoolId, string $from, string $to, array $types = self::DEFAULT_TYPES): string
    {
        $entries = $this->entries($schoolId, $from, $to, $types);

        $rows = [];
        $rows[] = ['Date', 'Voucher Type', 'Voucher No', 'Ledger', 'Debit', 'Credit', 'Narration'];

        foreach ($entries as $entry) {
            foreach ($entry->lines as $line) {
                $rows[] = [
                    $entry->voucher_date->format('Y-m-d'),
                    self::VCH_TYPE[$entry->voucher_type] ?? ucfirst($entry->voucher_type),
                    $entry->voucher_number,
                    $line->ledgerAccount->name ?? '',
                    number_format((float) $line->debit_amount, 2, '.', ''),
                    number_format((float) $line->credit_amount, 2, '.', ''),
                    $line->narration ?: $entry->narration,
                ];
            }
        }

        $out = fopen('php://temp', 'r+');
        foreach ($rows as $row) {
            fputcsv($out, $row);
        }
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        return $csv;
    }

    /**
     * Pre-export summary: per-type voucher counts and the overall Dr/Cr totals,
     * so the UI can show the user what they're about to download.
     *
     * @return array{types: array<string, array{label:string,count:int,amount:float}>, total_debit: float, total_credit: float, voucher_count: int}
     */
    public function summary(int $schoolId, string $from, string $to, array $types = self::DEFAULT_TYPES): array
    {
        $entries = $this->entries($schoolId, $from, $to, $types);

        $byType = [];
        $totalDebit = 0.0;
        $totalCredit = 0.0;

        foreach ($entries as $entry) {
            $key = $entry->voucher_type;
            $byType[$key] ??= ['label' => self::VCH_TYPE[$key] ?? ucfirst($key), 'count' => 0, 'amount' => 0.0];
            $byType[$key]['count']++;
            $byType[$key]['amount'] = round($byType[$key]['amount'] + (float) $entry->total_amount, 2);

            $totalDebit  += (float) $entry->lines->sum('debit_amount');
            $totalCredit += (float) $entry->lines->sum('credit_amount');
        }

        return [
            'types'         => $byType,
            'total_debit'   => round($totalDebit, 2),
            'total_credit'  => round($totalCredit, 2),
            'voucher_count' => $entries->count(),
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────

    /** @return Collection<int, JournalEntry> */
    private function entries(int $schoolId, string $from, string $to, array $types): Collection
    {
        $types = array_values(array_intersect($types, array_keys(self::VCH_TYPE))) ?: self::DEFAULT_TYPES;

        return JournalEntry::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $schoolId)
            ->whereBetween('voucher_date', [$from, $to])
            ->whereIn('voucher_type', $types)
            ->where('is_posted', true)
            ->with(['lines.ledgerAccount'])
            ->orderBy('voucher_date')->orderBy('id')
            ->get();
    }

    private function voucherXml(JournalEntry $entry): string
    {
        $debit  = round((float) $entry->lines->sum('debit_amount'), 2);
        $credit = round((float) $entry->lines->sum('credit_amount'), 2);
        if (abs($debit - $credit) > 0.001) {
            throw new AccountingException("Refusing to export unbalanced voucher {$entry->voucher_number}.");
        }

        $type      = self::VCH_TYPE[$entry->voucher_type] ?? 'Journal';
        $date      = $entry->voucher_date->format('Ymd');
        $number    = $this->esc($entry->voucher_number);
        $narration = $this->esc((string) $entry->narration);

        $xml  = '        <TALLYMESSAGE xmlns:UDF="TallyUDF">' . "\n";
        $xml .= '          <VOUCHER VCHTYPE="' . $type . '" ACTION="Create" OBJVIEW="Accounting Voucher View">' . "\n";
        $xml .= '            <DATE>' . $date . '</DATE>' . "\n";
        $xml .= '            <VOUCHERTYPENAME>' . $type . '</VOUCHERTYPENAME>' . "\n";
        $xml .= '            <VOUCHERNUMBER>' . $number . '</VOUCHERNUMBER>' . "\n";
        $xml .= '            <NARRATION>' . $narration . '</NARRATION>' . "\n";

        foreach ($entry->lines as $line) {
            $ledgerName = $this->esc($line->ledgerAccount->name ?? 'Suspense');
            $isDebit = (float) $line->debit_amount > 0;
            $amount = $isDebit ? -1 * (float) $line->debit_amount : (float) $line->credit_amount;

            $xml .= '            <ALLLEDGERENTRIES.LIST>' . "\n";
            $xml .= '              <LEDGERNAME>' . $ledgerName . '</LEDGERNAME>' . "\n";
            $xml .= '              <ISDEEMEDPOSITIVE>' . ($isDebit ? 'Yes' : 'No') . '</ISDEEMEDPOSITIVE>' . "\n";
            $xml .= '              <AMOUNT>' . number_format($amount, 2, '.', '') . '</AMOUNT>' . "\n";
            $xml .= '            </ALLLEDGERENTRIES.LIST>' . "\n";
        }

        $xml .= '          </VOUCHER>' . "\n";
        $xml .= '        </TALLYMESSAGE>' . "\n";

        return $xml;
    }

    private function envelope(string $company, string $body): string
    {
        $company = $this->esc($company);

        $xml  = '<ENVELOPE>' . "\n";
        $xml .= '  <HEADER>' . "\n";
        $xml .= '    <TALLYREQUEST>Import Data</TALLYREQUEST>' . "\n";
        $xml .= '  </HEADER>' . "\n";
        $xml .= '  <BODY>' . "\n";
        $xml .= '    <IMPORTDATA>' . "\n";
        $xml .= '      <REQUESTDESC>' . "\n";
        $xml .= '        <REPORTNAME>Vouchers</REPORTNAME>' . "\n";
        $xml .= '        <STATICVARIABLES>' . "\n";
        $xml .= '          <SVCURRENTCOMPANY>' . $company . '</SVCURRENTCOMPANY>' . "\n";
        $xml .= '        </STATICVARIABLES>' . "\n";
        $xml .= '      </REQUESTDESC>' . "\n";
        $xml .= '      <REQUESTDATA>' . "\n";
        $xml .= $body;
        $xml .= '      </REQUESTDATA>' . "\n";
        $xml .= '    </IMPORTDATA>' . "\n";
        $xml .= '  </BODY>' . "\n";
        $xml .= '</ENVELOPE>';

        return $xml;
    }

    /** Map a ledger to the Tally primary group it should import under. */
    private function tallyParent(LedgerAccount $ledger): string
    {
        $group = $ledger->accountGroup->name ?? '';

        // Group names that are already Tally primaries pass straight through.
        $tallyPrimaries = [
            'Cash-in-Hand', 'Bank Accounts', 'Sundry Debtors', 'Sundry Creditors',
            'Duties & Taxes', 'Fixed Assets', 'Capital Account',
        ];
        if (in_array($group, $tallyPrimaries, true)) {
            return $group;
        }

        return match ($ledger->nature) {
            'asset'     => 'Current Assets',
            'liability' => 'Current Liabilities',
            'equity'    => 'Capital Account',
            'income'    => 'Indirect Incomes',
            'expense'   => 'Indirect Expenses',
            default     => 'Suspense A/c',
        };
    }

    private function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1, 'UTF-8');
    }
}
