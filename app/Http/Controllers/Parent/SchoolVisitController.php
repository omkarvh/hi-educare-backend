<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\VisitorLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class SchoolVisitController extends Controller
{
    public function index()
    {
        $studentId = Session::get('active_student_id');
        $student = Student::findOrFail($studentId);

        $walkIns = VisitorLog::where('student_id', $studentId)
            ->where('visit_type', 'walk_in')
            ->latest()
            ->get();

        $appointments = VisitorLog::where('student_id', $studentId)
            ->where('visit_type', 'appointment')
            ->orderBy('appointment_datetime', 'asc')
            ->get();

        return view('parent.visits.index', compact('walkIns', 'appointments', 'student'));
    }

    public function create()
    {
        $studentId = Session::get('active_student_id');
        $student = Student::findOrFail($studentId);
        
        // De-duplicate: a guardian is often the same person as the father/mother
        // (e.g. father_name == guardian_name), which would otherwise list the
        // same person twice. Dedupe by name and backfill missing phone/photo.
        $visitors = [];
        $seen = [];

        $addVisitor = function (?string $name, string $relation, ?string $phone, ?string $photo) use (&$visitors, &$seen): void {
            $name = trim((string) $name);
            if ($name === '') {
                return;
            }

            $phone = trim((string) $phone);
            $photo = $photo ?: null;

            $key = mb_strtolower($name);
            if (isset($seen[$key])) {
                $existing = &$visitors[$seen[$key]];
                if ($existing['phone'] === '' && $phone !== '') {
                    $existing['phone'] = $phone;
                }
                if (empty($existing['photo']) && $photo !== null) {
                    $existing['photo'] = $photo;
                }
                unset($existing);
                return;
            }

            $seen[$key] = count($visitors);
            $visitors[] = [
                'name' => $name,
                'relation' => $relation,
                'photo' => $photo,
                'phone' => $phone,
            ];
        };

        $addVisitor($student->father_name, 'Father', $student->father_phone, $student->father_photo);
        $addVisitor($student->mother_name, 'Mother', $student->mother_phone, $student->mother_photo);
        $addVisitor(
            $student->guardian_name,
            $student->guardian_relation ?: 'Guardian',
            $student->guardian_phone,
            $student->guardian_photo
        );

        // Add a fallback if no visitors found
        if (empty($visitors)) {
            $addVisitor('Parent / Guardian', 'Guardian', '', null);
        }

        return view('parent.visits.create', compact('student', 'visitors'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'visitor_name' => 'required|string|max:255',
            'relation' => 'required|string|max:100',
            'phone' => 'nullable|string|max:20',
            'purpose' => 'required|string|max:255',
            'appointment_datetime' => 'required|date|after:now',
            'person_to_meet' => 'nullable|string|max:255',
        ]);

        $studentId = Session::get('active_student_id');
        $student = Student::findOrFail($studentId);

        VisitorLog::create([
            'school_id' => $student->school_id,
            'student_id' => $student->id,
            'user_id' => Auth::id(),
            'visitor_name' => $request->visitor_name . ' (' . $request->relation . ')',
            'phone' => $request->phone ?? 'N/A',
            'purpose' => $request->purpose,
            'person_to_meet' => $request->person_to_meet ?? 'School Staff',
            'appointment_datetime' => $request->appointment_datetime,
            'status' => 'scheduled',
            'visit_type' => 'appointment',
        ]);

        return redirect()->route('parent.visits.index')
            ->with('success', 'School visit appointment scheduled successfully.');
    }
}
