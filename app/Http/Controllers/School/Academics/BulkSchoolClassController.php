<?php

namespace App\Http\Controllers\School\Academics;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Staff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BulkSchoolClassController extends Controller
{
    /**
     * Show the bulk upload form.
     */
    public function create()
    {
        return view('school.academics.classes.bulk_upload');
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
        $expectedHeaders = ['name', 'coordinator email'];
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

        // Resolved ONCE and then incremented locally, rather than per row: a
        // MAX() per imported row would be a query per row for no benefit.
        // NULL means this school is still on the name heuristic and must stay on
        // it — imported classes then sort by name like every other class does.
        $nextSortOrder = SchoolClass::nextSortOrder((int) Auth::user()->school_id);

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
                $coordinatorEmail = isset($headerMap['coordinator email']) && isset($row[$headerMap['coordinator email']]) ? trim($row[$headerMap['coordinator email']]) : null;

                // Validation: Name is required
                if (empty($name)) {
                    $errors[] = "Row {$rowNumber}: 'Name' is required.";
                    continue;
                }

                // Check for duplicate class names (optional, but good practice)
                $existingClass = SchoolClass::where('name', $name)->first();
                if ($existingClass) {
                    $errors[] = "Row {$rowNumber}: Class '{$name}' already exists in the system.";
                    continue;
                }

                $coordinatorId = null;

                // If coordinator email is provided, try to find the staff member
                if (!empty($coordinatorEmail)) {
                    $staff = Staff::whereHas('user', function ($query) use ($coordinatorEmail) {
                        $query->where('email', $coordinatorEmail);
                    })->first();

                    if ($staff) {
                        $coordinatorId = $staff->id;
                    } else {
                        $errors[] = "Row {$rowNumber}: No staff member found with email '{$coordinatorEmail}'.";
                        continue;
                    }
                }

                // Create the class record
                SchoolClass::create([
                    'name' => $name,
                    'coordinator_id' => $coordinatorId,
                    'sort_order' => $nextSortOrder,
                ]);

                if ($nextSortOrder !== null) {
                    $nextSortOrder++;
                }

                $successCount++;
            }

            // If there are errors, rollback so the user can fix the CSV and try again
            if (count($errors) > 0) {
                DB::rollBack();
                return back()->with('import_errors', $errors)->with('error', 'Import failed due to data errors. No classes were imported.');
            }

            DB::commit();
            fclose($handle);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Class Bulk Import Failed: ' . $e->getMessage());
            return back()->with('error', 'An unexpected error occurred during import. Please check logs.');
        }

        return redirect()->route('school.classes.index')->with('success', "Successfully imported {$successCount} class(es).");
    }

    /**
     * Download the CSV template for bulk upload.
     */
    public function downloadTemplate()
    {
        $headers = [
            'Content-type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="class_bulk_upload_template.csv"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $columns = ['Name*', 'Coordinator Email'];

        $callback = function () use ($columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            // Helpful example rows
            fputcsv($file, ['Class 1', '']);
            fputcsv($file, ['Class 2', 'teacher@example.com']);

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Export all classes and download them as a CSV.
     */
    public function exportClasses()
    {
        // Eager load the coordinator and user to avoid N+1 queries during export
        $classes = SchoolClass::with('coordinator.user')->orderBy('id', 'asc')->get();

        $headers = [
            'Content-type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="classes_export_' . date('Y_m_d_His') . '.csv"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $columns = ['ID', 'Name', 'Coordinator Name', 'Coordinator Email', 'Created At'];

        $callback = function () use ($classes, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            foreach ($classes as $schoolClass) {
                fputcsv($file, [
                    $schoolClass->id,
                    $schoolClass->name,
                    $schoolClass->coordinator ? $schoolClass->coordinator->user->name : '-',
                    $schoolClass->coordinator ? $schoolClass->coordinator->user->email : '-',
                    $schoolClass->created_at->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
