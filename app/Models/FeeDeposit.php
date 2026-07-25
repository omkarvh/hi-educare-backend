<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;
use Illuminate\Support\Str;
use NumberToWords\NumberToWords; // Keep this
use OwenIt\Auditing\Contracts\Auditable;
use App\Models\User;

use Illuminate\Database\Eloquent\SoftDeletes;

class FeeDeposit extends Model implements Auditable
{
    use HasFactory, BelongsToSchool, SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'school_id',
        'student_fee_id',
        'amount',
        'payment_date',
        'payment_mode',
        'receipt_no',
        'transaction_id',
        'school_bank_account_id',
        'collected_by_user_id',
        'journal_entry_id',
        'school_receipt_no',
        'special_note',
    ];

    protected $casts = [
        'payment_date' => 'date',
    ];

    // --- Relationships ---
    public function studentFee()
    {
        return $this->belongsTo(StudentFee::class);
    }
    public function items()
    {
        return $this->hasMany(DepositItem::class);
    }
    public function schoolBankAccount()
    {
        return $this->belongsTo(SchoolBankAccount::class);
    }

    public function collectedBy()
    {
        return $this->belongsTo(User::class, 'collected_by_user_id');
    }

    public function journalEntry()
    {
        return $this->belongsTo(JournalEntry::class);
    }

    // --- Methods ---
    public function replacePlaceholders($content)
    {
        $student = $this->studentFee->student;
        $school = $this->school;

        $placeholders = $student->getPlaceholderData();

        // =====================================================================
        // Build a single unified table for all fee groups
        // =====================================================================
        $itemsByGroup = $this->items->groupBy('studentFeeItem.student_fee_id');
        $groupCount = $itemsByGroup->count();

        // Account-level totals (from DB, for the summary strip)
        $grandTotalAssigned  = 0;
        $grandTotalDiscount  = 0;
        $grandTotalFine      = 0;
        $grandTotalPaidHere  = 0; // Fee portion paid in THIS receipt (excluding fine)
        $grandTotalCashHere  = 0; // Total cash received in THIS receipt (fee + fine)
        $grandTotalPaidAll   = 0; // Total paid to-date across groups
        $grandTotalBalance   = 0;

        // Receipt-level totals (sum of visible items only, for the main table Total row)
        $receiptAssigned = 0;
        $receiptDiscount = 0;
        $receiptFine     = 0;
        $receiptFeePaid  = 0;

        // ── Professional inline styles ──
        $tableStyle    = 'width: 100%; font-size: 12px; border-collapse: collapse; font-family: Arial, sans-serif;';
        $thStyle       = 'padding: 6px 8px; border: 1px solid #444; font-weight: 600; font-size: 11px; text-transform: uppercase; letter-spacing: 0.3px; color: #333;';
        $thRight       = $thStyle . ' text-align: right;';
        $thLeft        = $thStyle . ' text-align: left;';
        $tdStyle       = 'padding: 5px 8px; border: 1px solid #bbb; font-size: 12px;';
        $tdRight       = $tdStyle . ' text-align: right; font-family: "Courier New", monospace;';
        $tdLeft        = $tdStyle . ' text-align: left;';

        $feeGroupBreakdownHtml = '<table style="' . $tableStyle . '">';
        // ─── Table header ───
        $feeGroupBreakdownHtml .= '<thead><tr style="background-color: #2c3e50; color: #fff;">'
            . '<th style="' . $thLeft . ' color: #fff; border-color: #2c3e50;">Particulars</th>'
            . '<th style="' . $thRight . ' color: #fff; border-color: #2c3e50; width: 15%;">Amount</th>'
            . '<th style="' . $thRight . ' color: #fff; border-color: #2c3e50; width: 13%;">Discount</th>'
            . '<th style="' . $thRight . ' color: #fff; border-color: #2c3e50; width: 12%;">Fine</th>'
            . '<th style="' . $thRight . ' color: #fff; border-color: #2c3e50; width: 15%;">Paid</th>'
            . '</tr></thead><tbody>';

        $rowIndex = 0;
        foreach ($itemsByGroup as $feeSummaryId => $depositItems) {
            $summary = $depositItems->first()->studentFeeItem->studentFee;
            $groupName = $summary->feeGroup->name ?? 'Unknown Group';

            // Accumulate grand totals from the DB-sourced StudentFee summary
            $grandTotalAssigned += $summary->total_amount;
            $grandTotalDiscount += $summary->discount_amount;
            $grandTotalPaidAll  += $summary->paid_amount;
            $grandTotalBalance  += $summary->due_amount;

            // Group header row (only if multiple groups)
            if ($groupCount > 1) {
                $feeGroupBreakdownHtml .= '<tr style="background-color: #ecf0f1;">'
                    . '<td colspan="5" style="' . $tdLeft . ' font-weight: 600; font-size: 11px; color: #2c3e50; border-color: #bbb; text-transform: uppercase; letter-spacing: 0.5px;">'
                    . '▸ ' . $groupName . '</td></tr>';
            }

            // Individual fee-type rows
            $groupFeePaid    = 0;
            $groupAssigned   = 0;
            $groupDiscount   = 0;
            $groupFine       = 0;
            foreach ($depositItems as $item) {
                $originalAmount = $item->studentFeeItem->amount;
                // Discount: Check deposit-level first, fall back to item-level (pre-applied via Apply Discount feature)
                $discountAmt    = ($item->discount_amount ?? 0) > 0
                    ? $item->discount_amount
                    : ($item->studentFeeItem->discount_amount ?? 0);
                $fineAmt        = $item->fine_amount ?? 0;
                $feePaidAmt     = $item->amount - $fineAmt; // Fee portion only

                $groupFeePaid   += $feePaidAmt;
                $groupAssigned  += $originalAmount;
                $groupDiscount  += $discountAmt;
                $groupFine      += $fineAmt;

                $rowBg = ($rowIndex % 2 === 0) ? '#ffffff' : '#f9f9f9';
                $feeTypeName = $item->studentFeeItem?->feeType?->name ?? '-';
                $dueDate = $item->studentFeeItem?->due_date;
                if ($dueDate) {
                    $feeTypeName .= ' (' . \Carbon\Carbon::parse($dueDate)->format('M Y') . ')';
                }
                $feeGroupBreakdownHtml .= '<tr style="background-color: ' . $rowBg . ';">'
                    . '<td style="' . $tdLeft . '">' . $feeTypeName . '</td>'
                    . '<td style="' . $tdRight . '">' . $school->currency_symbol . number_format($originalAmount, 2) . '</td>'
                    . '<td style="' . $tdRight . ($discountAmt > 0 ? ' color: #27ae60;' : '') . '">'
                        . ($discountAmt > 0 ? '-' . $school->currency_symbol . number_format($discountAmt, 2) : '-') . '</td>'
                    . '<td style="' . $tdRight . ($fineAmt > 0 ? ' color: #e74c3c;' : '') . '">'
                        . ($fineAmt > 0 ? '+' . $school->currency_symbol . number_format($fineAmt, 2) : '-') . '</td>'
                    . '<td style="' . $tdRight . ' font-weight: 600;">' . $school->currency_symbol . number_format($feePaidAmt, 2) . '</td>'
                    . '</tr>';
                $rowIndex++;
            }
            $grandTotalPaidHere += $groupFeePaid;
            $grandTotalFine     += $groupFine;
            $grandTotalCashHere += ($groupFeePaid + $groupFine);
            $receiptAssigned    += $groupAssigned;
            $receiptDiscount    += $groupDiscount;
            $receiptFine        += $groupFine;
            $receiptFeePaid     += $groupFeePaid;

            // Compact group subtotal
            if ($groupCount > 1) {
                $subStyle = $tdRight . ' font-weight: 600; font-size: 12px; border-top: 1px solid #888;';
                $feeGroupBreakdownHtml .= '<tr style="background-color: #eef2f5;">'
                    . '<td style="' . $tdLeft . ' font-weight: 600; font-size: 12px; border-top: 1px solid #888; text-align: right;">Subtotal</td>'
                    . '<td style="' . $subStyle . '">' . $school->currency_symbol . number_format($groupAssigned, 2) . '</td>'
                    . '<td style="' . $subStyle . '">' . ($groupDiscount > 0 ? '-' . $school->currency_symbol . number_format($groupDiscount, 2) : '-') . '</td>'
                    . '<td style="' . $subStyle . '">' . ($groupFine > 0 ? '+' . $school->currency_symbol . number_format($groupFine, 2) : '-') . '</td>'
                    . '<td style="' . $subStyle . '">' . $school->currency_symbol . number_format($groupFeePaid, 2) . '</td>'
                    . '</tr>';
            }
        }

        // ─── Receipt TOTAL row ───
        $totalStyle = $tdRight . ' font-weight: 700; font-size: 13px; border-top: 2px solid #2c3e50; color: #2c3e50;';
        $feeGroupBreakdownHtml .= '</tbody><tfoot>';
        $feeGroupBreakdownHtml .= '<tr style="background-color: #ecf0f1;">'
            . '<td style="' . $tdLeft . ' font-weight: 700; font-size: 13px; border-top: 2px solid #2c3e50; text-align: right; color: #2c3e50;">Total</td>'
            . '<td style="' . $totalStyle . '">' . $school->currency_symbol . number_format($receiptAssigned, 2) . '</td>'
            . '<td style="' . $totalStyle . ' color: #27ae60;">' . ($receiptDiscount > 0 ? '-' . $school->currency_symbol . number_format($receiptDiscount, 2) : '-') . '</td>'
            . '<td style="' . $totalStyle . ' color: #e74c3c;">' . ($receiptFine > 0 ? '+' . $school->currency_symbol . number_format($receiptFine, 2) : '-') . '</td>'
            . '<td style="' . $totalStyle . '">' . $school->currency_symbol . number_format($receiptFeePaid, 2) . '</td>'
            . '</tr>';

        // If fine was collected, show the total cash line
        if ($receiptFine > 0) {
            $feeGroupBreakdownHtml .= '<tr style="background-color: #fefefe;">'
                . '<td colspan="4" style="' . $tdLeft . ' text-align: right; font-weight: 600; font-size: 12px; font-style: italic; color: #555;">Total Cash Received (Fee + Fine):</td>'
                . '<td style="' . $tdRight . ' font-weight: 700; font-size: 13px; color: #2c3e50;">' . $school->currency_symbol . number_format($grandTotalCashHere, 2) . '</td>'
                . '</tr>';
        }
        $feeGroupBreakdownHtml .= '</tfoot></table>';

        // =====================================================================
        // Account Summary Strip — pulls from ALL student fee groups, not just this receipt
        // =====================================================================
        $allStudentFees = $student->studentFees()->get();
        $overallAssigned = $allStudentFees->sum('total_amount');
        $overallDiscount = $allStudentFees->sum('discount_amount');
        $overallPaidAll  = $allStudentFees->sum('paid_amount');
        $overallBalance  = $allStudentFees->sum('due_amount');
        $overallNetPayable = $overallAssigned - $overallDiscount;

        $stripLabel = 'padding: 4px 6px; font-size: 9px; color: #666; text-align: center; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600;';
        $stripValue = 'padding: 4px 6px; font-size: 12px; font-weight: 700; text-align: center; font-family: "Courier New", monospace;';
        $stripBorder = ' border-right: 1px solid #ddd;';

        $feeGroupBreakdownHtml .= '<table style="width: 100%; border-collapse: collapse; margin-top: 8px; border: 1px solid #bbb; border-radius: 4px;">';
        // Labels row
        $feeGroupBreakdownHtml .= '<tr style="background-color: #f5f6fa; border-bottom: 1px solid #ddd;">'
            . '<td style="' . $stripLabel . $stripBorder . '">Total Assigned</td>'
            . '<td style="' . $stripLabel . $stripBorder . '">Discount</td>'
            . '<td style="' . $stripLabel . $stripBorder . '">Net Payable</td>'
            . '<td style="' . $stripLabel . $stripBorder . ' background-color: #e8f5e9;">Paid (Receipt)</td>'
            . '<td style="' . $stripLabel . $stripBorder . '">Paid (To Date)</td>'
            . '<td style="' . $stripLabel . ' background-color: #ffebee;">Balance Due</td>'
            . '</tr>';
        // Values row
        $feeGroupBreakdownHtml .= '<tr>'
            . '<td style="' . $stripValue . $stripBorder . ' color: #333;">' . $school->currency_symbol . number_format($overallAssigned, 2) . '</td>'
            . '<td style="' . $stripValue . $stripBorder . ' color: #27ae60;">'
                . ($overallDiscount > 0 ? '-' . $school->currency_symbol . number_format($overallDiscount, 2) : '-') . '</td>'
            . '<td style="' . $stripValue . $stripBorder . ' color: #333;">' . $school->currency_symbol . number_format($overallNetPayable, 2) . '</td>'
            . '<td style="' . $stripValue . $stripBorder . ' color: #1565c0; background-color: #e8f5e9;">'
                . $school->currency_symbol . number_format($grandTotalPaidHere, 2) . '</td>'
            . '<td style="' . $stripValue . $stripBorder . ' color: #333;">' . $school->currency_symbol . number_format($overallPaidAll, 2) . '</td>'
            . '<td style="' . $stripValue . ' color: #c62828; font-size: 13px; background-color: #ffebee;">'
                . $school->currency_symbol . number_format($overallBalance, 2) . '</td>'
            . '</tr>';
        $feeGroupBreakdownHtml .= '</table>';

        $studentOverallBalanceDue = $student->studentFees()->sum('due_amount');

        // =========================================================================
        // Amount in words
        // =========================================================================
        $numberToWords = new NumberToWords();
        $numberTransformer = $numberToWords->getNumberTransformer('en');

        $amount = $this->amount;
        $rupees = floor($amount);
        $paise = round(($amount - $rupees) * 100);

        $words = [];
        if ($rupees > 0) {
            if (strtoupper($school->currency_code) === 'INR') {
                $words[] = $numberTransformer->toWords($rupees) . ' Rupees';
            } else {
                $words[] = $numberTransformer->toWords($rupees);
            }
        }
        if ($paise > 0) {
            if (strtoupper($school->currency_code) === 'INR') {
                $words[] = $numberTransformer->toWords($paise) . ' Paise';
            } else {
                $words[] = $numberTransformer->toWords($paise);
            }
        }

        $amountInWords = Str::title(implode(' and ', $words));
        if (empty($amountInWords)) {
            $amountInWords = 'Zero';
        }

        $receiptPlaceholders = [
            '[receipt_no]' => $this->receipt_no,
            '[payment_date]' => $this->payment_date->format('d F, Y'),
            '[payment_date_short]' => $this->payment_date->format('d-m-Y'),
            '[payment_datetime]' => $this->payment_date->format('d M Y') . ' ' . $this->created_at?->format('H:i'),
            '[payment_mode]' => $this->payment_mode,
            '[payment_mode_lower]' => strtolower($this->payment_mode ?? ''),
            '[transaction_id]' => $this->transaction_id,
            '[cheque_no]' => $this->transaction_id,
            '[transaction_bank_name]' => $this->schoolBankAccount?->bank_name ?? '',
            '[total_paid]' => number_format($this->amount, 2),
            '[total_in_words]' => $amountInWords,
            '[student_overall_balance_due]' => number_format($studentOverallBalanceDue, 2),
            '[currency_symbol]' => $school->currency_symbol,
            '[currency_code]'   => $school->currency_code,
            '[fee_group_breakdown_table]' => $feeGroupBreakdownHtml,
            '[fee_breakdown_grouped_table]' => $this->buildGroupedBreakdownTable($school),
            '[fee_breakdown_detailed_table]' => $this->buildDetailedBreakdownTable($school),
            '[qr_code_url]' => 'https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=' . urlencode(route('receipt.verify', $this->receipt_no)),
            '[deposit_items_table]' => '',
            '[deposit_items_detailed_table]' => '',
            '[collected_by]' => $this->collectedBy?->name ?? 'N/A',
            '[receipt_terms]' => '<div style="font-size:9px; margin-top:8px; line-height:1.5;">'
                . '<div>1. Fee and other charges once paid are not refundable.</div>'
                . '<div>2. Cheques subject to encashment.</div>'
                . '<div>3. Fee timings 8:30 AM to 12:30 PM.</div>'
                . '</div>',
            '[school_website]' => $school->landingConfig?->custom_domain
                ?? ($school->slug ? url('/school/' . $school->slug) : ''),
            '[school_receipt_no]' => $this->school_receipt_no ?? '',
            '[special_note]' => $this->special_note ?? '',
        ];

        $finalPlaceholders = array_merge($placeholders, $receiptPlaceholders);

        return str_replace(array_keys($finalPlaceholders), array_values($finalPlaceholders), $content);
    }

    // =========================================================================
    // DPS-Style Grouped Breakdown Table
    // =========================================================================

    /**
     * Build a fee breakdown table where items of the same fee type are
     * consolidated into a single row with month ranges in the particulars.
     *
     * Layout: S.No | Particulars | Fee Due | Concession | Paid Amount
     *
     * @param School $school
     * @return string  HTML table
     */
    private function buildGroupedBreakdownTable(School $school): string
    {
        $items = $this->items;

        if ($items->isEmpty()) {
            return '<p style="text-align:center; color:#999;">No items</p>';
        }

        // Group deposit items by fee_type_id
        $grouped = [];
        foreach ($items as $item) {
            $feeTypeId = $item->studentFeeItem?->fee_type_id ?? 0;
            $feeTypeName = $item->studentFeeItem?->feeType?->name ?? 'Fee';

            if (!isset($grouped[$feeTypeId])) {
                $grouped[$feeTypeId] = [
                    'name' => $feeTypeName,
                    'months' => [],
                    'fee_due' => 0,
                    'concession' => 0,
                    'paid' => 0,
                ];
            }

            // Collect month label from the due_date
            $dueDate = $item->studentFeeItem?->due_date;
            if ($dueDate) {
                $carbon = \Carbon\Carbon::parse($dueDate);
                $monthLabel = strtoupper($carbon->format('F-y'));
                if (!in_array($monthLabel, $grouped[$feeTypeId]['months'], true)) {
                    $grouped[$feeTypeId]['months'][] = $monthLabel;
                }
            }

            $originalAmount = $item->studentFeeItem?->amount ?? 0;
            $discountAmt = ($item->discount_amount ?? 0) > 0
                ? $item->discount_amount
                : ($item->studentFeeItem?->discount_amount ?? 0);
            $fineAmt = $item->fine_amount ?? 0;
            $feePaidAmt = $item->amount - $fineAmt;

            $grouped[$feeTypeId]['fee_due'] += $originalAmount;
            $grouped[$feeTypeId]['concession'] += $discountAmt;
            $grouped[$feeTypeId]['paid'] += $feePaidAmt;
        }

        // ── Styles (use #000 borders for print reliability) ──
        $tableStyle = 'width:100%; border-collapse:collapse; font-family:Arial,sans-serif; font-size:11px;';
        $thStyle = 'padding:5px 6px; border:1px solid #000; font-weight:700; font-size:10px; background:#f5f5f5;';
        $tdStyle = 'padding:4px 6px; border:1px solid #000; font-size:11px;';
        $tdRight = $tdStyle . ' text-align:right; font-family:"Courier New",monospace;';

        $html = '<table style="' . $tableStyle . '">';

        // Header
        $html .= '<thead><tr>'
            . '<th style="' . $thStyle . ' width:6%; text-align:center;">S.No</th>'
            . '<th style="' . $thStyle . ' text-align:left;">Particulars</th>'
            . '<th style="' . $thStyle . ' width:15%; text-align:right;">Fee Due</th>'
            . '<th style="' . $thStyle . ' width:13%; text-align:right;">Concession</th>'
            . '<th style="' . $thStyle . ' width:15%; text-align:right;">Paid Amount</th>'
            . '</tr></thead><tbody>';

        $serial = 1;
        $totalDue = 0;
        $totalConcession = 0;
        $totalPaid = 0;

        foreach ($grouped as $group) {
            $particulars = $group['name'];
            if (!empty($group['months'])) {
                $particulars .= ' (' . implode(', ', $group['months']) . ')';
            }

            $totalDue += $group['fee_due'];
            $totalConcession += $group['concession'];
            $totalPaid += $group['paid'];

            $html .= '<tr>'
                . '<td style="' . $tdStyle . ' text-align:center;">' . $serial . '</td>'
                . '<td style="' . $tdStyle . '">' . $particulars . '</td>'
                . '<td style="' . $tdRight . '">' . number_format($group['fee_due'], 0) . '</td>'
                . '<td style="' . $tdRight . '">' . number_format($group['concession'], 0) . '</td>'
                . '<td style="' . $tdRight . '">' . number_format($group['paid'], 0) . '</td>'
                . '</tr>';

            $serial++;
        }

        // Total row
        $totalBold = $tdRight . ' font-weight:700; border-top:2px solid #000;';
        $html .= '</tbody><tfoot>';
        $html .= '<tr>'
            . '<td colspan="2" style="' . $tdStyle . ' text-align:right; font-weight:700; border-top:2px solid #000;">'
            . 'Total Paid Amount: &nbsp;'
            . $this->buildAmountInWordsLine($school) . ' Only</td>'
            . '<td style="' . $totalBold . '">' . number_format($totalDue, 0) . '</td>'
            . '<td style="' . $totalBold . '">' . number_format($totalConcession, 0) . '</td>'
            . '<td style="' . $totalBold . '">' . number_format($totalPaid, 0) . '</td>'
            . '</tr>';
        $html .= '</tfoot></table>';

        return $html;
    }

    /**
     * Build a detailed fee breakdown table grouped by fee type, exposing the
     * full per-head financial picture rather than just the paid amount.
     *
     * Layout: S.No | Particulars | Total Assign | Concession | Fine | Paid | Total Due
     *
     * "Total Assign", "Concession", "Fine" and "Total Due" reflect the current
     * stage of each fee head (deduped per StudentFeeItem so they are not double
     * counted), while "Paid" is the amount received in THIS receipt.
     *
     * @param School $school
     * @return string  HTML table
     */
    private function buildDetailedBreakdownTable(School $school): string
    {
        $items = $this->items;

        if ($items->isEmpty()) {
            return '<p style="text-align:center; color:#999;">No items</p>';
        }

        // Group deposit items by fee_type_id
        $grouped = [];
        // Track which StudentFeeItem ids have already contributed their
        // assign/concession/fine/due so they are counted once per head.
        $countedFeeItemIds = [];

        foreach ($items as $item) {
            $studentFeeItem = $item->studentFeeItem;
            $feeTypeId = $studentFeeItem?->fee_type_id ?? 0;
            $feeTypeName = $studentFeeItem?->feeType?->name ?? 'Fee';

            if (!isset($grouped[$feeTypeId])) {
                $grouped[$feeTypeId] = [
                    'name' => $feeTypeName,
                    'months' => [],
                    'assign' => 0,
                    'concession' => 0,
                    'fine' => 0,
                    'paid' => 0,
                    'due' => 0,
                ];
            }

            // Collect month label from the due_date
            $dueDate = $studentFeeItem?->due_date;
            if ($dueDate) {
                $carbon = \Carbon\Carbon::parse($dueDate);
                $monthLabel = strtoupper($carbon->format('F-y'));
                if (!in_array($monthLabel, $grouped[$feeTypeId]['months'], true)) {
                    $grouped[$feeTypeId]['months'][] = $monthLabel;
                }
            }

            // Paid is per-deposit-item (this receipt).
            $grouped[$feeTypeId]['paid'] += (float) $item->amount;

            // Statement figures come from the StudentFeeItem and reflect its
            // current state; only count each fee item once.
            $feeItemId = $studentFeeItem?->id;
            if ($studentFeeItem && ($feeItemId === null || !isset($countedFeeItemIds[$feeItemId]))) {
                $grouped[$feeTypeId]['assign'] += (float) ($studentFeeItem->amount ?? 0);
                $grouped[$feeTypeId]['concession'] += (float) ($studentFeeItem->discount_amount ?? 0);
                $grouped[$feeTypeId]['fine'] += (float) ($studentFeeItem->fine_amount ?? 0);
                $grouped[$feeTypeId]['due'] += (float) ($studentFeeItem->due_amount ?? 0);

                if ($feeItemId !== null) {
                    $countedFeeItemIds[$feeItemId] = true;
                }
            }
        }

        // ── Styles (use #000 borders for print reliability) ──
        $tableStyle = 'width:100%; border-collapse:collapse; font-family:Arial,sans-serif; font-size:11px;';
        $thStyle = 'padding:5px 6px; border:1px solid #000; font-weight:700; font-size:10px; background:#f5f5f5;';
        $tdStyle = 'padding:4px 6px; border:1px solid #000; font-size:11px;';
        $tdRight = $tdStyle . ' text-align:right; font-family:"Courier New",monospace;';

        $html = '<table style="' . $tableStyle . '">';

        // Header
        $html .= '<thead><tr>'
            . '<th style="' . $thStyle . ' width:5%; text-align:center;">S.No</th>'
            . '<th style="' . $thStyle . ' text-align:left;">Particulars</th>'
            . '<th style="' . $thStyle . ' width:13%; text-align:right;">Total Assign</th>'
            . '<th style="' . $thStyle . ' width:12%; text-align:right;">Concession</th>'
            . '<th style="' . $thStyle . ' width:10%; text-align:right;">Fine</th>'
            . '<th style="' . $thStyle . ' width:12%; text-align:right;">Paid</th>'
            . '<th style="' . $thStyle . ' width:13%; text-align:right;">Total Due</th>'
            . '</tr></thead><tbody>';

        $serial = 1;
        $totalAssign = 0;
        $totalConcession = 0;
        $totalFine = 0;
        $totalPaid = 0;
        $totalDue = 0;

        foreach ($grouped as $group) {
            $particulars = $group['name'];
            if (!empty($group['months'])) {
                $particulars .= ' (' . implode(', ', $group['months']) . ')';
            }

            $totalAssign += $group['assign'];
            $totalConcession += $group['concession'];
            $totalFine += $group['fine'];
            $totalPaid += $group['paid'];
            $totalDue += $group['due'];

            $html .= '<tr>'
                . '<td style="' . $tdStyle . ' text-align:center;">' . $serial . '</td>'
                . '<td style="' . $tdStyle . '">' . $particulars . '</td>'
                . '<td style="' . $tdRight . '">' . number_format($group['assign'], 0) . '</td>'
                . '<td style="' . $tdRight . '">' . number_format($group['concession'], 0) . '</td>'
                . '<td style="' . $tdRight . '">' . number_format($group['fine'], 0) . '</td>'
                . '<td style="' . $tdRight . '">' . number_format($group['paid'], 0) . '</td>'
                . '<td style="' . $tdRight . '">' . number_format($group['due'], 0) . '</td>'
                . '</tr>';

            $serial++;
        }

        // Total row
        $totalBold = $tdRight . ' font-weight:700; border-top:2px solid #000;';
        $html .= '</tbody><tfoot>';
        $html .= '<tr>'
            . '<td colspan="2" style="' . $tdStyle . ' text-align:right; font-weight:700; border-top:2px solid #000;">Total</td>'
            . '<td style="' . $totalBold . '">' . number_format($totalAssign, 0) . '</td>'
            . '<td style="' . $totalBold . '">' . number_format($totalConcession, 0) . '</td>'
            . '<td style="' . $totalBold . '">' . number_format($totalFine, 0) . '</td>'
            . '<td style="' . $totalBold . '">' . number_format($totalPaid, 0) . '</td>'
            . '<td style="' . $totalBold . '">' . number_format($totalDue, 0) . '</td>'
            . '</tr>';
        $html .= '</tfoot></table>';

        return $html;
    }

    /**
     * Build amount-in-words string for the grouped table total row.
     *
     * @param School $school
     * @return string
     */
    private function buildAmountInWordsLine(School $school): string
    {
        $numberToWords = new NumberToWords();
        $transformer = $numberToWords->getNumberTransformer('en');

        $rupees = (int) floor($this->amount);
        $words = Str::title($transformer->toWords($rupees));

        if (strtoupper($school->currency_code) === 'INR') {
            return $words . ' Rupees';
        }

        return $words;
    }
}
