<?php

namespace App\Http\Controllers\School\Fees;

use App\Http\Controllers\Controller;
use App\Models\FeeDeposit;
use App\Services\FeeReceiptFallbackService;
use App\Services\Pdf\PdfRenderer;
use App\Traits\HandlesPdfAssets;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class FeeReceiptController extends Controller
{
    use HandlesPdfAssets;

    /**
     * Display a fee receipt using the school's chosen template.
     *
     * If the school has not configured a receipt template, the fallback service
     * will auto-provision one (and set up receipt numbering config) so that
     * receipts always render without requiring manual setup.
     *
     * @param int $id  The FeeDeposit ID.
     * @return \Illuminate\View\View
     */
    public function show(int $id): \Illuminate\View\View
    {
        // School-scoped lookup: prevent cross-school receipt access
        $feeDeposit = FeeDeposit::with(['studentFee.student.currentSession', 'studentFee.feeGroup.feeTypes', 'items.studentFeeItem.feeType'])
            ->where('school_id', Auth::user()->school_id)->findOrFail($id);
        $school = Auth::user()->school;

        // 1. Resolve template — auto-provisions if missing or deleted
        $fallbackService = app(FeeReceiptFallbackService::class);
        $template = $fallbackService->resolveTemplate($school);

        // 2. Use the placeholder engine from the FeeDeposit model to generate the final HTML.
        $receiptHtml = $feeDeposit->replacePlaceholders($template->content);

        // Sanitize Unicode characters that break in PDF/print engines (rendering as ?)
        $receiptHtml = str_replace(
            ['✂️', '✂', '─'],
            ['', '', '-'],
            $receiptHtml
        );

        // Add a class to the divider line for print control
        $receiptHtml = preg_replace(
            '/(<div[^>]*>[^<]*Fold\s*\/\s*Tear\s*Here[^<]*<\/div>)/is',
            '<div class="receipt-divider" style="text-align: center; margin: 8px 0; font-size: 10px; color: #999;">----------------- Fold / Tear Here -----------------</div>',
            $receiptHtml
        );

        // 3. Render the universal document view with the generated HTML.
        return view('school.certificates.generate.show-document', [
            'documentHtml' => $receiptHtml,
            'title' => 'Fee Receipt #' . $feeDeposit->receipt_no,
            'feeDeposit' => $feeDeposit,
        ]);
    }

    /**
     * Download a fee receipt as a PDF using the browser engine, with DomPDF fallback.
     *
     * @param \Illuminate\Http\Request $request
     * @param int $id  The FeeDeposit ID.
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function download(Request $request, int $id): Response
    {
        // School-scoped lookup: prevent cross-school receipt access
        $feeDeposit = FeeDeposit::with(['studentFee.student.currentSession', 'studentFee.feeGroup.feeTypes', 'items.studentFeeItem.feeType'])
            ->where('school_id', Auth::user()->school_id)->findOrFail($id);
        $school = Auth::user()->school;

        $mode = $request->query('mode', 'portrait');
        $isLandscape = $mode === 'landscape';

        // Resolve template
        if ($isLandscape) {
            $templateContent = $this->getLandscapeTemplate();
        } else {
            $fallbackService = app(FeeReceiptFallbackService::class);
            $template = $fallbackService->resolveTemplate($school);
            $templateContent = $template->content;
        }

        // Generate HTML and convert images to base64
        $receiptHtml = $feeDeposit->replacePlaceholders($templateContent);
        
        // Sanitize Unicode characters that break in PDF/print engines (rendering as ?)
        $receiptHtml = str_replace(
            ['✂️', '✂', '─'],
            ['', '', '-'],
            $receiptHtml
        );

        // Add a class to the divider line for print control
        $receiptHtml = preg_replace(
            '/(<div[^>]*>[^<]*Fold\s*\/\s*Tear\s*Here[^<]*<\/div>)/is',
            '<div class="receipt-divider" style="text-align: center; margin: 8px 0; font-size: 10px; color: #999;">----------------- Fold / Tear Here -----------------</div>',
            $receiptHtml
        );

        $receiptHtml = $this->convertImagesToBase64($receiptHtml);

        $mode = $request->query('mode', 'portrait');
        $isLandscape = $mode === 'landscape';
        $pdfHtml = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Fee Receipt #' . $feeDeposit->receipt_no . '</title>
    <style>
        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            color-adjust: exact !important;
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 5px;
            background: white;
            font-family: Arial, sans-serif;
            color: #1a1a1a;
            font-size: 11px;
            line-height: 1.4;
        }
        .document-container {
            box-shadow: none !important;
            border: none !important;
            margin: 0 !important;
            padding: 0 !important;
            max-width: 100% !important;
            width: 100% !important;
        }
        
        /* Make receipt styles compact to fit on a single page / side-by-side */
        .document-container > * {
            padding: 10px 15px !important;
            margin-top: 5px !important;
            margin-bottom: 5px !important;
            box-sizing: border-box !important;
        }
        .document-container table {
            margin-bottom: 6px !important;
        }
        .document-container th, 
        .document-container td {
            padding: 3px 5px !important;
            font-size: 10.5px !important;
        }
        .document-container h1, 
        .document-container h2, 
        .document-container h3, 
        .document-container h4,
        .document-container .h1,
        .document-container .h2,
        .document-container .h3,
        .document-container .h4 {
            margin: 2px 0 !important;
            font-size: 16px !important;
        }
        .document-container img {
            max-height: 40px !important;
            width: auto !important;
        }
        
        table, th, td {
            border-color: #000 !important;
        }
        div[style*="border"] {
            border-color: #333 !important;
        }
    </style>';

        if ($isLandscape) {
            $pdfHtml .= '
    <style>
        @page { size: A4 landscape; margin: 5mm; }
        .receipt-divider {
            display: none !important;
        }
        .document-container {
            width: 100% !important;
            max-width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
            display: block !important;
        }
        .document-container > .layout-table {
            padding: 0 !important;
            margin: 0 !important;
            width: 100% !important;
            box-sizing: border-box !important;
            border-spacing: 0 !important;
        }
    </style>';
        } else {
            $pdfHtml .= '
    <style>
        @page { size: A4 portrait; margin: 5mm 8mm; }
        .document-container {
            display: block !important;
            width: 100% !important;
        }
        .document-container > * {
            width: 100% !important;
            margin-bottom: 5px !important;
            margin-top: 5px !important;
            page-break-inside: avoid !important;
        }
        .document-container > div {
            padding: 8px 12px !important;
            margin-top: 4px !important;
            margin-bottom: 4px !important;
            font-size: 9.5px !important;
        }
        .document-container div[style*="padding: 20px 24px"],
        .document-container div[style*="padding: 16px 20px"] {
            padding: 8px 12px !important;
        }
        .document-container table {
            margin-bottom: 4px !important;
        }
        .document-container th, 
        .document-container td {
            padding: 2px 4px !important;
            font-size: 9px !important;
        }
        .document-container td[style*="font-size: 12px"],
        .document-container td[style*="font-size: 13px"],
        .document-container td[style*="font-size: 11px"] {
            font-size: 9px !important;
        }
        .document-container h1, 
        .document-container h2, 
        .document-container h3, 
        .document-container h4,
        .document-container div[style*="font-size: 20px"],
        .document-container div[style*="font-size: 18px"] {
            font-size: 13px !important;
            margin: 1px 0 !important;
        }
        .document-container div[style*="font-size: 13px"] {
            font-size: 10px !important;
            padding: 2px 0 !important;
            margin-bottom: 4px !important;
        }
        .document-container table[style*="font-size: 11px"] {
            font-size: 9px !important;
            margin-bottom: 5px !important;
        }
        .document-container table[style*="font-size: 11px"] td {
            padding: 1px 0 !important;
            font-size: 9px !important;
        }
        .document-container img {
            max-height: 35px !important;
            height: 35px !important;
            width: auto !important;
        }
        .receipt-divider {
            margin: 4px 0 !important;
            font-size: 8px !important;
        }
        .document-container div[style*="margin-bottom: 25px"] { margin-bottom: 4px !important; }
        .document-container div[style*="margin-top: 25px"] { margin-top: 4px !important; }
        .document-container div[style*="margin-bottom: 20px"] { margin-bottom: 4px !important; }
        .document-container div[style*="margin-top: 20px"] { margin-top: 4px !important; }
        .document-container div[style*="border-top"][style*="margin-bottom: 12px"] { margin-bottom: 4px !important; }
        .document-container table[style*="margin-top: 14px"] { margin-top: 4px !important; }
    </style>';
        }

        $pdfHtml .= '
</head>
<body>
    <div class="document-container">
        ' . $receiptHtml . '
    </div>
</body>
</html>';

        // Receipt numbers are school-configurable and often contain '/'
        // (e.g. FEE/2026-27/0001) — slashes are illegal in download filenames
        // and make DomPDF's download() throw, killing the fallback entirely.
        $safeReceiptNo = preg_replace('/[\/\\\\:*?"<>|]+/', '-', (string) $feeDeposit->receipt_no);
        $filename = 'Fee_Receipt_' . $safeReceiptNo . '.pdf';

        // 1. Try the Chrome-backed renderer
        try {
            $pdfContent = app(PdfRenderer::class)->pdf($pdfHtml, [
                'landscape' => $isLandscape,
            ]);

            return response($pdfContent)
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'attachment; filename="' . $filename . '"')
                // The DomPDF fallback is silent by design — this names the
                // engine that actually produced the file.
                ->header('X-Pdf-Engine', app(PdfRenderer::class)->name());

        } catch (\Throwable $e) {
            Log::warning('Chrome PDF generation failed for Fee Receipt. Falling back to DomPDF. Error: ' . $e->getMessage());

            // 2. Fallback to Barryvdh DomPDF
            try {
                $dompdfHtml = str_replace('<body>', '<body class="dompdf-layout">', $pdfHtml);

                $pdf = Pdf::loadHTML($dompdfHtml)
                    ->setPaper('a4', $isLandscape ? 'landscape' : 'portrait');

                return $pdf->download($filename, ['X-Pdf-Engine' => 'dompdf-fallback']);
            } catch (\Exception $dompdfException) {
                Log::error('DomPDF fallback generation failed for Fee Receipt. Error: ' . $dompdfException->getMessage());
                return back()->with('error', 'Failed to generate PDF download. Details: ' . $dompdfException->getMessage());
            }
        }
    }

    /**
     * Get the dedicated landscape (double receipt) layout template content.
     *
     * @return string
     */
    private function getLandscapeTemplate(): string
    {
        return '<table class="layout-table" cellpadding="0" cellspacing="0" border="0" style="width: 100%; table-layout: fixed;">
    <tr>
        <td valign="top" style="width: 48%;">
            <!-- ═══════════════════════════════════════════════════════════ -->
            <!-- PARENT COPY -->
            <!-- ═══════════════════════════════════════════════════════════ -->
            <div style="padding: 10px 12px; border: 1px solid #666; position: relative;">

                <!-- Copy Badge -->
                <div style="position: absolute; top: 6px; right: 8px; font-size: 9px; font-weight: 700; font-style: italic; color: #555;">Parent Copy</div>

                <!-- ─── Header: School Identity ─── -->
                <table style="width: 100%; margin-bottom: 6px;">
                    <tbody><tr>
                        <td style="width: 70px; vertical-align: top;"><img src="[school_logo_url]" style="height: 50px; width: auto;" alt="Logo"></td>
                        <td style="text-align: center; vertical-align: middle;">
                            <div style="font-size: 16px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #1a1a1a; margin: 0;">[school_name]</div>
                            <div style="font-size: 9px; color: #555; margin-top: 2px;">[school_address]</div>
                            <div style="font-size: 8px; color: #555;">Ph. No : [school_phone]</div>
                            <div style="font-size: 8px; color: #555;">Email : [school_email] &nbsp; Website : [school_website]</div>
                        </td>
                        <td style="width: 70px; text-align: right; vertical-align: top;"><br></td>
                    </tr></tbody>
                </table>

                <!-- Receipt Title Bar -->
                <div style="text-align: center; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; border-top: 2px solid #333; border-bottom: 1px solid #333; padding: 3px 0; margin-bottom: 8px;">Fee Receipt</div>

                <!-- ─── Receipt & Student Info (2-column colon-style) ─── -->
                <table style="width: 100%; font-size: 10px; margin-bottom: 8px; border-collapse: collapse;">
                    <tbody>
                        <tr>
                            <td style="width: 18%; padding: 1px 0; font-weight: 600;">Receipt No.</td>
                            <td style="width: 32%; padding: 1px 0;">: [receipt_no]</td>
                            <td style="width: 18%; padding: 1px 0; font-weight: 600;">Date</td>
                            <td style="width: 32%; padding: 1px 0;">: [payment_date_short]</td>
                        </tr>
                        <tr>
                            <td style="padding: 1px 0; font-weight: 600;">Name of the Student</td>
                            <td style="padding: 1px 0;">: [student_name]</td>
                            <td style="padding: 1px 0; font-weight: 600;">Class &amp; Section</td>
                            <td style="padding: 1px 0;">: [class_section]</td>
                        </tr>
                        <tr>
                            <td style="padding: 1px 0; font-weight: 600;">Father\'s Name</td>
                            <td style="padding: 1px 0;">: [father_name]</td>
                            <td style="padding: 1px 0; font-weight: 600;">Mother\'s Name</td>
                            <td style="padding: 1px 0;">: [mother_name]</td>
                        </tr>
                        <tr>
                            <td style="padding: 1px 0; font-weight: 600;">Mode of Payment</td>
                            <td style="padding: 1px 0;">: [payment_mode]</td>
                            <td style="padding: 1px 0; font-weight: 600;">Admission No.</td>
                            <td style="padding: 1px 0;">: [admission_no]</td>
                        </tr>
                        <tr>
                            <td style="padding: 1px 0; font-weight: 600;">Mobile No.</td>
                            <td style="padding: 1px 0;">: [mobile_no]</td>
                            <td style="padding: 1px 0; font-weight: 600;">Registration No.</td>
                            <td style="padding: 1px 0;">: [registration_no]</td>
                        </tr>
                    </tbody>
                </table>

                <!-- ─── Fee Breakdown Table (DPS Grouped Style) ─── -->
                [fee_breakdown_grouped_table]

                <!-- ─── Cheque / Transaction Details ─── -->
                <table style="width: 100%; font-size: 9px; margin-top: 6px; border-collapse: collapse;">
                    <tbody><tr>
                        <td style="width: 33%; padding: 2px 0; font-weight: 600;">Cheque No. : <span style="font-weight:400;">[cheque_no]</span></td>
                        <td style="width: 33%; padding: 2px 0; font-weight: 600;">Date : <span style="font-weight:400;">[payment_date_short]</span></td>
                        <td style="width: 33%; padding: 2px 0; font-weight: 600;">Bank : <span style="font-weight:400;">[transaction_bank_name]</span></td>
                    </tr></tbody>
                </table>

                <!-- ─── Terms & Conditions ─── -->
                [receipt_terms]

                <!-- ─── Footer: Mode + Timestamp ─── -->
                <div style="text-align: right; margin-top: 8px; font-size: 9px; font-weight: 600;">
                    [payment_mode]
                </div>
                <div style="text-align: right; font-size: 8px; color: #666;">
                    [payment_datetime]
                </div>
            </div>
        </td>
        
        <!-- Vertical dashed separator -->
        <td style="width: 4%; border-left: 1px dashed #aaa !important; border-right: none !important; border-top: none !important; border-bottom: none !important; padding: 0 !important;">
            &nbsp;
        </td>
        
        <td valign="top" style="width: 48%;">
            <!-- ═══════════════════════════════════════════════════════════ -->
            <!-- OFFICE COPY -->
            <!-- ═══════════════════════════════════════════════════════════ -->
            <div style="padding: 10px 12px; border: 1px solid #666; position: relative;">

                <!-- Copy Badge -->
                <div style="position: absolute; top: 6px; right: 8px; font-size: 9px; font-weight: 700; font-style: italic; color: #555;">Office Copy</div>

                <!-- ─── Header: School Identity ─── -->
                <table style="width: 100%; margin-bottom: 6px;">
                    <tbody><tr>
                        <td style="width: 70px; vertical-align: top;"><img src="[school_logo_url]" style="height: 50px; width: auto;" alt="Logo"></td>
                        <td style="text-align: center; vertical-align: middle;">
                            <div style="font-size: 16px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #1a1a1a; margin: 0;">[school_name]</div>
                            <div style="font-size: 9px; color: #555; margin-top: 2px;">[school_address]</div>
                            <div style="font-size: 8px; color: #555;">Ph. No : [school_phone]</div>
                            <div style="font-size: 8px; color: #555;">Email : [school_email] &nbsp; Website : [school_website]</div>
                        </td>
                        <td style="width: 70px; text-align: right; vertical-align: top;"><br></td>
                    </tr></tbody>
                </table>

                <!-- Receipt Title Bar -->
                <div style="text-align: center; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; border-top: 2px solid #333; border-bottom: 1px solid #333; padding: 3px 0; margin-bottom: 8px;">Fee Receipt</div>

                <!-- ─── Receipt & Student Info (2-column colon-style) ─── -->
                <table style="width: 100%; font-size: 10px; margin-bottom: 8px; border-collapse: collapse;">
                    <tbody>
                        <tr>
                            <td style="width: 18%; padding: 1px 0; font-weight: 600;">Receipt No.</td>
                            <td style="width: 32%; padding: 1px 0;">: [receipt_no]</td>
                            <td style="width: 18%; padding: 1px 0; font-weight: 600;">Date</td>
                            <td style="width: 32%; padding: 1px 0;">: [payment_date_short]</td>
                        </tr>
                        <tr>
                            <td style="padding: 1px 0; font-weight: 600;">Name of the Student</td>
                            <td style="padding: 1px 0;">: [student_name]</td>
                            <td style="padding: 1px 0; font-weight: 600;">Class &amp; Section</td>
                            <td style="padding: 1px 0;">: [class_section]</td>
                        </tr>
                        <tr>
                            <td style="padding: 1px 0; font-weight: 600;">Father\'s Name</td>
                            <td style="padding: 1px 0;">: [father_name]</td>
                            <td style="padding: 1px 0; font-weight: 600;">Mother\'s Name</td>
                            <td style="padding: 1px 0;">: [mother_name]</td>
                        </tr>
                        <tr>
                            <td style="padding: 1px 0; font-weight: 600;">Mode of Payment</td>
                            <td style="padding: 1px 0;">: [payment_mode]</td>
                            <td style="padding: 1px 0; font-weight: 600;">Admission No.</td>
                            <td style="padding: 1px 0;">: [admission_no]</td>
                        </tr>
                        <tr>
                            <td style="padding: 1px 0; font-weight: 600;">Mobile No.</td>
                            <td style="padding: 1px 0;">: [mobile_no]</td>
                            <td style="padding: 1px 0; font-weight: 600;">Registration No.</td>
                            <td style="padding: 1px 0;">: [registration_no]</td>
                        </tr>
                    </tbody>
                </table>

                <!-- ─── Fee Breakdown Table (DPS Grouped Style) ─── -->
                [fee_breakdown_grouped_table]

                <!-- ─── Cheque / Transaction Details ─── -->
                <table style="width: 100%; font-size: 9px; margin-top: 6px; border-collapse: collapse;">
                    <tbody><tr>
                        <td style="width: 33%; padding: 2px 0; font-weight: 600;">Cheque No. : <span style="font-weight:400;">[cheque_no]</span></td>
                        <td style="width: 33%; padding: 2px 0; font-weight: 600;">Date : <span style="font-weight:400;">[payment_date_short]</span></td>
                        <td style="width: 33%; padding: 2px 0; font-weight: 600;">Bank : <span style="font-weight:400;">[transaction_bank_name]</span></td>
                    </tr></tbody>
                </table>

                <!-- ─── Terms & Conditions ─── -->
                [receipt_terms]

                <!-- ─── Footer: Mode + Timestamp ─── -->
                <div style="text-align: right; margin-top: 8px; font-size: 9px; font-weight: 600;">
                    [payment_mode]
                </div>
                <div style="text-align: right; font-size: 8px; color: #666;">
                    [payment_datetime]
                </div>
            </div>
        </td>
    </tr>
</table>';
    }
}
