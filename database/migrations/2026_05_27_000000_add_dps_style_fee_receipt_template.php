<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Insert a DPS-style fee receipt template into ready_templates.
     * This template uses the new [fee_breakdown_grouped_table] shortcode
     * which consolidates fee items by type with month ranges.
     */
    public function up(): void
    {
        DB::table('ready_templates')->insert([
            'name'       => 'Fee Receipt - DPS Style (Grouped Months)',
            'category'   => 'fee_receipt',
            'content'    => $this->getTemplateHtml(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Remove the DPS-style template.
     */
    public function down(): void
    {
        DB::table('ready_templates')
            ->where('name', 'Fee Receipt - DPS Style (Grouped Months)')
            ->delete();
    }

    private function getTemplateHtml(): string
    {
        return <<<'HTML'
<div style="font-family: Arial, sans-serif; width: 100%; color: #1a1a1a; font-size: 11px; line-height: 1.4;">

    <!-- ═══════════════════════════════════════════════════════════ -->
    <!-- PARENT COPY -->
    <!-- ═══════════════════════════════════════════════════════════ -->
    <div style="padding: 16px 20px; border: 1px solid #666; margin-bottom: 20px; position: relative;">

        <!-- Copy Badge -->
        <div style="position: absolute; top: 6px; right: 8px; font-size: 9px; font-weight: 700; font-style: italic; color: #555;">Parent Copy</div>

        <!-- ─── Header: School Identity ─── -->
        <table style="width: 100%; margin-bottom: 8px;">
            <tbody><tr>
                <td style="width: 70px; vertical-align: top;"><img src="/local-cdn-cache/images/placeholder-logo.svg" style="height: 55px; width: auto;" alt="Logo"></td>
                <td style="text-align: center; vertical-align: middle;">
                    <div style="font-size: 18px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #1a1a1a; margin: 0;">[school_name]</div>
                    <div style="font-size: 9px; color: #555; margin-top: 2px;">[school_address]</div>
                    <div style="font-size: 9px; color: #555;">Ph. No : [school_phone]</div>
                    <div style="font-size: 9px; color: #555;">Email : [school_email] &nbsp; Website : [school_website]</div>
                </td>
                <td style="width: 70px; text-align: right; vertical-align: top;"><br></td>
            </tr></tbody>
        </table>

        <!-- Receipt Title Bar -->
        <div style="text-align: center; font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; border-top: 2px solid #333; border-bottom: 1px solid #333; padding: 4px 0; margin-bottom: 10px;">Fee Receipt</div>

        <!-- ─── Receipt & Student Info (2-column colon-style) ─── -->
        <table style="width: 100%; font-size: 11px; margin-bottom: 12px; border-collapse: collapse;">
            <tbody>
                <tr>
                    <td style="width: 18%; padding: 2px 0; font-weight: 600;">Receipt No.</td>
                    <td style="width: 32%; padding: 2px 0;">: [receipt_no]</td>
                    <td style="width: 18%; padding: 2px 0; font-weight: 600;">Date</td>
                    <td style="width: 32%; padding: 2px 0;">: [payment_date_short]</td>
                </tr>
                <tr>
                    <td style="padding: 2px 0; font-weight: 600;">Name of the Student</td>
                    <td style="padding: 2px 0;">: [student_name]</td>
                    <td style="padding: 2px 0; font-weight: 600;">Class &amp; Section</td>
                    <td style="padding: 2px 0;">: [class_section]</td>
                </tr>
                <tr>
                    <td style="padding: 2px 0; font-weight: 600;">Father's Name</td>
                    <td style="padding: 2px 0;">: [father_name]</td>
                    <td style="padding: 2px 0; font-weight: 600;">Mother's Name</td>
                    <td style="padding: 2px 0;">: [mother_name]</td>
                </tr>
                <tr>
                    <td style="padding: 2px 0; font-weight: 600;">Mode of Payment</td>
                    <td style="padding: 2px 0;">: [payment_mode]</td>
                    <td style="padding: 2px 0; font-weight: 600;">Admission No.</td>
                    <td style="padding: 2px 0;">: [admission_no]</td>
                </tr>
                <tr>
                    <td style="padding: 2px 0; font-weight: 600;">Mobile No.</td>
                    <td style="padding: 2px 0;">: [mobile_no]</td>
                    <td style="padding: 2px 0; font-weight: 600;">Registration No.</td>
                    <td style="padding: 2px 0;">: [registration_no]</td>
                </tr>
            </tbody>
        </table>

        <!-- ─── Fee Breakdown Table (DPS Grouped Style) ─── -->
        [fee_breakdown_grouped_table]

        <!-- ─── Cheque / Transaction Details ─── -->
        <table style="width: 100%; font-size: 10px; margin-top: 8px; border-collapse: collapse;">
            <tbody><tr>
                <td style="width: 28%; padding: 3px 0; font-weight: 600;">Cheque No. : <span style="font-weight:400;">[cheque_no]</span></td>
                <td style="width: 28%; padding: 3px 0; font-weight: 600;">Date : <span style="font-weight:400;">[payment_date_short]</span></td>
                <td style="width: 28%; padding: 3px 0; font-weight: 600;">Bank : <span style="font-weight:400;">[transaction_bank_name]</span></td>
            </tr></tbody>
        </table>

        <!-- ─── Terms & Conditions ─── -->
        [receipt_terms]

        <!-- ─── Footer: Mode + Timestamp ─── -->
        <div style="text-align: right; margin-top: 10px; font-size: 10px; font-weight: 600;">
            [payment_mode]
        </div>
        <div style="text-align: right; font-size: 9px; color: #666;">
            [payment_datetime]
        </div>
    </div>

    <!-- ═══════════ CUT LINE ═══════════ -->
    <div style="text-align: center; margin: 6px 0; font-size: 9px; color: #999;">
        ✂ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ Fold / Tear Here ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ✂
    </div>

    <!-- ═══════════════════════════════════════════════════════════ -->
    <!-- OFFICE COPY -->
    <!-- ═══════════════════════════════════════════════════════════ -->
    <div style="padding: 16px 20px; border: 1px solid #666; margin-top: 20px; position: relative;">

        <!-- Copy Badge -->
        <div style="position: absolute; top: 6px; right: 8px; font-size: 9px; font-weight: 700; font-style: italic; color: #555;">Office Copy</div>

        <!-- ─── Header: School Identity ─── -->
        <table style="width: 100%; margin-bottom: 8px;">
            <tbody><tr>
                <td style="width: 70px; vertical-align: top;"><img src="/local-cdn-cache/images/placeholder-logo.svg" style="height: 55px; width: auto;" alt="Logo"></td>
                <td style="text-align: center; vertical-align: middle;">
                    <div style="font-size: 18px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #1a1a1a; margin: 0;">[school_name]</div>
                    <div style="font-size: 9px; color: #555; margin-top: 2px;">[school_address]</div>
                    <div style="font-size: 9px; color: #555;">Ph. No : [school_phone]</div>
                    <div style="font-size: 9px; color: #555;">Email : [school_email] &nbsp; Website : [school_website]</div>
                </td>
                <td style="width: 70px; text-align: right; vertical-align: top;">
                    <img src="/local-cdn-cache/images/placeholder-logo.svg" style="height: 55px; width: auto;" alt="Logo">
                </td>
            </tr></tbody>
        </table>

        <!-- Receipt Title Bar -->
        <div style="text-align: center; font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; border-top: 2px solid #333; border-bottom: 1px solid #333; padding: 4px 0; margin-bottom: 10px;">Fee Receipt</div>

        <!-- ─── Receipt & Student Info (2-column colon-style) ─── -->
        <table style="width: 100%; font-size: 11px; margin-bottom: 12px; border-collapse: collapse;">
            <tbody>
                <tr>
                    <td style="width: 18%; padding: 2px 0; font-weight: 600;">Receipt No.</td>
                    <td style="width: 32%; padding: 2px 0;">: [receipt_no]</td>
                    <td style="width: 18%; padding: 2px 0; font-weight: 600;">Date</td>
                    <td style="width: 32%; padding: 2px 0;">: [payment_date_short]</td>
                </tr>
                <tr>
                    <td style="padding: 2px 0; font-weight: 600;">Name of the Student</td>
                    <td style="padding: 2px 0;">: [student_name]</td>
                    <td style="padding: 2px 0; font-weight: 600;">Class &amp; Section</td>
                    <td style="padding: 2px 0;">: [class_section]</td>
                </tr>
                <tr>
                    <td style="padding: 2px 0; font-weight: 600;">Father's Name</td>
                    <td style="padding: 2px 0;">: [father_name]</td>
                    <td style="padding: 2px 0; font-weight: 600;">Mother's Name</td>
                    <td style="padding: 2px 0;">: [mother_name]</td>
                </tr>
                <tr>
                    <td style="padding: 2px 0; font-weight: 600;">Mode of Payment</td>
                    <td style="padding: 2px 0;">: [payment_mode]</td>
                    <td style="padding: 2px 0; font-weight: 600;">Admission No.</td>
                    <td style="padding: 2px 0;">: [admission_no]</td>
                </tr>
                <tr>
                    <td style="padding: 2px 0; font-weight: 600;">Mobile No.</td>
                    <td style="padding: 2px 0;">: [mobile_no]</td>
                    <td style="padding: 2px 0; font-weight: 600;">Registration No.</td>
                    <td style="padding: 2px 0;">: [registration_no]</td>
                </tr>
            </tbody>
        </table>

        <!-- ─── Fee Breakdown Table (DPS Grouped Style) ─── -->
        [fee_breakdown_grouped_table]

        <!-- ─── Cheque / Transaction Details ─── -->
        <table style="width: 100%; font-size: 10px; margin-top: 8px; border-collapse: collapse;">
            <tbody><tr>
                <td style="width: 28%; padding: 3px 0; font-weight: 600;">Cheque No. : <span style="font-weight:400;">[cheque_no]</span></td>
                <td style="width: 28%; padding: 3px 0; font-weight: 600;">Date : <span style="font-weight:400;">[payment_date_short]</span></td>
                <td style="width: 28%; padding: 3px 0; font-weight: 600;">Bank : <span style="font-weight:400;">[transaction_bank_name]</span></td>
            </tr></tbody>
        </table>

        <!-- ─── Terms & Conditions ─── -->
        [receipt_terms]

        <!-- ─── Footer: Mode + Timestamp ─── -->
        <div style="text-align: right; margin-top: 10px; font-size: 10px; font-weight: 600;">
            [payment_mode]
        </div>
        <div style="text-align: right; font-size: 9px; color: #666;">
            [payment_datetime]
        </div>
    </div>

</div>
HTML;
    }
};
