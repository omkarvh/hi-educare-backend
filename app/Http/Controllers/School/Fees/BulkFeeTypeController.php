<?php

namespace App\Http\Controllers\School\Fees;

use App\Http\Controllers\Controller;
use App\Models\FeeType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BulkFeeTypeController extends Controller
{
    /**
     * Show the bulk upload form.
     */
    public function create()
    {
        return view('school.fees.fee-types.bulk_upload');
    }

    /**
     * Process the uploaded CSV file.
     */
    public function store(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:5120', // Max 5MB
        ]);

        $file = $request->file('csv_file');
        $filePath = $file->getRealPath();

        // Open and read the file
        $handle = fopen($filePath, 'r');
        $header = fgetcsv($handle);

        if (!$header) {
            return back()->with('error', 'The uploaded file is empty or invalid.');
        }

        // Expected Headers (case-insensitive for robustness)
        $expectedHeaders = ['name', 'fee code', 'description'];
        $headerMap = [];

        // Map actual headers to our expected keys
        foreach ($header as $index => $colName) {
            $normalizedColName = strtolower(trim(str_replace('*', '', $colName)));
            if (in_array($normalizedColName, $expectedHeaders)) {
                $headerMap[$normalizedColName] = $index;
            }
        }

        // Ensure required headers exist
        if (!isset($headerMap['name'])) {
            return back()->with('error', 'CSV is missing required columns. Ensure "Name" exists.');
        }

        $rowNumber = 1; // Header is row 1
        $successCount = 0;
        $errors = [];

        DB::beginTransaction();

        try {
            while (($row = fgetcsv($handle, 1000, ',')) !== false) {
                $rowNumber++;

                // Skip empty lines safely
                if (empty(array_filter($row))) {
                    continue;
                }

                // Extract values using the dynamically mapped header indices
                $name = isset($headerMap['name']) && isset($row[$headerMap['name']]) ? trim($row[$headerMap['name']]) : null;
                $feeCode = isset($headerMap['fee code']) && isset($row[$headerMap['fee code']]) ? trim($row[$headerMap['fee code']]) : null;
                $description = isset($headerMap['description']) && isset($row[$headerMap['description']]) ? trim($row[$headerMap['description']]) : null;

                // Validation: Name is required
                if (empty($name)) {
                    $errors[] = "Row {$rowNumber}: 'Name' is required.";
                    continue;
                }

                // Check for duplicate fee type names
                $existingFeeType = FeeType::where('name', $name)->first();
                if ($existingFeeType) {
                    $errors[] = "Row {$rowNumber}: Fee Type '{$name}' already exists in the system.";
                    continue;
                }

                // Create the fee type record
                FeeType::create([
                    'name' => $name,
                    'fee_code' => $feeCode,
                    'description' => $description,
                ]);

                $successCount++;
            }

            // If there are errors, rollback so the user can fix the CSV and try again
            if (count($errors) > 0) {
                DB::rollBack();
                return back()->with('import_errors', $errors)->with('error', 'Import failed due to data errors. No fee types were imported.');
            }

            DB::commit();
            fclose($handle);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Fee Type Bulk Import Failed: ' . $e->getMessage());
            return back()->with('error', 'An unexpected error occurred during import. Please check logs.');
        }

        return redirect()->route('school.fee-types.index')->with('success', "Successfully imported {$successCount} fee type(s).");
    }

    /**
     * Download the CSV template for bulk upload.
     */
    public function downloadTemplate()
    {
        $headers = [
            'Content-type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="fee_types_bulk_upload_template.csv"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $columns = ['Name*', 'Fee Code', 'Description'];

        $callback = function () use ($columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            // Helpful example rows
            fputcsv($file, ['Library Fee', 'LF-01', 'Annual library membership fee']);
            fputcsv($file, ['Transport Fee', 'TF-01', '']);

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Export all fee types and download them as a CSV.
     */
    public function exportFeeTypes()
    {
        $feeTypes = FeeType::orderBy('id', 'asc')->get();

        $headers = [
            'Content-type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="fee_types_export_' . date('Y_m_d_His') . '.csv"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $columns = ['ID', 'Name', 'Fee Code', 'Description', 'Created At'];

        $callback = function () use ($feeTypes, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            foreach ($feeTypes as $feeType) {
                fputcsv($file, [
                    $feeType->id,
                    $feeType->name,
                    $feeType->fee_code ?? '-',
                    $feeType->description ?? '-',
                    $feeType->created_at->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
