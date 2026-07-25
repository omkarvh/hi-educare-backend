<?php

namespace App\Http\Controllers\School\Library;

use App\Http\Controllers\Controller;
use App\Models\LibraryBook;
use App\Models\LibraryIssue;
use App\Models\Student;
use App\Models\Staff;
use App\Notifications\LibraryBookIssuedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BookIssueController extends Controller
{
    /**
     * Display the main issue/return page.
     */
    public function index()
    {
        // Fix: eager-load member.user to avoid N+1 queries
        $recentIssues = LibraryIssue::with(['member.user', 'book'])->latest()->take(10)->get();
        return view('school.library.issue_return.index', compact('recentIssues'));
    }

    /**
     * Store a new book issue record.
     */
    public function store(Request $request)
    {
        $request->validate([
            'member_id' => ['required', 'string', 'regex:/^(student|staff)-\d+$/'],
            'library_book_id' => 'required|exists:library_books,id',
            'issue_date' => 'required|date',
            'due_date' => 'required|date|after_or_equal:issue_date',
        ]);

        try {
            DB::beginTransaction();

            $book = LibraryBook::findOrFail($request->library_book_id);

            if ($book->available_quantity <= 0) {
                return back()->with('error', 'This book is not available. All copies are currently issued.');
            }

            [$memberType, $memberId] = explode('-', $request->member_id);
            $memberClass = $memberType === 'student' ? Student::class : Staff::class;

            // Check if this member already has this book issued (prevent duplicate)
            $alreadyIssued = LibraryIssue::where('library_book_id', $request->library_book_id)
                ->where('member_type', $memberClass)
                ->where('member_id', $memberId)
                ->where('status', 'issued')
                ->exists();

            if ($alreadyIssued) {
                return back()->with('error', 'This member already has this book issued. Please return it first.');
            }

            // Decrement book availability
            $book->decrement('available_quantity');

            // Create issue record
            LibraryIssue::create([
                'library_book_id' => $request->library_book_id,
                'member_type' => $memberClass,
                'member_id' => $memberId,
                'issue_date' => $request->issue_date,
                'due_date' => $request->due_date,
            ]);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Book issue failed: ' . $e->getMessage());
            return back()->with('error', 'Failed to issue book. Please try again.');
        }

        // Notify the student's parent (student members only). Fail-safe: a
        // notification error must never affect the successful issue.
        if ($memberType === 'student') {
            $this->notifyBookIssued((int) $memberId, $book, $request->issue_date, $request->due_date);
        }

        return back()->with('success', 'Book issued successfully.');
    }

    /**
     * Dispatch the library_book_issue notification to the borrowing student's
     * parent account (falling back to the student's own account).
     */
    private function notifyBookIssued(int $studentId, LibraryBook $book, ?string $issueDate, ?string $dueDate): void
    {
        try {
            $student = Student::with(['parent.user', 'user'])->find($studentId);
            if (!$student) {
                return;
            }

            $notifiable = null;
            if ($student->parent && $student->parent->user) {
                $notifiable = $student->parent->user;
            } elseif ($student->user) {
                $notifiable = $student->user;
            }

            if ($notifiable) {
                $notifiable->notify(new LibraryBookIssuedNotification($book, $student, $issueDate, $dueDate));
            }
        } catch (\Throwable $e) {
            Log::error('[Library] book issue notification failed: ' . $e->getMessage());
        }
    }

    /**
     * Mark a book as returned.
     */
    public function update(Request $request, LibraryIssue $issue)
    {
        try {
            // Guard: prevent double-return
            if ($issue->status === 'returned') {
                return response()->json(['success' => false, 'message' => 'This book has already been returned.'], 422);
            }

            DB::beginTransaction();

            // Calculate fine for overdue books
            $fineAmount = 0;
            $overdueDays = 0;
            if ($issue->due_date->isPast()) {
                $overdueDays = (int) $issue->due_date->diffInDays(now());
                $school = auth()->user()->school;
                $librarySettings = $school->library_settings ?? [];
                $finePerDay = (float) ($librarySettings['fine_per_day'] ?? 0);
                $fineAmount = round($overdueDays * $finePerDay, 2);
            }
            
            // Update issue status
            $issue->update([
                'status' => 'returned',
                'return_date' => now(),
                'fine_amount' => $fineAmount,
            ]);

            // Increment book availability (but never exceed total quantity)
            $book = $issue->book;
            if ($book && $book->available_quantity < $book->quantity) {
                $book->increment('available_quantity');
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Book return failed: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to return book. Please try again.'], 500);
        }

        $message = 'Book returned successfully.';
        if ($fineAmount > 0) {
            $message .= " Late by {$overdueDays} days. Fine: ₹" . number_format($fineAmount, 2);
        }

        return response()->json(['success' => true, 'message' => $message, 'fine' => $fineAmount]);
    }

    /**
     * Search for members (students and staff) for Select2.
     */
    public function searchMembers(Request $request)
    {
        try {
            $searchTerm = $request->input('q', '');
            
            $students = Student::where('status', 'active')
                ->where(function ($query) use ($searchTerm) {
                    $query->where('first_name', 'like', '%' . $searchTerm . '%')
                          ->orWhere('last_name', 'like', '%' . $searchTerm . '%')
                          ->orWhere('admission_no', 'like', '%' . $searchTerm . '%');
                })
                ->limit(10)->get();

            $staff = Staff::whereHas('user', function($q) use ($searchTerm) {
                    $q->where('name', 'like', '%' . $searchTerm . '%');
                })
                ->limit(10)->get();

            $results = [];
            foreach ($students as $student) {
                $results[] = ['id' => 'student-' . $student->id, 'text' => "{$student->admission_no} - {$student->first_name} {$student->last_name} (Student)"];
            }
            foreach ($staff as $s) {
                $results[] = ['id' => 'staff-' . $s->id, 'text' => ($s->user->name ?? 'Staff #' . $s->id) . " (Staff)"];
            }

            return response()->json(['results' => $results]);
        } catch (\Exception $e) {
            Log::error('Member search failed: ' . $e->getMessage());
            return response()->json(['results' => []], 500);
        }
    }

    /**
     * Search for available books for Select2.
     */
    public function searchBooks(Request $request)
    {
        try {
            $searchTerm = $request->input('q', '');
            
            $books = LibraryBook::where('available_quantity', '>', 0)
                ->where(function ($query) use ($searchTerm) {
                    $query->where('title', 'like', '%' . $searchTerm . '%')
                          ->orWhere('isbn', 'like', '%' . $searchTerm . '%')
                          ->orWhere('author', 'like', '%' . $searchTerm . '%')
                          ->orWhere('rack_number', 'like', '%' . $searchTerm . '%');
                })
                ->limit(10)
                ->get();
                
            $results = $books->map(function ($book) {
                return ['id' => $book->id, 'text' => "{$book->title} (Author: {$book->author}) [Rack: {$book->rack_number}]"];
            });

            return response()->json(['results' => $results]);
        } catch (\Exception $e) {
            Log::error('Book search failed: ' . $e->getMessage());
            return response()->json(['results' => []], 500);
        }
    }

    /**
     * Get all books currently issued to a specific member.
     */
    public function getIssuedBooks(Request $request)
    {
        try {
            $request->validate(['member_id' => ['required', 'string', 'regex:/^(student|staff)-\d+$/']]);

            [$memberType, $memberId] = explode('-', $request->member_id);
            
            $issuedBooks = LibraryIssue::with('book')
                ->where('member_type', $memberType === 'student' ? Student::class : Staff::class)
                ->where('member_id', $memberId)
                ->where('status', 'issued')
                ->get();
                
            return response()->json($issuedBooks);
        } catch (\Exception $e) {
            Log::error('Get issued books failed: ' . $e->getMessage());
            return response()->json([], 500);
        }
    }

    // =========================================================================
    // RAPID BARCODE SCANNER
    // =========================================================================

    public function rapid()
    {
        return view('school.library.issue_return.rapid');
    }

    public function processRapidScan(Request $request)
    {
        try {
            $barcode = trim($request->barcode);
            $type = $request->scan_type; // 'member' or 'book'

            if ($type === 'member') {
                $memberData = null;
                $activeIssues = [];

                // Try finding Student by admission_no
                $student = Student::with(['currentSession.schoolClass', 'user'])->where('admission_no', $barcode)->first();
                if ($student) {
                    $memberData = [
                        'member_id' => 'student-' . $student->id,
                        'name' => $student->user->name ?? $student->first_name . ' ' . $student->last_name,
                        'role' => 'Student',
                        'detail' => 'Class: ' . ($student->currentSession->schoolClass->name ?? 'N/A'),
                        'photo' => $student->photo_url
                    ];
                    $activeIssues = LibraryIssue::with('book')->where('member_type', Student::class)->where('member_id', $student->id)->where('status', 'issued')->get();
                } else {
                    // Try finding Staff by staff_id_card
                    $staff = Staff::with('user')->where('staff_id_card', $barcode)->first();
                    if ($staff) {
                        $memberData = [
                            'member_id' => 'staff-' . $staff->id,
                            'name' => $staff->user->name ?? $staff->first_name . ' ' . $staff->last_name,
                            'role' => 'Staff',
                            'detail' => 'Dept: ' . ($staff->department ?? 'N/A'),
                            'photo' => $staff->photo_url ?? asset('assets/images/default-avatar.png')
                        ];
                        $activeIssues = LibraryIssue::with('book')->where('member_type', Staff::class)->where('member_id', $staff->id)->where('status', 'issued')->get();
                    }
                }

                if ($memberData) {
                    return response()->json([
                        'status' => 'success',
                        'member' => $memberData,
                        'issues' => $activeIssues->map(function($i) {
                            return [
                                'title' => $i->book->title ?? 'Unknown',
                                'due_date' => $i->due_date->format('d M Y'),
                                'is_overdue' => $i->due_date->isPast()
                            ];
                        })
                    ]);
                }

                // If they scanned a book by mistake while in member mode, let's add a helpful hint
                $possibleBook = LibraryBook::where('barcode', $barcode)->orWhere('isbn', $barcode)->exists();
                if ($possibleBook) {
                     return response()->json(['status' => 'error', 'message' => 'You scanned a book! Please scan a Student/Staff ID first.'], 400);
                }

                return response()->json(['status' => 'error', 'message' => 'Member not found for barcode: ' . $barcode], 404);
            }

            if ($type === 'book') {
                if (!$request->member_id) {
                    return response()->json(['status' => 'error', 'message' => 'Please scan a member ID first.'], 400);
                }

                $book = LibraryBook::where('barcode', $barcode)->orWhere('isbn', $barcode)->first();
                
                if (!$book) {
                    return response()->json(['status' => 'error', 'message' => 'Book not found for barcode: ' . $barcode], 404);
                }

                [$memberType, $memberId] = explode('-', $request->member_id);
                $memberClass = $memberType === 'student' ? Student::class : Staff::class;

                // Check if already issued to this member
                $existingIssue = LibraryIssue::where('library_book_id', $book->id)
                    ->where('member_type', $memberClass)
                    ->where('member_id', $memberId)
                    ->where('status', 'issued')
                    ->first();

                if ($existingIssue) {
                    // RETURN THE BOOK
                    $existingIssue->update([
                        'return_date' => now(),
                        'status' => 'returned'
                    ]);
                    $book->increment('available_quantity');
                    return response()->json([
                        'status' => 'success',
                        'action' => 'returned',
                        'message' => "Returned: {$book->title}",
                        'book' => $book->title
                    ]);
                }

                // ISSUE THE BOOK
                if ($book->available_quantity <= 0) {
                    return response()->json(['status' => 'error', 'message' => "Out of Stock: {$book->title}"], 400);
                }

                LibraryIssue::create([
                    'school_id' => $book->school_id,
                    'library_book_id' => $book->id,
                    'member_type' => $memberClass,
                    'member_id' => $memberId,
                    'issue_date' => now(),
                    'due_date' => now()->addDays(14), // Default 14 days
                    'status' => 'issued',
                ]);

                $book->decrement('available_quantity');

                return response()->json([
                    'status' => 'success',
                    'action' => 'issued',
                    'message' => "Issued: {$book->title} (Due: " . now()->addDays(14)->format('d M') . ")",
                    'book' => $book->title
                ]);
            }

            return response()->json(['status' => 'error', 'message' => 'Invalid scan type.'], 400);

        } catch (\Exception $e) {
            Log::error('Rapid scan failed: ' . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => 'Server Error: ' . $e->getMessage()], 500);
        }
    }
}