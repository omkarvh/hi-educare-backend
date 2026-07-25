<?php

declare(strict_types=1);

namespace App\Apps\Tools\ExportHub\Services;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * SpreadsheetWriter — turns a header row + a row generator into a
 * downloadable CSV (streamed) or XLSX (phpoffice/phpspreadsheet).
 *
 * Every cell is written as an explicit string so Excel never mangles
 * phone numbers, Aadhaar digits, or leading-zero admission numbers.
 * $onFinish receives the final row count (used for the export log).
 */
class SpreadsheetWriter
{
    /**
     * @param iterable<array<int, string>> $rows
     */
    public function streamCsv(string $filename, array $headers, iterable $rows, ?callable $onFinish = null): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows, $onFinish) {
            $out = fopen('php://output', 'w');

            // UTF-8 BOM so Excel opens Hindi/regional names correctly.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);

            $count = 0;
            foreach ($rows as $row) {
                fputcsv($out, $row);
                $count++;
            }

            fclose($out);

            if ($onFinish !== null) {
                $onFinish($count);
            }
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param iterable<array<int, string>> $rows
     */
    public function streamXlsx(string $filename, string $sheetTitle, array $headers, iterable $rows, ?callable $onFinish = null): StreamedResponse
    {
        return response()->streamDownload(function () use ($sheetTitle, $headers, $rows, $onFinish) {
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle(mb_substr($sheetTitle, 0, 31));

            foreach ($headers as $i => $label) {
                $sheet->setCellValue([$i + 1, 1], $label);
            }

            $headerRange = 'A1:' . $sheet->getCell([count($headers), 1])->getColumn() . '1';
            $sheet->getStyle($headerRange)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
            $sheet->getStyle($headerRange)->getFill()->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setRGB('4F46E5');
            $sheet->freezePane('A2');

            $count = 0;
            $rowIndex = 2;
            foreach ($rows as $row) {
                foreach ($row as $col => $value) {
                    $sheet->setCellValueExplicit([$col + 1, $rowIndex], $value, DataType::TYPE_STRING);
                }
                $rowIndex++;
                $count++;
            }

            foreach (range(1, count($headers)) as $col) {
                $sheet->getColumnDimensionByColumn($col)->setAutoSize(true);
            }

            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();

            if ($onFinish !== null) {
                $onFinish($count);
            }
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
