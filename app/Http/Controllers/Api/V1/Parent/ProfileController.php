<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Traits\AuthorizesParentStudent;
use Illuminate\Http\Request;
use App\Http\Resources\StudentProfileResource; // Re-using the detailed resource

class ProfileController extends Controller
{
    use AuthorizesParentStudent;

    /**
     * Display a detailed profile of the selected student.
     */
    public function show(Request $request)
    {
        $request->validate(['student_id' => 'required|exists:students,id']);

        // The guardian check the old comment here asked for. Was school-scoped only,
        // so any parent could read another family's child profile — which includes
        // guardian contact details and fee totals.
        $student = $this->authorizeStudent($request);

        // Load all necessary data efficiently
        $student->load([
            'currentSession.schoolClass',
            'currentSession.section',
            'category',
            'studentHouse',
            'school',
        ])->loadSum('studentFees as total_assigned_fees', 'total_amount')
          ->loadSum('studentFees as total_paid_fees', 'paid_amount')
          ->loadSum('studentFees as total_due_fees', 'due_amount');

        return new StudentProfileResource($student);
    }
}