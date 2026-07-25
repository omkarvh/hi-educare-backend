<?php

namespace App\Http\Controllers\School\Fees;

use App\Http\Controllers\Controller;
use App\Models\FeeDeposit;
use App\Models\JournalEntry;
use App\Scopes\SchoolScope;
use App\Services\Accounting\AccountingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Fee Data Integrity Audit — a non-technical screen for the cascade-delete
 * incident (see FEE_RECEIPT_DATA_LOSS_REPORT.md).
 *
 * Shows, per school:
 *  1. Whether the database FK protection (ON DELETE RESTRICT) is active.
 *  2. Receipts that were created but no longer exist ("lost receipts"),
 *     reconstructed from the audit trail, with the best-known student name
 *     and a re-entry status (matched via school_receipt_no).
 *  3. Orphaned live journal vouchers, with a one-click "reverse" action
 *     (same logic as `php artisan fees:reverse-orphan-journals`).
 */
class FeeIntegrityAuditController extends Controller
{
    public function index()
    {
        $schoolId = auth()->user()->school_id;

        $fkProtected = $this->fkProtectionStatus();
        $lostReceipts = $this->lostReceipts($schoolId);
        $orphanJournals = $this->orphanJournals($schoolId);

        $summary = [
            'lost_count'     => $lostReceipts->count(),
            'lost_total'     => $lostReceipts->sum(fn($r) => (float) $r->amount),
            'pending_count'  => $lostReceipts->where('reentered', false)->count(),
            'pending_total'  => $lostReceipts->where('reentered', false)->sum(fn($r) => (float) $r->amount),
            'orphan_count'   => $orphanJournals->count(),
            'orphan_total'   => $orphanJournals->sum(fn($j) => (float) $j->total_amount),
        ];

        return view('school.fees.audit.index', compact('fkProtected', 'lostReceipts', 'orphanJournals', 'summary'));
    }

    /**
     * Post reversal vouchers for this school's orphaned journal entries.
     * Idempotent: reversed entries never reappear in the orphan scan.
     */
    public function reverseJournals(AccountingService $accounting)
    {
        if (!auth()->user()->hasRole('school_admin')) {
            abort(403, 'Only the school administrator can reverse journal vouchers.');
        }

        $orphans = $this->orphanJournals(auth()->user()->school_id);

        if ($orphans->isEmpty()) {
            return redirect()->back()->with('success', 'No orphaned journal vouchers found. Nothing to reverse.');
        }

        $reversed = 0;
        foreach ($orphans as $entry) {
            DB::transaction(function () use ($accounting, $entry, &$reversed) {
                $accounting->reverseJournalEntry($entry);
                $reversed++;
            });
        }

        return redirect()->back()->with(
            'success',
            "{$reversed} orphaned journal voucher(s) reversed. Ledger balances corrected — it is now safe to re-enter the lost receipts."
        );
    }

    /**
     * Download the lost receipts worksheet as CSV.
     */
    public function export()
    {
        $lostReceipts = $this->lostReceipts(auth()->user()->school_id);

        $fileName = 'lost_receipts_audit_' . date('Y-m-d_H-i') . '.csv';
        $headers = [
            'Content-type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=$fileName",
        ];

        $callback = function () use ($lostReceipts) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Receipt No', 'Payment Date', 'Amount', 'Mode', 'Bank Account', 'Collected By', 'Student', 'Identified Via', 'Status']);
            foreach ($lostReceipts as $r) {
                fputcsv($file, [
                    $r->receipt_no,
                    $r->payment_date,
                    $r->amount,
                    $r->mode,
                    $r->bank_account,
                    $r->collected_by,
                    $r->student_name,
                    $r->identified_via,
                    $r->reentered ? 'Re-entered' : 'Pending re-entry',
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    // ─────────────────────────────────────────────────────────────────────────

    /**
     * True when the fee_deposits FK no longer cascades (RESTRICT/NO ACTION).
     */
    private function fkProtectionStatus(): bool
    {
        $rule = DB::table('information_schema.referential_constraints')
            ->where('constraint_schema', DB::getDatabaseName())
            ->where('constraint_name', 'fee_deposits_student_fee_id_foreign')
            ->value('delete_rule');

        return $rule !== null && strtoupper($rule) !== 'CASCADE';
    }

    /**
     * Receipts recorded in the audit trail whose fee_deposits row is physically
     * gone. Reconstructed with best-known student identification and a
     * "re-entered" flag (a live deposit carrying the old number in
     * school_receipt_no counts as re-entered).
     */
    private function lostReceipts(int $schoolId)
    {
        if (!Schema::hasTable('audits')) {
            return collect();
        }

        // Older deployments have no accounting module. Their narrations can't help
        // identify students, and joining the table would fatal — so drop the join
        // and let the audit trail alone do the identifying.
        $hasJournals = Schema::hasTable('journal_entries');

        $journalSelect = $hasJournals ? 'je.narration' : 'NULL';
        $journalJoin = $hasJournals
            ? "LEFT JOIN journal_entries je
                      ON je.source_type LIKE '%FeeDeposit%' AND je.source_id = t.deposit_id"
            : '';

        $rows = DB::select("
            SELECT t.deposit_id, t.receipt_no, t.payment_date, t.mode, t.amount,
                   ba.account_name AS bank_account,
                   u.name AS collected_by,
                   {$journalSelect} AS journal_narration,
                   TRIM(CONCAT_WS(' ', s.first_name, s.last_name)) AS audit_student,
                   re.id AS reentered_deposit_id
            FROM (
                SELECT a.auditable_id AS deposit_id, a.user_id AS collector_user_id,
                       JSON_UNQUOTE(JSON_EXTRACT(a.new_values,'$.receipt_no')) AS receipt_no,
                       CAST(JSON_UNQUOTE(JSON_EXTRACT(a.new_values,'$.student_fee_id')) AS UNSIGNED) AS student_fee_id,
                       DATE(JSON_UNQUOTE(JSON_EXTRACT(a.new_values,'$.payment_date'))) AS payment_date,
                       JSON_UNQUOTE(JSON_EXTRACT(a.new_values,'$.payment_mode')) AS mode,
                       CAST(JSON_UNQUOTE(JSON_EXTRACT(a.new_values,'$.school_bank_account_id')) AS UNSIGNED) AS bank_id,
                       (SELECT JSON_UNQUOTE(JSON_EXTRACT(a2.new_values,'$.amount')) FROM audits a2
                         WHERE a2.auditable_type = a.auditable_type AND a2.auditable_id = a.auditable_id
                           AND a2.event = 'updated' AND JSON_EXTRACT(a2.new_values,'$.amount') IS NOT NULL
                         ORDER BY a2.id DESC LIMIT 1) AS amount
                FROM audits a
                LEFT JOIN fee_deposits fd ON fd.id = a.auditable_id
                WHERE a.auditable_type LIKE '%FeeDeposit%'
                  AND a.event = 'created'
                  AND fd.id IS NULL
                  AND CAST(JSON_UNQUOTE(JSON_EXTRACT(a.new_values,'$.school_id')) AS UNSIGNED) = ?
            ) t
            {$journalJoin}
            LEFT JOIN audits sfa
                   ON sfa.auditable_type LIKE '%StudentFee%' AND sfa.event = 'created'
                  AND sfa.auditable_id = t.student_fee_id
            LEFT JOIN students s
                   ON s.id = CAST(JSON_UNQUOTE(JSON_EXTRACT(sfa.new_values,'$.student_id')) AS UNSIGNED)
            LEFT JOIN school_bank_accounts ba ON ba.id = t.bank_id
            LEFT JOIN users u ON u.id = t.collector_user_id
            LEFT JOIN fee_deposits re
                   ON re.school_id = ? AND re.school_receipt_no = t.receipt_no AND re.deleted_at IS NULL
            ORDER BY t.payment_date DESC, t.deposit_id DESC
        ", [$schoolId, $schoolId]);

        return collect($rows)->map(function ($r) {
            // Journal narration format: "Fee Receipt #NNNN — STUDENT NAME"
            $fromJournal = null;
            if (!empty($r->journal_narration) && Str::contains($r->journal_narration, '—')) {
                $fromJournal = trim(Str::afterLast($r->journal_narration, '—'));
            }

            $r->student_name = $fromJournal
                ?: ($r->audit_student ?: null);
            $r->identified_via = $fromJournal ? 'Journal voucher'
                : ($r->audit_student ? 'Audit trail' : 'Unknown — check paper receipt book');
            $r->reentered = $r->reentered_deposit_id !== null;

            return $r;
        });
    }

    /**
     * Live (non-reversed) journal vouchers whose source FeeDeposit is gone.
     */
    private function orphanJournals(int $schoolId)
    {
        if (!Schema::hasTable('journal_entries')) {
            return collect();
        }

        $morphClass = (new FeeDeposit())->getMorphClass();

        return JournalEntry::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $schoolId)
            ->where('source_type', $morphClass)
            ->where('is_reversed', false)
            ->whereNotIn('source_id', fn($q) => $q->select('id')->from('fee_deposits'))
            ->orderBy('id')
            ->get();
    }
}
