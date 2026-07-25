<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\HostelAllocation;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class HostelController extends Controller
{
    /**
     * Display the student's hostel allocation details.
     */
    public function index()
    {
        $studentId = Session::get('active_student_id');

        // Eager load all related data for efficiency
        $allocation = HostelAllocation::with('room.hostel', 'room.roomType')
            ->where('student_id', $studentId)
            ->first();

        return view('parent.hostel.index', compact('allocation'));
    }
}