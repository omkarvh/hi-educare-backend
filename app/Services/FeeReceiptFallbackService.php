<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\School;
use Illuminate\Support\Facades\Log;

/**
 * Handles auto-provisioning of fee receipt templates and numbering config
 * for schools that haven't configured them yet.
 *
 * This eliminates the "No default fee receipt template" error for newly
 * registered schools by lazily creating defaults on first use.
 */
class FeeReceiptFallbackService
{
    /**
     * Resolve the fee receipt template for a school.
     *
     * Priority:
     * 1. Use the school's configured fee_receipt_template_id if valid
     * 2. Auto-provision a default template and persist the association
     *
     * @param School $school
     * @return Certificate
     */
    public function resolveTemplate(School $school): Certificate
    {
        // 1. If a template ID is set, try to load it
        if ($school->fee_receipt_template_id) {
            $existing = Certificate::find($school->fee_receipt_template_id);
            if ($existing) {
                return $existing;
            }
            // Template row was deleted — fall through to auto-provision
            Log::warning("FeeReceiptFallback: Template ID {$school->fee_receipt_template_id} for school {$school->id} not found. Re-provisioning.");
        }

        // 2. Auto-provision a new default template for this school
        $template = Certificate::create([
            'name'      => 'Default Fee Receipt (Auto-Generated)',
            'content'   => $this->getDefaultTemplateHtml(),
            'type'      => 'fee_receipt',
            'school_id' => $school->id,
        ]);

        // 3. Persist the association so this only happens once
        $school->fee_receipt_template_id = $template->id;
        $school->saveQuietly();

        // 4. Also ensure receipt numbering config exists
        $this->ensureReceiptConfig($school);

        Log::info("FeeReceiptFallback: Auto-provisioned template #{$template->id} and receipt config for school #{$school->id} ({$school->name}).");

        return $template;
    }

    /**
     * Resolve the fee receipt template for the parent/student mobile app.
     *
     * Priority:
     * 1. Use the school's configured mobile_fee_receipt_template_id if valid
     * 2. Fall back to the standard (web) template via resolveTemplate()
     *
     * This lets schools pick a single-copy, phone-optimized layout for the app
     * without affecting the dual-copy template printed from the web panel.
     *
     * @param School $school
     * @return Certificate
     */
    public function resolveMobileTemplate(School $school): Certificate
    {
        if ($school->mobile_fee_receipt_template_id) {
            $existing = Certificate::find($school->mobile_fee_receipt_template_id);
            if ($existing) {
                return $existing;
            }
            Log::warning("FeeReceiptFallback: Mobile template ID {$school->mobile_fee_receipt_template_id} for school {$school->id} not found. Falling back to default.");
        }

        return $this->resolveTemplate($school);
    }

    /**
     * Ensure the school has a fee_receipt_config for sequential numbering.
     * If null, provision sensible defaults derived from the school name.
     *
     * @param School $school
     * @return void
     */
    public function ensureReceiptConfig(School $school): void
    {
        if (!empty($school->fee_receipt_config)) {
            return;
        }

        // Derive a prefix from the school's short_name or first 3 chars of name
        $prefix = strtoupper(
            $school->short_name
                ? substr(preg_replace('/[^A-Za-z0-9]/', '', $school->short_name), 0, 5)
                : substr(preg_replace('/[^A-Za-z0-9]/', '', $school->name), 0, 3)
        );

        $school->fee_receipt_config = [
            'prefix'          => $prefix,
            'include_session' => true,
            'session_format'  => 'short',
            'include_date'    => false,
            'date_format'     => 'MY',
            'separator'       => '-',
            'padding'         => 4,
            'next_number'     => 1,
        ];

        $school->saveQuietly();
    }

    /**
     * Built-in default receipt template: Professional Office/Student dual-copy layout.
     *
     * This is the same template used in the v2 migration — a clean, universally
     * applicable design that works for all school types.
     *
     * @return string
     */
    private function getDefaultTemplateHtml(): string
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
}
