<?php

declare(strict_types=1);

namespace App\Services\Fees;

use App\Models\FeeDeposit;
use App\Models\School;
use App\Services\FeeReceiptFallbackService;
use App\Traits\HandlesPdfAssets;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * Renders a fee-deposit receipt to a PDF binary using the school's configured
 * receipt template (auto-provisioned via FeeReceiptFallbackService if absent).
 *
 * Uses DomPDF directly (portrait A4) so it runs reliably on any host without a
 * headless-Chrome dependency — suitable for synchronous mobile-API downloads.
 * This mirrors the DomPDF fallback path already used by the school-side
 * FeeReceiptController::download().
 */
class FeeReceiptPdfService
{
    use HandlesPdfAssets;

    /** Returns the receipt PDF as a binary string. */
    public function portraitPdf(FeeDeposit $feeDeposit, School $school): string
    {
        $feeDeposit->loadMissing([
            'studentFee.student.currentSession',
            'studentFee.feeGroup.feeTypes',
            'items.studentFeeItem.feeType',
        ]);

        $template = app(FeeReceiptFallbackService::class)->resolveMobileTemplate($school);

        // Same placeholder engine + sanitization the school receipt uses.
        $receiptHtml = $feeDeposit->replacePlaceholders($template->content);
        $receiptHtml = str_replace(['✂️', '✂', '─'], ['', '', '-'], $receiptHtml);

        // DomPDF (used here instead of headless Chrome) maps Arial/Segoe UI to
        // its Helvetica core font, which has no glyph for ₹ and other Unicode
        // currency symbols — they render as blank boxes. Force every font-family
        // declaration to DejaVu Sans, which DomPDF bundles and which DOES include
        // the rupee sign and full Latin/Unicode coverage.
        $receiptHtml = preg_replace(
            '/font-family\s*:\s*[^;"\']*/i',
            "font-family: 'DejaVu Sans', sans-serif",
            $receiptHtml
        );
        $receiptHtml = preg_replace(
            '/(<div[^>]*>[^<]*Fold\s*\/\s*Tear\s*Here[^<]*<\/div>)/is',
            '<div class="receipt-divider" style="text-align:center;margin:4px 0;font-size:8px;color:#999;">----------------- Fold / Tear Here -----------------</div>',
            $receiptHtml
        );
        $receiptHtml = $this->convertImagesToBase64($receiptHtml);

        $html = $this->wrapPortrait($receiptHtml, $feeDeposit->receipt_no);

        return Pdf::loadHTML($html)
            ->setPaper('a4', 'portrait')
            ->setOption('isRemoteEnabled', true)
            ->setOption('defaultFont', 'DejaVu Sans')
            ->output();
    }

    private function wrapPortrait(string $receiptHtml, ?string $receiptNo): string
    {
        return '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Fee Receipt #' . e($receiptNo) . '</title>
    <style>
        * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; box-sizing: border-box; }
        @page { size: A4 portrait; margin: 5mm 8mm; }
        body { margin: 0; padding: 5px; background: #fff; font-family: \'DejaVu Sans\', sans-serif; color: #1a1a1a; font-size: 11px; line-height: 1.4; }
        .document-container { box-shadow: none !important; border: none !important; margin: 0 !important; padding: 0 !important; width: 100% !important; display: block !important; }
        .document-container > * { width: 100% !important; margin: 4px 0 !important; page-break-inside: avoid !important; }
        .document-container table { margin-bottom: 4px !important; }
        .document-container th, .document-container td { padding: 2px 4px !important; font-size: 9.5px !important; }
        .document-container h1, .document-container h2, .document-container h3, .document-container h4 { font-size: 14px !important; margin: 2px 0 !important; }
        .document-container img { max-height: 40px !important; width: auto !important; }
        table, th, td { border-color: #000 !important; }
        .receipt-divider { margin: 4px 0 !important; font-size: 8px !important; }
    </style>
</head>
<body>
    <div class="document-container">
        ' . $receiptHtml . '
    </div>
</body>
</html>';
    }
}
