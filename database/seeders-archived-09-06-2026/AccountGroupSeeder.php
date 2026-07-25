<?php

namespace Database\Seeders;

use App\Models\AccountGroup;
use App\Models\FinancialYear;
use App\Models\LedgerAccount;
use App\Models\School;
use App\Models\SchoolBankAccount;
use App\Scopes\SchoolScope;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds the Tally-compatible default Chart of Accounts for each school, plus a
 * current financial year and bank ledgers mapped to existing SchoolBankAccounts.
 *
 * Fully idempotent: safe to re-run. Group/ledger lookups are keyed on
 * (school_id, name) / (school_id, code), and global scopes are bypassed so it
 * works both in console seeding and during in-app school provisioning.
 */
class AccountGroupSeeder extends Seeder
{
    /**
     * Stable codes for the system ledgers that application code posts to.
     * Referenced by AccountingService::resolveLedgerFor() and the fee/income/
     * expense posting in Phase 2 — do not rename without a data migration.
     */
    public const LEDGER_CASH          = 'CASH';
    public const LEDGER_SUNDRY_DEBTORS = 'SUNDRY-DR';
    public const LEDGER_FEE_ADVANCE   = 'FEE-ADV';      // student wallet / overpayment (liability)
    public const LEDGER_FEE_INCOME    = 'FEE-INCOME';   // catch-all when a fee type has no own ledger
    public const LEDGER_LATE_FEE      = 'LATE-FEE';
    public const LEDGER_DISCOUNT      = 'DISC-ALLOWED'; // contra-revenue (debit nature)
    public const LEDGER_OTHER_INCOME  = 'GEN-INCOME';   // catch-all for income heads
    public const LEDGER_GENERAL_EXP   = 'GEN-EXP';      // catch-all for expense heads
    public const LEDGER_OPENING_EQUITY = 'OB-EQUITY';   // balancing plug for opening balances

    public function run(): void
    {
        School::query()->withoutGlobalScope(SchoolScope::class)->orderBy('id')
            ->each(fn (School $school) => self::seedForSchool($school->id));
    }

    /**
     * Provision (or repair) the chart of accounts for a single school.
     */
    public static function seedForSchool(int $schoolId): void
    {
        DB::transaction(function () use ($schoolId) {
            $groups = self::seedGroups($schoolId);
            self::seedSystemLedgers($schoolId, $groups);
            self::ensureCurrentFinancialYear($schoolId);
            self::mapBankAccounts($schoolId, $groups);
            self::balanceOpeningEquity($schoolId);
        });
    }

    /**
     * Create the group hierarchy. Returns a name => AccountGroup map.
     *
     * @return array<string, AccountGroup>
     */
    private static function seedGroups(int $schoolId): array
    {
        // [name, nature, parentName|null]
        $definitions = [
            ['Capital Account', 'equity', null],
            ['Reserves & Surplus', 'equity', 'Capital Account'],

            ['Current Assets', 'asset', null],
            ['Cash-in-Hand', 'asset', 'Current Assets'],
            ['Bank Accounts', 'asset', 'Current Assets'],
            ['Sundry Debtors', 'asset', 'Current Assets'],
            ['Loans & Advances (Asset)', 'asset', 'Current Assets'],

            ['Fixed Assets', 'asset', null],

            ['Current Liabilities', 'liability', null],
            ['Sundry Creditors', 'liability', 'Current Liabilities'],
            ['Duties & Taxes', 'liability', 'Current Liabilities'],
            ['Salary Payable', 'liability', 'Current Liabilities'],
            ['Fee Received in Advance', 'liability', 'Current Liabilities'],

            ['Income', 'income', null],
            ['Fee Income', 'income', 'Income'],
            ['Other Income', 'income', 'Income'],

            ['Indirect Expenses', 'expense', null],
            ['Salary & Wages', 'expense', 'Indirect Expenses'],
            ['Administrative Expenses', 'expense', 'Indirect Expenses'],
        ];

        $groups = [];
        $order = 0;

        foreach ($definitions as [$name, $nature, $parentName]) {
            $parentId = $parentName ? ($groups[$parentName]->id ?? null) : null;

            $group = AccountGroup::withoutGlobalScope(SchoolScope::class)
                ->where('school_id', $schoolId)
                ->where('name', $name)
                ->first();

            if (!$group) {
                $group = AccountGroup::withoutGlobalScope(SchoolScope::class)->create([
                    'school_id'  => $schoolId,
                    'parent_id'  => $parentId,
                    'name'       => $name,
                    'nature'     => $nature,
                    'is_system'  => true,
                    'sort_order' => $order,
                ]);
            }

            $groups[$name] = $group;
            $order++;
        }

        return $groups;
    }

    /**
     * Create the well-known system ledgers used by application posting code.
     *
     * @param array<string, AccountGroup> $groups
     */
    private static function seedSystemLedgers(int $schoolId, array $groups): void
    {
        // [code, name, nature, groupName]
        $ledgers = [
            [self::LEDGER_CASH,           'Cash',                    'asset',     'Cash-in-Hand'],
            [self::LEDGER_SUNDRY_DEBTORS, 'Sundry Debtors (Students)', 'asset',   'Sundry Debtors'],
            [self::LEDGER_FEE_ADVANCE,    'Fee Received in Advance', 'liability', 'Fee Received in Advance'],
            [self::LEDGER_FEE_INCOME,     'Fee Income',              'income',    'Fee Income'],
            [self::LEDGER_LATE_FEE,       'Late Fee / Fine Income',  'income',    'Fee Income'],
            [self::LEDGER_DISCOUNT,       'Discount Allowed',        'income',    'Fee Income'], // contra-revenue
            [self::LEDGER_OTHER_INCOME,   'Other Income',            'income',    'Other Income'],
            [self::LEDGER_GENERAL_EXP,    'General Expenses',        'expense',   'Administrative Expenses'],
            [self::LEDGER_OPENING_EQUITY, 'Opening Balance Equity',  'equity',    'Reserves & Surplus'],
        ];

        foreach ($ledgers as [$code, $name, $nature, $groupName]) {
            $group = $groups[$groupName] ?? null;
            if (!$group) {
                continue;
            }

            $exists = LedgerAccount::withoutGlobalScope(SchoolScope::class)
                ->where('school_id', $schoolId)
                ->where('code', $code)
                ->exists();

            if (!$exists) {
                LedgerAccount::withoutGlobalScope(SchoolScope::class)->create([
                    'school_id'        => $schoolId,
                    'account_group_id' => $group->id,
                    'name'             => $name,
                    'code'             => $code,
                    'nature'           => $nature,
                    'is_system'        => true,
                ]);
            }
        }
    }

    /**
     * Ensure the school has a current financial year. Defaults to the Indian
     * fiscal year (Apr 1 – Mar 31) containing today's date.
     */
    private static function ensureCurrentFinancialYear(int $schoolId): void
    {
        $exists = FinancialYear::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $schoolId)
            ->exists();

        if ($exists) {
            return;
        }

        $today = Carbon::today();
        // FY starts in April; before April it belongs to the previous year's FY.
        $startYear = $today->month >= 4 ? $today->year : $today->year - 1;
        $start = Carbon::create($startYear, 4, 1)->startOfDay();
        $end   = Carbon::create($startYear + 1, 3, 31)->endOfDay();

        FinancialYear::withoutGlobalScope(SchoolScope::class)->create([
            'school_id'  => $schoolId,
            'name'       => 'FY ' . $startYear . '-' . substr((string) ($startYear + 1), -2),
            'start_date' => $start->toDateString(),
            'end_date'   => $end->toDateString(),
            'is_current' => true,
            'is_locked'  => false,
        ]);
    }

    /**
     * Create a bank ledger for each SchoolBankAccount, carrying its current
     * balance forward as the ledger opening balance (D5 cut-over).
     *
     * @param array<string, AccountGroup> $groups
     */
    private static function mapBankAccounts(int $schoolId, array $groups): void
    {
        $cashGroup = $groups['Cash-in-Hand'] ?? null;
        $bankGroup = $groups['Bank Accounts'] ?? null;

        $accounts = SchoolBankAccount::where('school_id', $schoolId)->get();

        foreach ($accounts as $account) {
            $alreadyMapped = LedgerAccount::withoutGlobalScope(SchoolScope::class)
                ->where('school_id', $schoolId)
                ->where('school_bank_account_id', $account->id)
                ->exists();

            if ($alreadyMapped) {
                continue;
            }

            $isCash = $account->account_type === 'cash';
            $group = $isCash ? $cashGroup : $bankGroup;
            if (!$group) {
                continue;
            }

            $opening = (float) ($account->current_balance ?? $account->opening_balance ?? 0);

            LedgerAccount::withoutGlobalScope(SchoolScope::class)->create([
                'school_id'              => $schoolId,
                'account_group_id'       => $group->id,
                'name'                   => $account->display_name,
                'nature'                 => 'asset',
                'is_system'              => true,
                'is_bank_account'        => true,
                'school_bank_account_id' => $account->id,
                'opening_balance'        => $opening,
                'current_balance'        => $opening,
            ]);
        }
    }

    /**
     * Keep the books in balance at cut-over: the "Opening Balance Equity" ledger
     * absorbs the net of every other ledger's opening balance, so the trial
     * balance starts perfectly balanced (Tally's "Difference in Opening Balances"
     * equivalent). Recomputed deterministically on every run.
     */
    private static function balanceOpeningEquity(int $schoolId): void
    {
        $plug = LedgerAccount::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $schoolId)
            ->where('code', self::LEDGER_OPENING_EQUITY)
            ->first();

        if (!$plug) {
            return;
        }

        $others = LedgerAccount::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $schoolId)
            ->where('id', '!=', $plug->id)
            ->get();

        // Net debit-side opening across all real ledgers; the equity plug carries
        // the opposite so total opening debits == total opening credits.
        $netDebitSide = 0.0;
        foreach ($others as $ledger) {
            $opening = (float) $ledger->opening_balance;
            $netDebitSide += in_array($ledger->nature, AccountGroup::DEBIT_NATURES, true)
                ? $opening
                : -$opening;
        }

        $plug->opening_balance = round($netDebitSide, 2);
        $plug->current_balance = round($netDebitSide, 2);
        $plug->save();
    }
}
