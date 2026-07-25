<?php

namespace App\Http\Controllers\School\Student;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\FeeGroup;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentCategory;
use App\Models\StudentSession;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Models\ImportTask;
use App\Jobs\ProcessStudentImport;
use Illuminate\Support\Facades\Storage;

class BulkStudentController extends Controller
{
    /** CSV columns in the exact order expected by the template */
    private const TEMPLATE_HEADERS = [
        // === REQUIRED FIELDS ===
        'admission_no',
        'roll_no',
        'admission_date',
        'first_name',
        'gender',
        'date_of_birth',
        'class_name',
        'section_name',
        'middle_name',
        'last_name',

        // === PARENT / GUARDIAN ===
        'father_name',
        'father_middle_name',
        'father_phone',
        'father_occupation',
        'father_qualification',
        'father_annual_income',
        'father_aadhaar',
        'mother_name',
        'mother_middle_name',
        'mother_phone',
        'mother_occupation',
        'mother_qualification',
        'mother_aadhaar',
        'parent_email',

        // === STUDENT PERSONAL ===
        'student_phone',
        'student_email',
        'mother_tongue',
        'place_of_birth',
        'nationality',
        'blood_group',
        'religion',
        'caste',
        'sub_caste',
        'is_bpl',
        'is_rte',
        'national_id_number',
        'pen_number',
        'category_name',

        // === ADDRESS ===
        'current_address',
        'permanent_address',

        // === HEALTH & PHYSICAL ===
        'height',
        'weight',
        'medical_history',

        // === BANK ===
        'bank_name',
        'bank_account_no',
        'ifsc_code',

        // === MISCELLANEOUS ===
        'biometric_id',
        'emergency_contact_name',
        'emergency_contact_phone',
        'previous_school_details',
    ];

    // -------------------------------------------------------------------------
    // SHOW UPLOAD FORM
    // -------------------------------------------------------------------------

    public function create()
    {
        $school = Auth::user()->school;
        $plan   = $school->plan;

        $currentStudentCount = Student::where('school_id', $school->id)
            ->where('status', 'active')
            ->count();

        $limitReached = $plan && $currentStudentCount >= $plan->max_students;
        $remaining    = $plan ? max(0, $plan->max_students - $currentStudentCount) : null;

        $feeGroups = FeeGroup::where('school_id', $school->id)->orderBy('name')->get();

        // Transparency: Fetch recent imports
        $recentImports = ImportTask::where('school_id', $school->id)
            ->where('type', 'student')
            ->latest()
            ->limit(10)
            ->get();

        return view('school.student.bulk-upload.create', compact(
            'school',
            'plan',
            'limitReached',
            'remaining',
            'currentStudentCount',
            'feeGroups',
            'recentImports'
        ));
    }

    // -------------------------------------------------------------------------
    // PROCESS CSV UPLOAD
    // -------------------------------------------------------------------------

    public function store(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:10240', // 10 MB max
        ]);

        $school = Auth::user()->school;

        // 1. Store the file securely
        $file = $request->file('csv_file');
        $filename = 'import_student_' . $school->id . '_' . time() . '.csv';
        $path = $file->storeAs('imports', $filename); // stored in storage/app/imports

        // 2. Count total rows for progress tracking
        $lineCount = 0;
        if (($handle = fopen(Storage::path($path), "r")) !== FALSE) {
            while (fgetcsv($handle) !== FALSE) {
                $lineCount++;
            }
            fclose($handle);
        }
        $totalRows = max(0, $lineCount - 1); // Subtract header

        // 3. Create Import Task Record
        $importTask = ImportTask::create([
            'school_id' => $school->id,
            'type' => 'student',
            'file_path' => $path,
            'status' => 'pending',
            'total_rows' => $totalRows,
            'created_by' => Auth::id(),
        ]);

        // 4. Dispatch Background Job
        ProcessStudentImport::dispatch($importTask, $request->input('default_fee_group_ids', []));

        return redirect()->route('school.students.index')
            ->with('success', "Import process started for {$totalRows} students. This will run in the background.");
    }

    // -------------------------------------------------------------------------
    // DOWNLOAD CSV TEMPLATE
    // -------------------------------------------------------------------------

    public function downloadTemplate()
    {
        $filename = 'student_import_template.csv';

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $callback = function () {
            $handle = fopen('php://output', 'w');

            // Header row
            fputcsv($handle, self::TEMPLATE_HEADERS);

            // One example row using associative mapping to guarantee order
            $exampleData = [
                'admission_no'       => 'ADM-' . rand(1000, 9999),
                'roll_no'            => '101',
                'admission_date'     => date('Y-m-d'),
                'first_name'         => 'John',
                'middle_name'        => 'Robert',
                'last_name'          => 'Doe',
                'gender'             => 'Male',
                'date_of_birth'      => '2015-08-20',
                'class_name'         => 'Class 1',
                'section_name'       => 'A',
                'father_name'        => 'Robert Doe',
                'father_middle_name' => 'James',
                'father_phone'       => '9876543210',
                'father_occupation'  => 'Engineer',
                'father_qualification' => 'B.Tech',
                'father_annual_income' => '600000',
                'father_aadhaar'     => '123456789012',
                'mother_name'        => 'Mary Doe',
                'mother_middle_name' => 'Ann',
                'mother_phone'       => '9876543211',
                'mother_occupation'  => 'Teacher',
                'mother_qualification' => 'M.A.',
                'mother_aadhaar'     => '987654321098',
                'parent_email'       => 'parent@example.com',
                'student_phone'      => '9123456780',
                'student_email'      => 'john.doe@test.com',
                'mother_tongue'      => 'English',
                'place_of_birth'     => 'Mumbai',
                'nationality'        => 'Indian',
                'blood_group'        => 'O+',
                'religion'           => 'Hindu',
                'caste'              => 'General',
                'sub_caste'          => '',
                'is_bpl'             => 'No',
                'is_rte'             => 'No',
                'national_id_number' => '123456789012',
                'pen_number'         => '',
                'category_name'      => 'General',
                'current_address'    => '123 Street, City',
                'permanent_address'  => '123 Street, City',
                'height'             => '120',
                'weight'             => '35',
                'medical_history'    => 'None',
                'bank_name'          => 'State Bank',
                'bank_account_no'    => '1122334455',
                'ifsc_code'          => 'SBIN001',
                'biometric_id'       => (string) rand(10000, 99999),
                'emergency_contact_name'  => 'Uncle Joe',
                'emergency_contact_phone' => '9123456789',
                'previous_school_details' => 'City Primary School',
            ];

            // Filter and order to match TEMPLATE_HEADERS exactly
            $row = [];
            foreach (self::TEMPLATE_HEADERS as $header) {
                $row[] = $exampleData[$header] ?? '';
            }
            fputcsv($handle, $row);

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    // -------------------------------------------------------------------------
    // EXPORT CURRENT STUDENTS TO CSV
    // -------------------------------------------------------------------------

    public function exportStudents()
    {
        $schoolId = Auth::user()->school_id;

        $currentSession = AcademicSession::where('school_id', $schoolId)
            ->where('is_current', true)
            ->first();

        $students = Student::where('school_id', $schoolId)
            ->where('status', 'active')
            ->with(['currentSession.schoolClass', 'currentSession.section', 'category'])
            ->orderBy('first_name')
            ->get();

        $filename = 'students_export_' . date('Y-m-d') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $callback = function () use ($students) {
            $handle = fopen('php://output', 'w');

            // Header row (using the same headers as the import template)
            fputcsv($handle, self::TEMPLATE_HEADERS);

            foreach ($students as $student) {
                // Map student data to an associative array matching import keys
                $data = [
                    'admission_no'       => $student->admission_no,
                    'roll_no'            => $student->roll_no,
                    'admission_date'     => optional($student->admission_date)->format('Y-m-d'),
                    'first_name'         => $student->first_name,
                    'middle_name'        => $student->middle_name,
                    'last_name'          => $student->last_name,
                    'gender'             => $student->gender,
                    'date_of_birth'      => optional($student->date_of_birth)->format('Y-m-d'),
                    'class_name'         => optional($student->currentSession?->schoolClass)->name ?? 'N/A',
                    'section_name'       => optional($student->currentSession?->section)->name ?? 'N/A',
                    'father_name'        => $student->father_name,
                    'father_middle_name' => $student->father_middle_name,
                    'father_phone'       => $student->father_phone,
                    'father_occupation'  => $student->father_occupation,
                    'father_qualification' => $student->father_qualification,
                    'father_annual_income' => $student->father_annual_income,
                    'father_aadhaar'     => $student->father_aadhaar,
                    'mother_name'        => $student->mother_name,
                    'mother_middle_name' => $student->mother_middle_name,
                    'mother_phone'       => $student->mother_phone,
                    'mother_occupation'  => $student->mother_occupation,
                    'mother_qualification' => $student->mother_qualification,
                    'mother_aadhaar'     => $student->mother_aadhaar,
                    'parent_email'       => $student->parent_email,
                    'student_phone'      => $student->student_phone,
                    'student_email'      => $student->student_email,
                    'mother_tongue'      => $student->mother_tongue,
                    'place_of_birth'     => $student->place_of_birth,
                    'nationality'        => $student->nationality,
                    'blood_group'        => $student->blood_group,
                    'religion'           => $student->religion,
                    'caste'              => $student->caste,
                    'sub_caste'          => $student->sub_caste,
                    'is_bpl'             => $student->is_bpl ? 'Yes' : 'No',
                    'is_rte'             => $student->is_rte ? 'Yes' : 'No',
                    'national_id_number' => $student->national_id_number,
                    'pen_number'         => $student->pen_number,
                    'category_name'      => optional($student->category)->name ?? '',
                    'current_address'    => $student->current_address,
                    'permanent_address'  => $student->permanent_address,
                    'height'             => $student->height,
                    'weight'             => $student->weight,
                    'medical_history'    => $student->medical_history,
                    'bank_name'          => $student->bank_name,
                    'bank_account_no'    => $student->bank_account_no,
                    'ifsc_code'          => $student->ifsc_code,
                    'biometric_id'       => $student->biometric_id,
                    'emergency_contact_name'  => $student->emergency_contact_name,
                    'emergency_contact_phone' => $student->emergency_contact_phone,
                    'previous_school_details' => $student->previous_school_details,
                ];

                // Ensure data row order matches TEMPLATE_HEADERS exactly
                $row = [];
                foreach (self::TEMPLATE_HEADERS as $header) {
                    $row[] = $data[$header] ?? '';
                }
                fputcsv($handle, $row);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }
}

