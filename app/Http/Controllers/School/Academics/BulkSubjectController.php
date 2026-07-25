<?php

namespace App\Http\Controllers\School\Academics;

use App\Http\Controllers\Controller;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Str;

class BulkSubjectController extends Controller
{
    /**
     * Show the bulk upload form.
     */
    public function create()
    {
        return view('school.academics.subjects.bulk_upload');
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
        $expectedHeaders = ['name', 'subject code', 'type', 'elective group name'];
        $headerMap = [];

        // Map actual headers to our expected keys
        foreach ($header as $index => $colName) {
            $normalizedColName = strtolower(trim(str_replace('*', '', $colName)));
            if (in_array($normalizedColName, $expectedHeaders)) {
                $headerMap[$normalizedColName] = $index;
            }
        }

        // Ensure required headers exist
        if (!isset($headerMap['name']) || !isset($headerMap['type'])) {
            return back()->with('error', 'CSV is missing required columns. Ensure "Name" and "Type" exist.');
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
                $subjectCode = isset($headerMap['subject code']) && isset($row[$headerMap['subject code']]) ? trim($row[$headerMap['subject code']]) : null;
                $type = isset($headerMap['type']) && isset($row[$headerMap['type']]) ? strtolower(trim($row[$headerMap['type']])) : null;
                $electiveGroupName = isset($headerMap['elective group name']) && isset($row[$headerMap['elective group name']]) ? trim($row[$headerMap['elective group name']]) : null;

                // Validation: Name is required
                if (empty($name)) {
                    $errors[] = "Row {$rowNumber}: 'Name' is required.";
                    continue;
                }

                // Validation: Type is required and must be valid
                if (empty($type)) {
                    $errors[] = "Row {$rowNumber}: 'Type' is required.";
                    continue;
                }

                if (!in_array($type, ['compulsory', 'elective'])) {
                    $errors[] = "Row {$rowNumber}: Invalid 'Type' for subject '{$name}'. Must be 'compulsory' or 'elective'.";
                    continue;
                }

                // Validation: Elective group name required if type is elective
                if ($type === 'elective' && empty($electiveGroupName)) {
                    $errors[] = "Row {$rowNumber}: 'Elective Group Name' is required for elective subject '{$name}'.";
                    continue;
                }

                // Create the subject record
                Subject::create([
                    'name' => $name,
                    'subject_code' => $subjectCode,
                    'type' => $type,
                    'elective_group_name' => $type === 'elective' ? $electiveGroupName : null,
                ]);

                $successCount++;
            }

            // If there are errors, rollback so the user can fix the CSV and try again
            if (count($errors) > 0) {
                DB::rollBack();
                return back()->with('import_errors', $errors)->with('error', 'Import failed due to data errors. No subjects were imported.');
            }

            DB::commit();
            fclose($handle);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Subject Bulk Import Failed: ' . $e->getMessage());
            return back()->with('error', 'An unexpected error occurred during import. Please check logs.');
        }

        return redirect()->route('school.subjects.index')->with('success', "Successfully imported {$successCount} subject(s).");
    }

    /**
     * Download the CSV template for bulk upload.
     */
    public function downloadTemplate()
    {
        $headers = [
            'Content-type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="subject_bulk_upload_template.csv"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $columns = ['Name*', 'Subject Code', 'Type*', 'Elective Group Name'];

        $callback = function () use ($columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            // Helpful example rows
            fputcsv($file, ['Mathematics', 'MATH101', 'compulsory', '']);
            fputcsv($file, ['Physics', 'PHY201', 'elective', 'Science Stream']);

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Export all subjects and download them as a CSV.
     */
    public function exportSubjects()
    {
        $subjects = Subject::orderBy('id', 'asc')->get();

        $headers = [
            'Content-type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="subjects_export_' . date('Y_m_d_His') . '.csv"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $columns = ['ID', 'Name', 'Subject Code', 'Type', 'Elective Group Name', 'Created At'];

        $callback = function () use ($subjects, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            foreach ($subjects as $subject) {
                fputcsv($file, [
                    $subject->id,
                    $subject->name,
                    $subject->subject_code,
                    ucfirst($subject->type),
                    $subject->elective_group_name ?? '-',
                    $subject->created_at->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
