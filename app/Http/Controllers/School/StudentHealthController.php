<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Student;
use App\Models\StudentHealthProfile;
use App\Models\StudentHealthCheckup;
use App\Models\StudentVaccination;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class StudentHealthController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:student.health.view')->only(['index', 'show']);
        $this->middleware('permission:student.health.manage')->only(['updateProfile', 'storeCheckup', 'destroyCheckup', 'storeVaccination', 'destroyVaccination']);
    }

    public function index(Request $request)
    {
        $schoolId = Auth::user()->school_id;
        $students = Student::where('school_id', $schoolId)
            ->where('status', 'active')
            ->with(['currentSession.schoolClass', 'currentSession.section', 'healthProfile', 'healthCheckups' => function($q) {
                $q->latest('checkup_date')->limit(1);
            }])
            ->get();

        return view('school.students.health.index', compact('students'));
    }

    public function show($id)
    {
        $schoolId = Auth::user()->school_id;
        $student = Student::where('school_id', $schoolId)
            ->with(['healthProfile', 'healthCheckups', 'vaccinations', 'currentSession.schoolClass', 'currentSession.section'])
            ->findOrFail($id);

        return view('school.students.health.show', compact('student'));
    }

    public function updateProfile(Request $request, $id)
    {
        $schoolId = Auth::user()->school_id;
        $student = Student::where('school_id', $schoolId)->findOrFail($id);

        $validated = $request->validate([
            'allergies' => 'nullable|string',
            'chronic_conditions' => 'nullable|string',
            'regular_medications' => 'nullable|string',
            'emergency_instructions' => 'nullable|string',
            'special_needs' => 'nullable|string',
            'family_doctor_name' => 'nullable|string|max:255',
            'family_doctor_phone' => 'nullable|string|max:50',
            // Also allow updating basic health info on the Student model
            'blood_group' => 'nullable|string|max:10',
            'medical_history' => 'nullable|string',
        ]);

        DB::transaction(function () use ($student, $validated, $schoolId) {
            // Update Student basic info
            if (isset($validated['blood_group']) || isset($validated['medical_history'])) {
                $student->update([
                    'blood_group' => $validated['blood_group'] ?? $student->blood_group,
                    'medical_history' => $validated['medical_history'] ?? $student->medical_history,
                ]);
            }

            // Update or Create Health Profile
            StudentHealthProfile::updateOrCreate(
                ['school_id' => $schoolId, 'student_id' => $student->id],
                [
                    'allergies' => $validated['allergies'],
                    'chronic_conditions' => $validated['chronic_conditions'],
                    'regular_medications' => $validated['regular_medications'],
                    'emergency_instructions' => $validated['emergency_instructions'],
                    'special_needs' => $validated['special_needs'],
                    'family_doctor_name' => $validated['family_doctor_name'],
                    'family_doctor_phone' => $validated['family_doctor_phone'],
                ]
            );
        });

        return back()->with('success', 'Health profile updated successfully.');
    }

    public function storeCheckup(Request $request, $id)
    {
        $schoolId = Auth::user()->school_id;
        $student = Student::where('school_id', $schoolId)->findOrFail($id);

        $validated = $request->validate([
            'checkup_date' => 'required|date',
            'height' => 'nullable|numeric|min:0|max:300',
            'weight' => 'nullable|numeric|min:0|max:300',
            'vision_left' => 'nullable|string|max:20',
            'vision_right' => 'nullable|string|max:20',
            'dental_status' => 'nullable|string|max:255',
            'general_health_status' => 'nullable|string|max:255',
            'comments' => 'nullable|string',
            'examined_by' => 'nullable|string|max:255',
        ]);

        // Calculate BMI if height and weight exist
        if (!empty($validated['height']) && !empty($validated['weight']) && $validated['height'] > 0) {
            $heightInMeters = $validated['height'] / 100;
            $validated['bmi'] = round($validated['weight'] / ($heightInMeters * $heightInMeters), 2);
        }

        $validated['school_id'] = $schoolId;
        $validated['student_id'] = $student->id;

        StudentHealthCheckup::create($validated);

        // Also update the latest height/weight on the Student model
        $student->update([
            'height' => $validated['height'],
            'weight' => $validated['weight']
        ]);

        return back()->with('success', 'Health checkup logged successfully.');
    }

    public function destroyCheckup($id, $checkupId)
    {
        $schoolId = Auth::user()->school_id;
        $checkup = StudentHealthCheckup::where('school_id', $schoolId)
            ->where('student_id', $id)
            ->findOrFail($checkupId);
        
        $checkup->delete();

        return back()->with('success', 'Health checkup record deleted.');
    }

    public function storeVaccination(Request $request, $id)
    {
        $schoolId = Auth::user()->school_id;
        $student = Student::where('school_id', $schoolId)->findOrFail($id);

        $validated = $request->validate([
            'vaccine_name' => 'required|string|max:255',
            'dose_number' => 'nullable|string|max:50',
            'administered_date' => 'required|date',
            'next_due_date' => 'nullable|date|after_or_equal:administered_date',
            'administered_by' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $validated['school_id'] = $schoolId;
        $validated['student_id'] = $student->id;

        StudentVaccination::create($validated);

        return back()->with('success', 'Vaccination record added successfully.');
    }

    public function destroyVaccination($id, $vaccinationId)
    {
        $schoolId = Auth::user()->school_id;
        $vaccination = StudentVaccination::where('school_id', $schoolId)
            ->where('student_id', $id)
            ->findOrFail($vaccinationId);
        
        $vaccination->delete();

        return back()->with('success', 'Vaccination record deleted.');
    }
}
