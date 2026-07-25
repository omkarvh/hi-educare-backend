<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Upgrade the default fee receipt template to a professional design.
     */
    public function up(): void
    {
        $templateContent = $this->getTemplateHtml();

        // Find all certificate IDs that are linked as fee receipt templates in schools
        $templateIds = DB::table('schools')
            ->whereNotNull('fee_receipt_template_id')
            ->pluck('fee_receipt_template_id')
            ->unique();

        if ($templateIds->isNotEmpty()) {
            DB::table('certificates')
                ->whereIn('id', $templateIds)
                ->update(['content' => $templateContent, 'updated_at' => now()]);
        }
    }

    /**
     * No rollback — previous template was worse.
     */
    public function down(): void
    {
        // Intentional no-op
    }

    private function getTemplateHtml(): string
    {
        return <<<'HTML'
<div style="font-family: 'Segoe UI', Arial, sans-serif; width: 100%; color: #1a1a1a; font-size: 12px; line-height: 1.4;">

    <!-- ═══════════════════════════════════════════════════════════ -->
    <!-- OFFICE COPY -->
    <!-- ═══════════════════════════════════════════════════════════ -->
    <div style="padding: 20px 24px; border: 1.5px solid #333; margin-bottom: 25px; position: relative;">

        <!-- Copy Badge -->
        <div style="position: absolute; top: 8px; right: 8px; background: #2c3e50; color: #fff; padding: 3px 12px; font-size: 9px; font-weight: 700; text-transform: uppercase; letter-spacing: 1.5px;">OFFICE COPY</div>

        <!-- ─── Header: School Identity ─── -->
        <table style="width: 100%; margin-bottom: 12px;">
            <tbody><tr>
                <td style="width: 60px; vertical-align: top;"><img src="[school_logo_url]" style="height: 52px; width: auto;" alt="Logo"></td>
                <td style="text-align: center; vertical-align: middle;">
                    <div style="font-size: 20px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #1a1a1a; margin: 0;">[school_name]</div>
                    <div style="font-size: 10px; color: #555; margin-top: 2px;">[school_address]</div>
                    <div style="font-size: 10px; color: #555;">[school_phone] &nbsp;|&nbsp; [school_email]</div>
                </td>
                <td style="width: 90px; text-align: right; vertical-align: top;">
                    <img src="[qr_code_url]" style="height: 52px; width: 52px;" alt="QR">
                </td>
            </tr></tbody>
        </table>

        <!-- Receipt Title Bar -->
        <div style="background: #2c3e50; color: #fff; text-align: center; padding: 5px 0; font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: 2px; margin-bottom: 12px;">Fee Receipt</div>

        <!-- ─── Receipt & Student Info (2-column grid) ─── -->
        <table style="width: 100%; font-size: 11px; margin-bottom: 14px; border-collapse: collapse;">
            <tbody>
                <tr>
                    <td style="width: 14%; padding: 3px 0; color: #666; font-weight: 600;">Receipt No:</td>
                    <td style="width: 36%; padding: 3px 0; font-weight: 700; font-family: 'Courier New', monospace; font-size: 12px;">[receipt_no]</td>
                    <td style="width: 14%; padding: 3px 0; color: #666; font-weight: 600;">Date:</td>
                    <td style="width: 36%; padding: 3px 0; font-weight: 600;">[payment_date]</td>
                </tr>
                <tr>
                    <td style="padding: 3px 0; color: #666; font-weight: 600;">Student:</td>
                    <td style="padding: 3px 0; font-weight: 700;">[student_name]</td>
                    <td style="padding: 3px 0; color: #666; font-weight: 600;">Adm No:</td>
                    <td style="padding: 3px 0; font-weight: 600; font-family: 'Courier New', monospace;">[admission_no]</td>
                </tr>
                <tr>
                    <td style="padding: 3px 0; color: #666; font-weight: 600;">Father:</td>
                    <td style="padding: 3px 0;">[father_name]</td>
                    <td style="padding: 3px 0; color: #666; font-weight: 600;">Class/Sec:</td>
                    <td style="padding: 3px 0;">[class_name] - [section_name]</td>
                </tr>
                <tr>
                    <td style="padding: 3px 0; color: #666; font-weight: 600;">Mode:</td>
                    <td style="padding: 3px 0;">[payment_mode]</td>
                    <td style="padding: 3px 0; color: #666; font-weight: 600;">Txn ID:</td>
                    <td style="padding: 3px 0; font-family: 'Courier New', monospace;">[transaction_id]</td>
                </tr>
            </tbody>
        </table>

        <!-- Separator -->
        <div style="border-top: 1px solid #ddd; margin-bottom: 12px;"></div>

        <!-- ─── Fee Breakdown Table (injected by PHP) ─── -->
        [fee_group_breakdown_table]

        <!-- ─── Footer: Total Received + Signature ─── -->
        <table style="width: 100%; margin-top: 14px; border-top: 1.5px solid #333; padding-top: 10px;">
            <tbody><tr>
                <td style="width: 65%; vertical-align: top;">
                    <div style="font-size: 12px; font-weight: 700; color: #1a1a1a;">Total Received: [currency_symbol][total_paid]</div>
                    <div style="font-size: 10px; color: #555; font-style: italic; margin-top: 2px;">([currency_code] [total_in_words])</div>
                </td>
                <td style="width: 35%; text-align: center; vertical-align: bottom;">
                    <div style="margin-top: 20px; border-top: 1px solid #333; padding-top: 4px; font-size: 10px; color: #555; font-weight: 600;">Authorized Signatory / Stamp</div>
                </td>
            </tr></tbody>
        </table>
    </div>

    <!-- ═══════════ CUT LINE ═══════════ -->
    <div style="text-align: center; margin: 8px 0; font-size: 10px; color: #999;">
        ✂ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ Fold / Tear Here ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ✂
    </div>

    <!-- ═══════════════════════════════════════════════════════════ -->
    <!-- STUDENT COPY -->
    <!-- ═══════════════════════════════════════════════════════════ -->
    <div style="padding: 20px 24px; border: 1.5px solid #333; margin-top: 25px; position: relative;">

        <!-- Copy Badge -->
        <div style="position: absolute; top: 8px; right: 8px; background: #27ae60; color: #fff; padding: 3px 12px; font-size: 9px; font-weight: 700; text-transform: uppercase; letter-spacing: 1.5px;">STUDENT COPY</div>

        <!-- ─── Header: School Identity ─── -->
        <table style="width: 100%; margin-bottom: 12px;">
            <tbody><tr>
                <td style="width: 60px; vertical-align: top;"><img src="[school_logo_url]" style="height: 52px; width: auto;" alt="Logo"></td>
                <td style="text-align: center; vertical-align: middle;">
                    <div style="font-size: 20px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #1a1a1a; margin: 0;">[school_name]</div>
                    <div style="font-size: 10px; color: #555; margin-top: 2px;">[school_address]</div>
                    <div style="font-size: 10px; color: #555;">[school_phone] &nbsp;|&nbsp; [school_email]</div>
                </td>
                <td style="width: 90px; text-align: right; vertical-align: top;">
                    <img src="[qr_code_url]" style="height: 52px; width: 52px;" alt="QR">
                </td>
            </tr></tbody>
        </table>

        <!-- Receipt Title Bar -->
        <div style="background: #27ae60; color: #fff; text-align: center; padding: 5px 0; font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: 2px; margin-bottom: 12px;">Fee Receipt</div>

        <!-- ─── Receipt & Student Info ─── -->
        <table style="width: 100%; font-size: 11px; margin-bottom: 14px; border-collapse: collapse;">
            <tbody>
                <tr>
                    <td style="width: 14%; padding: 3px 0; color: #666; font-weight: 600;">Receipt No:</td>
                    <td style="width: 36%; padding: 3px 0; font-weight: 700; font-family: 'Courier New', monospace; font-size: 12px;">[receipt_no]</td>
                    <td style="width: 14%; padding: 3px 0; color: #666; font-weight: 600;">Date:</td>
                    <td style="width: 36%; padding: 3px 0; font-weight: 600;">[payment_date]</td>
                </tr>
                <tr>
                    <td style="padding: 3px 0; color: #666; font-weight: 600;">Student:</td>
                    <td style="padding: 3px 0; font-weight: 700;">[student_name]</td>
                    <td style="padding: 3px 0; color: #666; font-weight: 600;">Adm No:</td>
                    <td style="padding: 3px 0; font-weight: 600; font-family: 'Courier New', monospace;">[admission_no]</td>
                </tr>
                <tr>
                    <td style="padding: 3px 0; color: #666; font-weight: 600;">Father:</td>
                    <td style="padding: 3px 0;">[father_name]</td>
                    <td style="padding: 3px 0; color: #666; font-weight: 600;">Class/Sec:</td>
                    <td style="padding: 3px 0;">[class_name] - [section_name]</td>
                </tr>
                <tr>
                    <td style="padding: 3px 0; color: #666; font-weight: 600;">Mode:</td>
                    <td style="padding: 3px 0;">[payment_mode]</td>
                    <td style="padding: 3px 0; color: #666; font-weight: 600;">Txn ID:</td>
                    <td style="padding: 3px 0; font-family: 'Courier New', monospace;">[transaction_id]</td>
                </tr>
            </tbody>
        </table>

        <!-- Separator -->
        <div style="border-top: 1px solid #ddd; margin-bottom: 12px;"></div>

        <!-- ─── Fee Breakdown Table (injected by PHP) ─── -->
        [fee_group_breakdown_table]

        <!-- ─── Footer: Total Received + Signature ─── -->
        <table style="width: 100%; margin-top: 14px; border-top: 1.5px solid #333; padding-top: 10px;">
            <tbody><tr>
                <td style="width: 65%; vertical-align: top;">
                    <div style="font-size: 12px; font-weight: 700; color: #1a1a1a;">Total Received: [currency_symbol][total_paid]</div>
                    <div style="font-size: 10px; color: #555; font-style: italic; margin-top: 2px;">([currency_code] [total_in_words])</div>
                </td>
                <td style="width: 35%; text-align: center; vertical-align: bottom;">
                    <div style="margin-top: 20px; border-top: 1px solid #333; padding-top: 4px; font-size: 10px; color: #555; font-weight: 600;">Authorized Signatory / Stamp</div>
                </td>
            </tr></tbody>
        </table>
    </div>

</div>
HTML;
    }
};
