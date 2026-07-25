<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Student;
use Illuminate\Support\Facades\Session;

class StudentHealthController extends Controller
{
    public function index()
    {
        $studentId = Session::get('active_student_id');
        if (!$studentId) {
            return redirect()->route('parent.dashboard')->with('error', 'No active student selected.');
        }

        $student = Student::with(['healthProfile', 'healthCheckups', 'vaccinations'])
            ->findOrFail($studentId);

        return view('parent.health.index', compact('student'));
    }
}
