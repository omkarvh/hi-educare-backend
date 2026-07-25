<?php

namespace App\Http\Controllers\School\Exam;

use App\Http\Controllers\Controller;
use App\Models\QuestionBank;
use App\Models\SchoolClass;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Rap2hpoutre\FastExcel\FastExcel;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;
use Illuminate\Support\Facades\Log;
use Yajra\DataTables\Facades\DataTables;

class QuestionBankController extends Controller
{
    public function index()
    {
        return view('school.exam.question_bank.index');
    }

    public function getData()
    {
        $questions = QuestionBank::with(['schoolClass', 'subject'])
            ->where('school_id', Auth::user()->school_id);

        return DataTables::of($questions)
            ->addColumn('question_preview', function ($question) {
                return Str::limit(strip_tags($question->question), 80);
            })
            ->addColumn('class_name', function ($question) {
                return $question->schoolClass->name;
            })
            ->addColumn('subject_name', function ($question) {
                $name = $question->subject->name;
                if ($question->subject->subject_code) {
                    $name .= ' (' . $question->subject->subject_code . ')';
                }
                return $name;
            })
            ->addColumn('actions', function ($question) {
                $editUrl = route('school.online-exam.question-bank.edit', $question);
                $deleteUrl = route('school.online-exam.question-bank.destroy', $question);
                $csrf = csrf_field();
                $method = method_field('DELETE');

                return '
                    <a href="' . $editUrl . '" class="btn btn-xs btn-info" title="Edit">
                        <i class="fas fa-edit"></i>
                    </a>
                    <form action="' . $deleteUrl . '" method="POST" class="d-inline">
                        ' . $csrf . '
                        ' . $method . '
                        <button type="submit" class="btn btn-xs btn-danger" title="Delete" onclick="return confirm(\'Are you sure you want to delete this question?\')">
                            <i class="fas fa-trash"></i>
                        </button>
                    </form>
                ';
            })
            ->rawColumns(['actions'])
            ->make(true);
    }

    public function create()
    {
        $classes = SchoolClass::all();
        $subjects = Subject::all();
        return view('school.exam.question_bank.create', compact('classes', 'subjects'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'school_class_id' => 'required|exists:school_classes,id',
            'subject_id' => 'required|exists:subjects,id',
            'question' => 'required|string',
            'options' => 'required|array|min:2',
            'options.*' => 'required|string',
            'correct_answer' => 'required|string',
            'marks' => 'required|integer|min:1',
        ]);

        // Filter out any empty options before saving
        $validated['options'] = array_filter($request->options);

        // Ensure options are stored as a proper JSON object with keys (A, B, C, D)
        $formattedOptions = [];
        foreach (['A', 'B', 'C', 'D'] as $optionKey) {
            if (isset($validated['options'][$optionKey]) && !empty($validated['options'][$optionKey])) {
                $formattedOptions[$optionKey] = $validated['options'][$optionKey];
            }
        }
        $validated['options'] = $formattedOptions;

        Auth::user()->school->questionBanks()->create($validated);

        return redirect()->route('school.online-exam.question-bank.index')->with('success', 'Question added successfully.');
    }

    public function edit(QuestionBank $questionBank)
    {
        // Ensure the question belongs to the current school
        if ($questionBank->school_id !== Auth::user()->school_id) {
            abort(404);
        }
        $classes = SchoolClass::all();
        // Return only subjects relevant to this question's class by default for the initial load
        $subjects = $questionBank->schoolClass ? $questionBank->schoolClass->subjects : collect();
        return view('school.exam.question_bank.edit', ['question' => $questionBank, 'classes' => $classes, 'subjects' => $subjects]);
    }

    public function update(Request $request, QuestionBank $questionBank)
    {
        // Ensure the question belongs to the current school
        if ($questionBank->school_id !== Auth::user()->school_id) {
            abort(403); // Unauthorized
        }

        $validated = $request->validate([
            'school_class_id' => 'required|exists:school_classes,id',
            'subject_id' => 'required|exists:subjects,id',
            'question' => 'required|string',
            'options' => 'required|array|min:2',
            'options.*' => 'required|string',
            'correct_answer' => 'required|string',
            'marks' => 'required|integer|min:1',
        ]);

        $validated['options'] = array_filter($request->options);

        // Ensure options are stored as a proper JSON object with keys (A, B, C, D)
        $formattedOptions = [];
        foreach (['A', 'B', 'C', 'D'] as $optionKey) {
            if (isset($validated['options'][$optionKey]) && !empty($validated['options'][$optionKey])) {
                $formattedOptions[$optionKey] = $validated['options'][$optionKey];
            }
        }
        $validated['options'] = $formattedOptions;


        $questionBank->update($validated);

        return redirect()->route('school.online-exam.question-bank.index')->with('success', 'Question updated successfully.');
    }

    public function destroy(QuestionBank $questionBank)
    {
        // Ensure the question belongs to the current school
        if ($questionBank->school_id !== Auth::user()->school_id) {
            abort(403); // Unauthorized
        }

        // Block deletion if this question is used in any online exam
        $usedInExams = DB::table('online_exam_questions')
            ->where('question_bank_id', $questionBank->id)
            ->exists();

        if ($usedInExams) {
            return back()->with('error', 'Cannot delete this question because it is used in one or more online exams. Remove it from those exams first.');
        }

        $questionBank->delete();
        return back()->with('success', 'Question deleted successfully.');
    }

    /**
     * Show the form for bulk question upload.
     */
    public function createBulkUpload()
    {
        $school = Auth::user()->school;
        $classes = SchoolClass::where('school_id', $school->id)->get();
        $subjects = Subject::where('school_id', $school->id)->get();
        return view('school.exam.question_bank.bulk-upload', compact('classes', 'subjects'));
    }

    /**
     * Download the CSV template for bulk question upload.
     */
    public function downloadTemplate()
    {
        $headers = [
            'class_name*',
            'subject_name*',
            'question*',
            'option_a*',
            'option_b*',
            'option_c',
            'option_d',
            'correct_answer*(A/B/C/D)',
            'marks*'
        ];

        // Sample data row for guidance
        $sampleRow = [
            'class_name*' => 'Nursery',
            'subject_name*' => 'English',
            'question*' => 'What is the first letter of Apple?',
            'option_a*' => 'A',
            'option_b*' => 'B',
            'option_c' => 'C',
            'option_d' => 'D',
            'correct_answer*(A/B/C/D)' => 'A',
            'marks*' => '1'
        ];

        $excelData = collect([$headers, $sampleRow]);

        return (new FastExcel($excelData))->download('question_bulk_upload_template.csv');
    }

    /**
     * Process the uploaded CSV/Excel file for bulk question creation.
     */
    public function storeBulkUpload(Request $request)
    {
        $school = Auth::user()->school;

        $request->validate([
            'file' => 'required|file|mimes:csv,txt,xlsx,xls',
        ]);

        $uploadedFile = $request->file('file');
        $filePath = $uploadedFile->getRealPath();
        $fileExtension = $uploadedFile->getClientOriginalExtension();

        $errors = [];
        $successCount = 0;
        $totalRows = 0;

        try {
            $reader = IOFactory::createReader(ucfirst($fileExtension));
            if (strtolower($fileExtension) === 'csv' && method_exists($reader, 'setDelimiter')) {
                $reader->setDelimiter(',');
            }

            $spreadsheet = $reader->load($filePath);
            $worksheet = $spreadsheet->getActiveSheet();
            $data = $worksheet->toArray(null, true, true, false); // Use false for numeric indexing

            if (empty($data) || count($data) <= 1) {
                throw new \Exception("The uploaded file is empty or contains only headers.");
            }

            $rawHeadersFromExcel = array_shift($data);

            // --- Explicit Header Mapping for Questions ---
            $headerMapping = [
                'class_name*' => 'class_name',
                'subject_name*' => 'subject_name',
                'question*' => 'question',
                'option_a*' => 'option_a',
                'option_b*' => 'option_b',
                'option_c' => 'option_c',
                'option_d' => 'option_d',
                'correct_answer*(A/B/C/D)' => 'correct_answer',
                'marks*' => 'marks',
            ];

            $cleanedHeaders = [];
            foreach ($rawHeadersFromExcel as $rawHeader) {
                $trimmedHeader = trim($rawHeader);
                $cleanedHeaders[] = $headerMapping[$trimmedHeader] ?? Str::slug(Str::replace('*', '', $trimmedHeader), '_');
            }

            Log::info("Bulk Question Upload: Cleaned Headers for Mapping: " . json_encode($cleanedHeaders));

            $collection = collect($data)->map(function ($row) use ($cleanedHeaders) {
                $rowData = [];
                foreach ($cleanedHeaders as $index => $header) {
                    $rowData[$header] = trim($row[$index] ?? '') ?: null;
                }
                return $rowData;
            });

            $totalRows = $collection->count();
            Log::info("Bulk Question Upload: Processing {$totalRows} rows from file '{$uploadedFile->getClientOriginalName()}'.");

            $classes = SchoolClass::where('school_id', $school->id)->pluck('id', 'name')->toArray();
            // Removed global subjects lookup to ensure class-specific lookup inside the loop

            foreach ($collection as $rowIndex => $row) {
                $lineNumber = $rowIndex + 2; // Adjust for 1-based index and header row

                if (empty(array_filter($row, fn($value) => $value !== null && $value !== ''))) {
                    Log::info("Bulk Question Upload: Skipping effectively empty row on line {$lineNumber}.");
                    $totalRows--;
                    continue;
                }

                $processedRow = $row;
                // Initialize target IDs to avoid "Undefined array key" errors if validation fails early
                $processedRow['school_class_id'] = null;
                $processedRow['subject_id'] = null;

                Log::info("Bulk Question Upload: Processed Row Data (Line {$lineNumber}): " . json_encode($processedRow));

                $validator = Validator::make($processedRow, [
                    'class_name' => 'required|string',
                    'subject_name' => 'required|string',
                    'question' => 'required|string',
                    'option_a' => 'required|string',
                    'option_b' => 'required|string',
                    'option_c' => 'nullable|string',
                    'option_d' => 'nullable|string',
                    'correct_answer' => 'required|in:A,B,C,D',
                    'marks' => 'required|integer|min:1',
                ]);

                // Additional validation for correct_answer to match existing options
                if (!$validator->fails()) {
                    $correctAnswerKey = strtolower($processedRow['correct_answer']); // A, B, C, D
                    $optionProvided = !empty($processedRow['option_' . $correctAnswerKey]);

                    // Check if the chosen correct_answer has a corresponding option provided
                    if (!$optionProvided) {
                        $validator->errors()->add('correct_answer', "Correct answer '{$processedRow['correct_answer']}' must have a corresponding option (e.g., 'Option {$processedRow['correct_answer']}' cannot be empty).");
                    }
                }


                if (!$validator->fails()) {
                    $schoolClassName = $processedRow['class_name'];
                    $subjectName = $processedRow['subject_name'];

                    $schoolClassId = $classes[$schoolClassName] ?? null;
                    if (!$schoolClassId) {
                        $validator->errors()->add('class_name', "Class '{$schoolClassName}' not found in the system.");
                    } else {
                        $processedRow['school_class_id'] = $schoolClassId;

                        // Refined subject lookup: find subject by name that is assigned to this specific class
                        $subject = Subject::where('name', $subjectName)
                            ->whereHas('schoolClasses', function ($query) use ($schoolClassId) {
                                $query->where('school_class_id', $schoolClassId);
                            })->first();

                        if (!$subject) {
                            $validator->errors()->add('subject_name', "Subject '{$subjectName}' not found or not assigned to class '{$schoolClassName}'.");
                        } else {
                            $processedRow['subject_id'] = $subject->id;
                        }
                    }
                }

                if ($validator->fails()) {
                    Log::warning("Bulk Question Upload: Validation failed for line {$lineNumber}: ", $validator->errors()->all());
                    $errors[] = ['line' => $lineNumber, 'messages' => $validator->errors()->all()];
                    continue;
                }

                // Prepare options array as expected by the model
                $options = [];
                if (!empty($processedRow['option_a'])) $options['A'] = $processedRow['option_a'];
                if (!empty($processedRow['option_b'])) $options['B'] = $processedRow['option_b'];
                if (!empty($processedRow['option_c'])) $options['C'] = $processedRow['option_c'];
                if (!empty($processedRow['option_d'])) $options['D'] = $processedRow['option_d'];

                // Check for duplicate question (optional, but good for data integrity)
                $existingQuestion = $school->questionBanks()->where([
                    'school_class_id' => $processedRow['school_class_id'],
                    'subject_id' => $processedRow['subject_id'],
                    'question' => $processedRow['question'],
                    'options' => json_encode($options), // Compare JSON string of options
                    'correct_answer' => $processedRow['correct_answer'],
                    'marks' => $processedRow['marks'],
                ])->first();

                if ($existingQuestion) {
                    $errors[] = ['line' => $lineNumber, 'messages' => ["Duplicate question already exists in the question bank."]];
                    Log::warning("Bulk Question Upload: Skipping duplicate question on line {$lineNumber}.");
                    continue;
                }

                try {
                    $school->questionBanks()->create([
                        'school_class_id' => $processedRow['school_class_id'],
                        'subject_id' => $processedRow['subject_id'],
                        'question' => $processedRow['question'],
                        'options' => $options, // Store as array, model will cast to JSON
                        'correct_answer' => $processedRow['correct_answer'],
                        'marks' => $processedRow['marks'],
                    ]);
                    $successCount++;
                    Log::info("Bulk Question Upload: Successfully created question on line {$lineNumber}.");
                } catch (\Exception $e) {
                    Log::error("Bulk Question Upload: Failed to create question on line {$lineNumber}: " . $e->getMessage());
                    $errors[] = ['line' => $lineNumber, 'messages' => ["Failed to create question: " . $e->getMessage()]];
                }
            }
        } catch (ReaderException $e) {
            Log::error("Bulk Question Upload: Spreadsheet ReaderException: " . $e->getMessage());
            return redirect()->back()->with('error', "Error reading spreadsheet file. Please ensure it's a valid CSV or Excel format: " . $e->getMessage());
        } catch (\Exception $e) {
            Log::error("Bulk Question Upload: Unexpected exception: " . $e->getMessage() . " on file: " . $uploadedFile->getClientOriginalName());
            return redirect()->back()->with('error', "An unexpected error occurred: " . $e->getMessage());
        }

        if (!empty($errors)) {
            return redirect()->back()->with('bulk_errors', $errors)->with('success_count', $successCount)->with('total_rows', $totalRows);
        }

        return redirect()->route('school.online-exam.question-bank.index')->with('success', "Successfully uploaded {$successCount} questions!");
    }
}
