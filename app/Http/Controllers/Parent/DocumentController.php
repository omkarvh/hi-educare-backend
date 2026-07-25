<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class DocumentController extends Controller
{
    /**
     * Display a list of documents for the active student.
     */
    public function index()
    {
        $studentId = Session::get('active_student_id');

        // Eager load the student and their documents relationship
        $student = Student::with('documents')->findOrFail($studentId);

        return view('parent.documents.index', compact('student'));
    }
}