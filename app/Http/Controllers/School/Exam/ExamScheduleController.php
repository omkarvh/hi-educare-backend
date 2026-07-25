<?php

namespace App\Http\Controllers\School\Exam;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Exam;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\ExamSchedule;
use App\Models\ExamType;
use App\Models\ExamMarkDistribution;

class ExamScheduleController extends Controller
{
    public function index(Request $request)
    {
        $exams = Exam::forSession(\App\Support\AcademicContext::effectiveId())->get();
        $classes = SchoolClass::with('subjects')->get();
        $examTypes = ExamType::all(); // Get all available exam types for the dropdown

        $selectedClass = null;
        $schedule = collect();
        $distributions = collect();

        if ($request->filled('exam_id') && $request->filled('class_id')) {
            $selectedClass = $classes->firstWhere('id', $request->class_id);

            // Fetch existing schedules for the selected exam and class
            $schedule = ExamSchedule::where('exam_id', $request->exam_id)
                ->where('school_class_id', $request->class_id)
                ->get()
                ->keyBy('subject_id');

            // Fetch existing mark distributions and group them by subject
            $distributions = ExamMarkDistribution::with('examType')
                ->where('exam_id', $request->exam_id)
                ->where('school_class_id', $request->class_id)
                ->get()
                ->groupBy('subject_id');
        }

        return view('school.exams.schedule.index', compact('exams', 'classes', 'examTypes', 'selectedClass', 'schedule', 'distributions'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'exam_id' => 'required|exists:exams,id',
            'class_id' => 'required|exists:school_classes,id',
            'schedule' => 'sometimes|array',
            'distribution' => 'sometimes|array',
        ]);

        // Process the main exam schedule (date, time, room)
        if ($request->has('schedule')) {
            foreach ($request->schedule as $subjectId => $details) {
                // Save the schedule if any field is provided (not just date)
                $hasData = !empty($details['exam_date']) || !empty($details['start_time'])
                    || !empty($details['end_time']) || !empty($details['room_number']);

                if ($hasData) {
                    ExamSchedule::updateOrCreate(
                        [
                            'exam_id' => $request->exam_id,
                            'school_class_id' => $request->class_id,
                            'subject_id' => $subjectId,
                        ],
                        [
                            'exam_date' => $details['exam_date'] ?: null,
                            'start_time' => $details['start_time'] ?: null,
                            'end_time' => $details['end_time'] ?: null,
                            'room_number' => $details['room_number'] ?: null,
                        ]
                    );
                }
            }
        }

        // Process the mark distributions (the core of our new system)
        if ($request->has('distribution')) {
            foreach ($request->distribution as $subjectId => $distDetails) {
                // Get existing distribution IDs for this subject
                $existingDistIds = ExamMarkDistribution::where('exam_id', $request->exam_id)
                    ->where('school_class_id', $request->class_id)
                    ->where('subject_id', $subjectId)
                    ->pluck('id');

                // Block deletion if marks have already been entered against these distributions
                if ($existingDistIds->isNotEmpty()) {
                    $hasMarks = \App\Models\ExamMark::whereIn('exam_mark_distribution_id', $existingDistIds)->exists();
                    if ($hasMarks) {
                        return redirect()->back()->with(
                            'error',
                            'Cannot modify mark distributions for subjects that already have marks entered. Delete the marks first from the Enter Marks page.'
                        );
                    }
                }

                // Safe to delete — no marks reference these distributions
                ExamMarkDistribution::whereIn('id', $existingDistIds)->delete();

                // Re-create them from the form submission
                if (is_array($distDetails)) {
                    foreach ($distDetails as $dist) {
                        // Only save if all required fields are present
                        if (isset($dist['exam_type_id'], $dist['max_marks'], $dist['passing_marks'])) {
                            ExamMarkDistribution::create([
                                'exam_id' => $request->exam_id,
                                'school_class_id' => $request->class_id,
                                'subject_id' => $subjectId,
                                'exam_type_id' => $dist['exam_type_id'],
                                'max_marks' => $dist['max_marks'],
                                'passing_marks' => $dist['passing_marks'],
                            ]);
                        }
                    }
                }
            }
        }

        return redirect()->back()->with('success', 'Exam schedule and marks distribution saved successfully!');
    }
}
