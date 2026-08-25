<?php

namespace App\Http\Controllers\School\Fees;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\FeeGroup;
use App\Models\FeeType;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\StudentFeeItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FeesCarryForwardController extends Controller
{
    // The index() method is correct and does not need changes.
    public function index(Request $request)
    {
        $classes = SchoolClass::orderedByLevel()->get();
        // Only load fee groups that have EXACTLY 1 fee type mapped. Bulk entry cannot distribute amounts sensibly across multi-item groups!
        $feeGroups = FeeGroup::has('feeTypes', '=', 1)->get();
        $students = collect();
        $selectedFeeGroup = null;
        $targetFeeType = null;

        if ($request->filled('class_id') && $request->filled('section_id') && $request->filled('fee_group_id')) {
            $currentSession = app(\App\Services\Academic\AcademicYearService::class)->current();
            $selectedFeeGroup = FeeGroup::with('feeTypes')->findOrFail($request->fee_group_id);

            if ($selectedFeeGroup->feeTypes->count() !== 1) {
                return redirect()->back()->with('error', 'Bulk Fee Entry is strictly limited to Fee Groups that contain exactly ONE Fee Type.')->withInput();
            }
            
            $targetFeeType = $selectedFeeGroup->feeTypes->first();

            $students = Student::where('status', 'active')
                ->whereHas('sessions', function ($query) use ($request, $currentSession) {
                    $query->where('school_class_id', $request->class_id)
                          ->where('section_id', $request->section_id)
                          ->where('academic_session_id', $currentSession->id);
                })
                ->with(['studentFees' => function ($query) use ($selectedFeeGroup, $targetFeeType) {
                    $query->where('fee_group_id', $selectedFeeGroup->id)
                          ->with(['items' => function ($itemQuery) use ($targetFeeType) {
                              $itemQuery->where('fee_type_id', $targetFeeType->id);
                          }]);
                }])
                ->get();
        }

        return view('school.fees.fees-carry.fees_carry_forward', compact('classes', 'students', 'feeGroups', 'selectedFeeGroup', 'targetFeeType'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'fee_group_id' => 'required|exists:fee_groups,id',
            'balances' => 'required|array',
            'balances.*' => 'nullable|numeric|min:0',
        ]);

        try {
            DB::transaction(function () use ($request) {
                $feeGroup = FeeGroup::with('feeTypes')->findOrFail($request->fee_group_id);
                $feeType = $feeGroup->feeTypes->first();

                if (!$feeType) {
                    throw new \Exception('Selected Fee Group has no associated Fee Types.');
                }

                // Pre-load all students in one query (avoid N+1)
                $studentIds = array_keys($request->balances);
                $students = Student::whereIn('id', $studentIds)->get()->keyBy('id');

                foreach ($request->balances as $studentId => $balance) {
                    $balance = $balance ?? 0;
                    $student = $students->get($studentId);
                    if (!$student) continue;

                    // Find the summary record or prepare a new one
                    $studentFee = StudentFee::firstOrCreate(
                        ['student_id' => $studentId, 'fee_group_id' => $feeGroup->id],
                        ['school_id' => $student->school_id, 'total_amount' => 0, 'paid_amount' => 0, 'discount_amount' => 0, 'due_amount' => 0, 'status' => 'unpaid']
                    );

                    $item = $studentFee->items()->where('fee_type_id', $feeType->id)->first();
                    $paidAmount = $item->paid_amount ?? 0;
                    $discountAmount = $item->discount_amount ?? 0;

                    // CRITICAL VALIDATION
                    if ($balance < ($paidAmount + $discountAmount)) {
                        throw ValidationException::withMessages([
                            'balances' => "Cannot set balance for {$student->full_name} to " . config('school.currency_symbol') . "$balance because " . config('school.currency_symbol') . ($paidAmount + $discountAmount) . " has already been paid or discounted."
                        ]);
                    }

                    if ($balance > 0) {
                        StudentFeeItem::updateOrCreate(
                            ['student_fee_id' => $studentFee->id, 'fee_type_id' => $feeType->id],
                            [
                                'amount' => $balance,
                                'due_date' => $feeType->pivot->due_date,
                                'paid_amount' => $paidAmount,
                                'discount_amount' => $discountAmount,
                                'due_amount' => $balance - $paidAmount - $discountAmount,
                                'status' => ($balance - $paidAmount - $discountAmount > 0) ? 'unpaid' : 'paid',
                            ]
                        );
                    } elseif ($item && $paidAmount == 0 && $discountAmount == 0) {
                        $item->delete();
                    }

                    // Recalculate the summary
                    $studentFee->recalculate();
                    
                    if ($studentFee->items()->count() === 0 && $studentFee->paid_amount == 0) {
                        $studentFee->delete();
                    }
                }
            });
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to save balances: ' . $e->getMessage())->withInput();
        }

        return redirect()->back()->with('success', 'Fee balances have been saved successfully!');
    }
}