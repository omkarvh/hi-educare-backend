<?php

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use Illuminate\Http\Request;
// ✅ THE FIX: Give the Auth facade an alias to prevent a namespace collision.
use Illuminate\Support\Facades\Auth as LaravelAuth;

class DataController extends Controller
{
    /**
     * Get classes with sections.
     * - School Admins get all classes.
     * - Teachers get only the classes/sections they are assigned to.
     */
    public function getClassesWithSections(Request $request)
    {
        // Use the aliased name to refer to the Auth facade
        $user = LaravelAuth::user();
        
        if ($user->isSchoolAdmin()) {
            // Admins can see all classes
            $classes = SchoolClass::where('school_id', $user->school_id)
                ->with('sections:id,name,school_class_id')
                ->orderedByLevel()
                ->get(['id', 'name']);
        } else {
            // Teachers only see their assigned classes/sections
            $staff = $user->staff;
            if (!$staff) {
                return response()->json(['data' => []]);
            }

            // Get the classes assigned to this teacher (either via timetable or coordinator)
            $teacherClassIds = $staff->getAllottedClassIds();

            // Fetch those exact classes, identical to web's StudentAttendanceController
            $classes = SchoolClass::whereIn('id', $teacherClassIds)
                ->with(['sections' => function ($query) use ($staff) {
                    $sectionIds = $staff->getAllottedSectionIds();
                    // Load only the sections the teacher is meant to see
                    $query->whereIn('id', $sectionIds)->select('id', 'name', 'school_class_id');
                }])
                ->orderedByLevel()
                ->get(['id', 'name']);
        }

        return response()->json(['data' => $classes]);
    }

    /**
     * Get all subjects assigned to a specific class.
     */
    public function getSubjectsForClass(Request $request, SchoolClass $school_class)
    {
        if ($school_class->school_id !== LaravelAuth::user()->school_id) {
            abort(404);
        }
        
        $subjects = $school_class->subjects()->get(['subjects.id', 'subjects.name']);

        return response()->json(['data' => $subjects]);
    }
}