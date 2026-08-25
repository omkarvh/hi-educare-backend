<?php

namespace App\Http\Controllers\School\Fees;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\FeeGroup;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\StudentFeeItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class AssignFeeController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $currentSession = app(\App\Services\Academic\AcademicYearService::class)->current();

            // Roster: assigning a NEW fee group to a child whose exit is already
            // recorded creates a due that nobody will ever collect.
            $enr = Student::ENROLLMENT_ALIAS;

            $query = Student::onRoster($currentSession->id)
                ->with(['studentFees' => function ($q) {
                    $q->select('id', 'student_id', 'fee_group_id');
                }])
                ->where("{$enr}.school_class_id", $request->class_id)
                ->when($request->filled('section_id'), fn ($q) => $q->where("{$enr}.section_id", $request->section_id))
                ->select('students.id', 'students.admission_no', 'students.roll_no', 'students.first_name', 'students.last_name');

            return DataTables::of($query)
                ->addColumn('full_name', function ($student) {
                    return $student->full_name;
                })
                ->addColumn('assigned_groups', function ($student) {
                    return $student->studentFees->pluck('fee_group_id')->map(function($id) { return (int) $id; })->toArray();
                })
                ->orderColumn('roll_no', 'CAST(students.roll_no AS UNSIGNED) $1')
                ->make(true);
        }

        $classes = SchoolClass::orderedByLevel()->get();
        $feeGroups = FeeGroup::all();
        $studentsCount = 0;

        if ($request->filled('class_id')) {
            $currentSession = app(\App\Services\Academic\AcademicYearService::class)->current();
            // Predicate-only twin — the joined scope's select list poisons COUNT.
            $studentsCount = Student::whereOnRoster($currentSession->id)
                ->whereHas('sessions', function ($query) use ($request, $currentSession) {
                    $query->where('school_class_id', $request->class_id)
                        ->where('academic_session_id', $currentSession->id);
                    if ($request->filled('section_id')) {
                        $query->where('section_id', $request->section_id);
                    }
                })->count();
        }

        return view('school.fees.assign-fees.index', compact('classes', 'feeGroups', 'studentsCount'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'fee_group_id' => 'required|exists:fee_groups,id',
            'student_ids' => 'required|array|min:1',
            'student_ids.*' => 'exists:students,id',
        ]);

        $schoolId = auth()->user()->school_id;
        $feeGroup = FeeGroup::with('feeTypes')->findOrFail($request->fee_group_id);

        // 1. Calculate Summary Totals
        $totalGroupAmount = $feeGroup->feeTypes->sum('pivot.amount');

        // 2. Identify Target Students
        $targetStudentIds = $request->student_ids;

        // 3. Filter out already assigned students (Bulk Query)
        $existingAssignments = StudentFee::where('school_id', $schoolId)
            ->where('fee_group_id', $feeGroup->id)
            ->whereIn('student_id', $targetStudentIds)
            ->pluck('student_id')
            ->toArray();

        $studentsToAssign = array_diff($targetStudentIds, $existingAssignments);

        // If no new students to assign, return early
        if (empty($studentsToAssign)) {
            return redirect()->back()->with('info', 'Fees were already assigned to all selected students.');
        }

        $demandDateOverride = $request->demand_date;

        DB::transaction(function () use ($studentsToAssign, $feeGroup, $schoolId, $totalGroupAmount, $demandDateOverride) {
            $now = now();

            // ---------------------------------------------------------
            // A. Bulk Insert Student Fees (Summaries)
            // ---------------------------------------------------------
            $studentFeesData = [];
            foreach ($studentsToAssign as $studentId) {
                $studentFeesData[] = [
                    'school_id' => $schoolId,
                    'student_id' => $studentId,
                    'fee_group_id' => $feeGroup->id,
                    'total_amount' => $totalGroupAmount,
                    'paid_amount' => 0,
                    'due_amount' => $totalGroupAmount,
                    'status' => 'unpaid',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            // Insert in chunks of 500 to stay within SQL limits
            foreach (array_chunk($studentFeesData, 500) as $chunk) {
                StudentFee::insert($chunk);
            }

            // ---------------------------------------------------------
            // B. Fetch Newly Created IDs for Item Assignment
            // ---------------------------------------------------------
            // We fetch them back to get their IDs. 
            // We use the same criteria: school, group, and the students we just processed.
            $newFeeRecords = StudentFee::where('school_id', $schoolId)
                ->where('fee_group_id', $feeGroup->id)
                ->whereIn('student_id', $studentsToAssign)
                ->get();

            // ---------------------------------------------------------
            // C. Bulk Insert Fee Items
            // ---------------------------------------------------------
            $feeItemsData = [];


            foreach ($newFeeRecords as $studentFee) {
                foreach ($feeGroup->feeTypes as $feeType) {
                    $feeItemsData[] = [
                        'school_id' => $schoolId,
                        'student_fee_id' => $studentFee->id,
                        'fee_type_id' => $feeType->id,
                        'due_date' => $feeType->pivot->due_date,
                        'demand_date' => $demandDateOverride ?: $feeType->pivot->demand_date,
                        'amount' => $feeType->pivot->amount,
                        'paid_amount' => 0,
                        'discount_amount' => 0,
                        'fine_amount' => 0,
                        'due_amount' => $feeType->pivot->amount,
                        'status' => 'unpaid',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            // Insert items in chunks (Rows * Items per Row can grow fast)
            // 500 records * 10 columns = 5000 parameters. Safe limit is usually ~65k parameters.
            foreach (array_chunk($feeItemsData, 500) as $chunk) {
                StudentFeeItem::insert($chunk);
            }
        });

        $count = count($studentsToAssign);
        $skipped = count($existingAssignments);

        $msg = "Fees assigned successfully to {$count} students.";
        if ($skipped > 0) {
            $msg .= " (Skipped {$skipped} already assigned).";
        }

        return redirect()->back()->with('success', $msg);
    }

    // Add this method to App\Http\Controllers\School\Fees\AssignFeeController.php

    public function unassign(Request $request)
    {
        $request->validate([
            'fee_group_id' => 'required|exists:fee_groups,id',
            'student_ids' => 'required|array|min:1',
            'student_ids.*' => 'exists:students,id',
        ]);

        $feeGroup = FeeGroup::findOrFail($request->fee_group_id);

        $deletedCount = 0;
        $errors = [];

        DB::transaction(function () use ($request, $feeGroup, &$deletedCount, &$errors) {
            // Batch-load all relevant fee records with deposits count (1 query instead of N)
            $studentFees = StudentFee::where('fee_group_id', $feeGroup->id)
                ->whereIn('student_id', $request->student_ids)
                // Include reverted (soft-deleted) receipts: their deposit_items still
                // reference these fee items, and the DB now RESTRICTs deleting them.
                ->withCount(['deposits' => fn($q) => $q->withTrashed()])
                ->with('student')
                ->get()
                ->keyBy('student_id');

            foreach ($request->student_ids as $studentId) {
                $studentFee = $studentFees->get($studentId);
                if (!$studentFee) continue;

                // CRITICAL SAFETY CHECK
                if ($studentFee->paid_amount > 0) {
                    $errors[] = "{$studentFee->student->full_name} (Has paid " . config('school.currency_symbol') . "{$studentFee->paid_amount})";
                    continue;
                }

                if ($studentFee->deposits_count > 0) {
                    $errors[] = "{$studentFee->student->full_name} (Has transaction records)";
                    continue;
                }

                // Safe to delete items and the main record
                $studentFee->items()->delete();
                $studentFee->delete();
                $deletedCount++;
            }
        });

        if (count($errors) > 0) {
            $errorMsg = "Fees unassigned for $deletedCount students. <br><strong>Could not remove the following because payments exist:</strong><br>" . implode('<br>', $errors);
            return redirect()->back()->with('error', $errorMsg);
        }

        return redirect()->back()->with('success', "Fees successfully unassigned for $deletedCount students.");
    }
}
