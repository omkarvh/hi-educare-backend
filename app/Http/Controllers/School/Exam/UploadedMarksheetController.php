<?php

    namespace App\Http\Controllers\School\Exam;

    use App\Http\Controllers\Controller;
    use App\Models\Exam;
    use App\Models\SchoolClass;
    use App\Models\Student;
    use App\Models\StudentUploadedMarksheet;
    use Illuminate\Http\Request;
    use Illuminate\Support\Facades\Storage;

    class UploadedMarksheetController extends Controller
    {

        public function index()
        {
            $uploadedMarksheets = StudentUploadedMarksheet::with('student', 'exam')->latest()->get();
            return view('school.exams.marksheet.upload_list', compact('uploadedMarksheets'));
        }

        public function togglePublish(StudentUploadedMarksheet $marksheet)
        {
            $marksheet->update(['is_published' => !$marksheet->is_published]);
            $status = $marksheet->is_published ? 'published' : 'unpublished';
            return back()->with('success', "Marksheet has been {$status}.");
        }

        public function destroy(StudentUploadedMarksheet $marksheet)
        {
            \App\Support\Media::delete($marksheet->file_path);
            $marksheet->delete();
            return back()->with('success', 'Uploaded marksheet has been deleted.');
        }


        public function create()
        {
            $classes = SchoolClass::orderedByLevel()->get();
            $exams = Exam::forSession(\App\Support\AcademicContext::effectiveId())->get();
            return view('school.exams.marksheet.upload', compact('classes', 'exams'));
        }

        public function store(Request $request)
        {
            $request->validate([
                'class_id' => 'required|exists:school_classes,id',
                'section_id' => 'required|exists:sections,id',
                'student_id' => 'required|exists:students,id',
                'exam_id' => 'required|exists:exams,id',
                'title' => 'required|string|max:255',
                'marksheet_file' => 'required|file|mimes:pdf|max:4096',
            ]);

            $student = Student::findOrFail($request->student_id);
            $filePath = $request->file('marksheet_file')->store('uploaded_marksheets/' . $student->id, \App\Support\Media::diskFor('uploaded_marksheets'));

            StudentUploadedMarksheet::create([
                'student_id' => $student->id,
                'exam_id' => $request->exam_id,
                'title' => $request->title,
                'file_path' => $filePath,
            ]);

            return redirect()->back()->with('success', 'Marksheet uploaded successfully for ' . $student->full_name);
        }
    }
    
