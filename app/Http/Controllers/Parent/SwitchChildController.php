<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class SwitchChildController extends Controller
{
    public function switch(int $studentId)
    {
        // Security Check: Ensure the requested student ID is in the parent's session
        $childrenIds = Session::get('children_ids', []);
        if (!in_array($studentId, $childrenIds)) {
            abort(403, 'Unauthorized action.');
        }

        // Update the active student ID in the session
        Session::put('active_student_id', $studentId);

        // Redirect back to the dashboard to show the new child's data
        return redirect()->route('parent.dashboard');
    }
}