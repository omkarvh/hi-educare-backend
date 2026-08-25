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
        $exams = Exam::forSession(\App\Support\AcademicContext::effectiveId())->with('classes')->get();
        $classes = SchoolClass::with('subjects')->orderedByLevel()->get();
        $examTypes = ExamType::all(); // Get all available exam types for the dropdown

        // Once an exam declares a class scope, only those classes can be set up
        // for it. An exam with no scope rows keeps offering every class, which is
        // how every exam behaved before scope existed.
        $scopedExam = $request->filled('exam_id') ? $exams->firstWhere('id', (int) $request->exam_id) : null;
        if ($scopedExam && !$scopedExam->appliesToAllClasses()) {
            $classes = $classes->whereIn('id', $scopedExam->classes->pluck('id'))->values();
        }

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

        // The filtered dropdown is UI only — re-check the scope on write, so a
        // stale form or a hand-crafted POST cannot configure an out-of-scope class.
        $exam = Exam::findOrFail($request->exam_id);
        if (!$exam->appliesToClass((int) $request->class_id)) {
            return redirect()->back()->with(
                'error',
                'That ' . term('class', lower: true) . ' is not in this exam\'s scope. Edit the exam and add it there first.'
            );
        }

        // Process the main exam schedule (date, time, room)
        $incomplete = [];

        if ($request->has('schedule')) {
            foreach ($request->schedule as $subjectId => $details) {
                // exam_date / start_time / end_time are NOT NULL in the schema, so
                // a partially-filled row (e.g. only a room) must be skipped — it
                // used to reach the DB as NULLs and blow up with a raw SQL error.
                // Only room_number is genuinely optional.
                $hasAny = !empty($details['exam_date']) || !empty($details['start_time'])
                    || !empty($details['end_time']) || !empty($details['room_number']);
                $hasData = !empty($details['exam_date']) && !empty($details['start_time'])
                    && !empty($details['end_time']);

                if ($hasAny && !$hasData) {
                    $incomplete[] = \App\Models\Subject::find($subjectId)?->name ?? "#{$subjectId}";
                }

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

        if (!empty($incomplete)) {
            return redirect()->back()->with(
                'error',
                'Saved, except: ' . implode(', ', $incomplete) . ' — a paper needs a date, a start time AND an end time. '
                    . 'Fill all three (room is optional) and save again.'
            );
        }

        return redirect()->back()->with('success', 'Exam schedule and marks distribution saved successfully!');
    }
}
