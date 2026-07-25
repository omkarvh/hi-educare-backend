<?php

namespace App\Http\Controllers\School\HumanResource;

use App\Http\Controllers\Controller;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class BulkStaffController extends Controller
{
    /** CSV columns in the exact order expected by the template */
    private const TEMPLATE_HEADERS = [
        'staff_id_card',
        'name',
        'email',
        'role',
        'designation',
        'department',
        'gender',
        'phone',
        'date_of_birth',
        'date_of_joining',
        'address',
        'biometric_id',
    ];

    /**
     * Show the upload form.
     */
    public function create()
    {
        $roles = Role::where('guard_name', 'web')->pluck('name');
        return view('school.human-resource.staff.bulk-upload.create', compact('roles'));
    }

    /**
     * Process the CSV upload.
     */
    public function store(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:5120', // 5 MB max
        ]);

        $schoolId = Auth::user()->school_id;

        // Parse CSV
        $file = $request->file('csv_file');
        $handle = fopen($file->getRealPath(), 'r');

        // Validate header row
        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            return back()->with('error', 'The uploaded file is empty or invalid.');
        }

        // Strip the UTF-8 BOM. Our own exportStaff() writes one, so a file that
        // was exported and re-imported would otherwise carry it into column 1.
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) ($header[0] ?? ''));

        // Columns are mapped BY POSITION, so a reordered header would silently
        // load emails into the name field and so on. Reject the file instead.
        $expectedCount = count(self::TEMPLATE_HEADERS);
        $foundHeaders = array_map(
            fn ($col): string => Str::lower(trim((string) $col)),
            array_slice($header, 0, $expectedCount)
        );

        if (count($header) < $expectedCount) {
            fclose($handle);
            return back()->with('error', "Invalid CSV format. The file must have at least {$expectedCount} columns, in this order: " . implode(', ', self::TEMPLATE_HEADERS));
        }

        if ($foundHeaders !== self::TEMPLATE_HEADERS) {
            fclose($handle);
            return back()->with('error',
                'The column headers do not match the template, so the data would be read into the wrong fields. '
                . 'Expected: ' . implode(', ', self::TEMPLATE_HEADERS) . '. '
                . 'Found: ' . implode(', ', $foundHeaders) . '. '
                . 'Please download the template and keep the columns in that order.'
            );
        }

        $rows = [];
        $rowNumber = 1;
        $blankRows = 0;

        while (($row = fgetcsv($handle)) !== false) {
            $rowNumber++;

            // A wholly empty line (trailing newline, blank row in Excel) is not
            // an error — just skip it.
            if (count(array_filter($row, fn ($v): bool => trim((string) $v) !== '')) === 0) {
                $blankRows++;
                continue;
            }

            // Normalize the row length instead of dropping short rows. Excel omits
            // trailing empty fields when saving CSV, so a staff member with no
            // address/biometric_id arrives with 10 columns instead of 12. Those
            // rows used to be skipped silently — the import reported success and
            // the staff member simply never appeared.
            $normalized = array_pad(array_slice($row, 0, $expectedCount), $expectedCount, '');

            $rows[] = [
                'line' => $rowNumber,
                'data' => array_combine(self::TEMPLATE_HEADERS, $normalized),
            ];
        }
        fclose($handle);

        if (empty($rows)) {
            return back()->with('error', 'No data rows found in the file.');
        }

        // Pre-load organizational lookups
        $designationMap = \App\Models\Designation::where('school_id', $schoolId)->pluck('id', 'name');
        $departmentMap = \App\Models\Department::where('school_id', $schoolId)->pluck('id', 'name');

        // Build a case-insensitive role lookup: lowercased CSV input => actual DB role name
        $allRoles = Role::where('guard_name', 'web')->pluck('name');
        $roleMap = $allRoles->mapWithKeys(fn(string $name) => [Str::lower($name) => $name]);

        $successCount = 0;
        $skippedCount = 0;
        $errors = [];

        // Duplicates WITHIN the uploaded file. Without this, a repeated email
        // matches the user created moments earlier while no Staff row exists yet
        // for the second staff_id_card, so the importer happily attaches a second
        // staff profile to the same user account.
        $seenEmails = [];
        $seenIdCards = [];

        try {
            DB::transaction(function () use ($rows, $schoolId, &$successCount, &$skippedCount, &$errors, &$seenEmails, &$seenIdCards, $designationMap, $departmentMap, $roleMap) {
                foreach ($rows as $item) {
                    $lineNo = $item['line'];
                    $row = $item['data'];

                    // Basic sanitation
                    $row = array_map('trim', $row);

                    $emailKey = Str::lower($row['email'] ?? '');
                    $idCardKey = Str::lower($row['staff_id_card'] ?? '');

                    if ($emailKey !== '' && isset($seenEmails[$emailKey])) {
                        $skippedCount++;
                        $errors[] = "Row {$lineNo}: Skipped - Email '{$row['email']}' also appears on row {$seenEmails[$emailKey]} of this file.";
                        continue;
                    }
                    if ($idCardKey !== '' && isset($seenIdCards[$idCardKey])) {
                        $skippedCount++;
                        $errors[] = "Row {$lineNo}: Skipped - Staff ID '{$row['staff_id_card']}' also appears on row {$seenIdCards[$idCardKey]} of this file.";
                        continue;
                    }

                    $seenEmails[$emailKey] = $lineNo;
                    $seenIdCards[$idCardKey] = $lineNo;

                    // Normalize role name via case-insensitive lookup BEFORE validation
                    $csvRoleRaw = $row['role'] ?? '';
                    $normalizedRole = $roleMap->get(Str::lower($csvRoleRaw));
                    if (!$normalizedRole) {
                        $errors[] = "Row {$lineNo} ({$row['email']}): Role '{$csvRoleRaw}' does not exist. Available roles: " . $roleMap->values()->implode(', ');
                        continue;
                    }
                    $row['role'] = $normalizedRole;

                    // Row-level validation (role already normalized, skip exists check)
                    $validator = Validator::make($row, [
                        'staff_id_card' => 'required|string|max:255',
                        'name' => 'required|string|max:255',
                        'email' => 'required|email|max:255',
                        'role' => 'required|string',
                        'designation' => 'required|string|max:255',
                        'gender' => 'required|in:Male,Female,Other',
                        'date_of_birth' => 'nullable|date',
                        'date_of_joining' => 'nullable|date',
                        'biometric_id' => 'nullable|string|max:50',
                    ]);

                    if ($validator->fails()) {
                        $errors[] = "Row {$lineNo} ({$row['email']}): " . implode(', ', $validator->errors()->all());
                        continue;
                    }

                    // --- DUPLICATE DETECTION & SELF-HEALING (Extreme Robustness) ---
                    $user = User::where('email', $row['email'])->first();
                    $staff = Staff::where('school_id', $schoolId)->where('staff_id_card', $row['staff_id_card'])->first();

                    if ($user && $staff) {
                        $skippedCount++;
                        $errors[] = "Row {$lineNo}: Skipped - Staff with Email '{$row['email']}' and ID '{$row['staff_id_card']}' already exists.";
                        continue;
                    }

                    if ($user && !$staff) {
                        // User exists but Staff profile mission (Interrupted import repair)
                        // Verify this user belongs to this school
                        if ($user->school_id != $schoolId) {
                            $errors[] = "Row {$lineNo}: Skipped - Email '{$row['email']}' is already in use by another school.";
                            continue;
                        }
                    } elseif (!$user && $staff) {
                        // Staff ID exists but User mission (Data corruption case)
                        $errors[] = "Row {$lineNo}: Skipped - Staff ID '{$row['staff_id_card']}' is already assigned to another user.";
                        continue;
                    }

                    // --- ORGANIZATIONAL VALIDATION ---
                    $designationId = $designationMap->get($row['designation']);
                    if (!$designationId) {
                        $errors[] = "Row {$lineNo}: Skipped - Designation '{$row['designation']}' not found. Please create it first.";
                        continue;
                    }

                    $departmentId = null;
                    if (!empty($row['department'])) {
                        $departmentId = $departmentMap->get($row['department']);
                        if (!$departmentId) {
                            $errors[] = "Row {$lineNo}: Skipped - Department '{$row['department']}' not found. Please create it first.";
                            continue;
                        }
                    }

                    try {
                        // 1. Create or Use User
                        if (!$user) {
                            $tempPassword = 'staff' . Str::random(5);
                            $user = User::create([
                                'school_id' => $schoolId,
                                'name' => $row['name'],
                                'email' => $row['email'],
                                'password' => Hash::make($tempPassword),
                                'user_type' => $normalizedRole,
                            ]);
                            $user->assignRole($normalizedRole);
                        } else {
                            // Existing user re-import: sync role + user_type in case of previous mismatch
                            $user->syncRoles($normalizedRole);
                            $user->update(['user_type' => $normalizedRole]);
                        }

                        // 2. Create Staff Profile (If not exists)
                        if (!$staff) {
                            Staff::create([
                                'school_id' => $schoolId,
                                'user_id' => $user->id,
                                'staff_id_card' => $row['staff_id_card'],
                                'designation' => $row['designation'],
                                'department' => $row['department'] ?: null,
                                'phone' => $row['phone'] ?: null,
                                'gender' => $row['gender'],
                                'date_of_birth' => $row['date_of_birth'] ?: null,
                                'date_of_joining' => $row['date_of_joining'] ?: null,
                                'address' => $row['address'] ?: null,
                                'biometric_id' => $row['biometric_id'] ?: null,
                            ]);
                        }

                        $successCount++;
                    } catch (\Exception $e) {
                        $errors[] = "Row {$lineNo}: System error during creation - " . $e->getMessage();
                        Log::error("Bulk staff import error at row {$lineNo}: " . $e->getMessage());
                    }
                }
            });
        } catch (\Exception $e) {
            Log::error('Staff bulk import transaction failed: ' . $e->getMessage());
            return back()->with('error', 'An unexpected system error occurred during import. Please try again.');
        }

        if ($successCount === 0 && empty($errors)) {
            return back()->with('error', 'No valid staff data was found in the uploaded file.');
        }

        // Every data row is accounted for: imported, skipped, or errored — so the
        // totals reconcile against the file and nothing disappears unexplained.
        $message = "{$successCount} of " . count($rows) . " staff member(s) processed successfully.";
        if ($skippedCount > 0) {
            $message .= " {$skippedCount} record(s) were skipped (duplicates).";
        }
        if ($blankRows > 0) {
            $message .= " {$blankRows} blank row(s) were ignored.";
        }
        if (!empty($errors)) {
            session()->flash('import_errors', $errors);
            $message .= ' ' . count($errors) . ' row(s) had errors (see below).';
            return back()->with('warning', $message);
        }

        return redirect()->route('school.staff.index')->with('success', $message);
    }

    /**
     * Download CSV Template.
     */
    public function downloadTemplate()
    {
        $filename = 'staff_import_template.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () {
            $handle = fopen('php://output', 'w');

            // Header row
            fputcsv($handle, self::TEMPLATE_HEADERS);

            // Sample row
            fputcsv($handle, [
                'STF-001',          // staff_id_card
                'Amit Sharma',      // name
                'amit@example.com', // email
                'Teacher',          // role (Teacher, Accountant, etc.)
                'Senior Teacher',   // designation
                'Mathematics',      // department
                'Male',             // gender (Male/Female/Other)
                '9876543210',       // phone
                '1985-05-20',       // date_of_birth
                '2023-01-10',       // date_of_joining
                '123, Civil Lines, Delhi', // address
                '1001',             // biometric_id
            ]);

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Export all Staff data to CSV.
     */
    public function exportStaff(Request $request)
    {
        if (!$request->user()->can('hr.staff.manage')) {
            abort(403, 'Unauthorized action.');
        }

        $schoolId = Auth::user()->school_id;
        $staffMembers = Staff::with(['user.roles'])->where('school_id', $schoolId)->get();

        $filename = 'staff_export_' . date('Y-m-d_H-i-s') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($staffMembers) {
            $handle = fopen('php://output', 'w');
            
            // Write BOM for CSV to show properly in Excel (UTF-8 encoding)
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($handle, self::TEMPLATE_HEADERS);

            foreach ($staffMembers as $staff) {
                fputcsv($handle, [
                    $staff->staff_id_card,
                    $staff->user->name ?? '',
                    $staff->user->email ?? '',
                    $staff->user->roles->first() ? $staff->user->roles->first()->name : '',
                    $staff->designation,
                    $staff->department,
                    $staff->gender,
                    $staff->phone,
                    $staff->date_of_birth ? $staff->date_of_birth->format('Y-m-d') : '',
                    $staff->date_of_joining ? $staff->date_of_joining->format('Y-m-d') : '',
                    $staff->address,
                    $staff->biometric_id,
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }
}
