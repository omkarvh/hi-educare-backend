<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\BookCategory;
use App\Models\LibraryBook;
use App\Models\LibraryBookRequest;
use App\Models\LibraryBookRating;
use App\Models\LibraryIssue;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class LibraryController extends Controller
{
    /**
     * Display the student's library portal with catalog browse, issued books, and history.
     */
    public function index(Request $request)
    {
        $studentId = Session::get('active_student_id');
        $student = Student::find($studentId);
        $schoolId = $student->school_id ?? null;

        // Fetch the student's borrowing records
        $issues = LibraryIssue::with('book')
            ->where('member_type', Student::class)
            ->where('member_id', $studentId)
            ->latest('issue_date')
            ->get();

        $currentlyIssued = $issues->where('status', 'issued');
        $issueHistory = $issues->where('status', 'returned');

        // Stats for the student
        $totalBorrowed = $issues->count();
        $currentCount = $currentlyIssued->count();
        $overdueCount = $currentlyIssued->filter(fn($i) => $i->due_date->isPast())->count();

        // Categories for filter
        $categories = BookCategory::where('school_id', $schoolId)
            ->withCount('books')
            ->orderBy('name')
            ->get();

        // Book catalog search / browse
        $books = collect();
        $searchTerm = $request->input('search', '');
        $categoryFilter = $request->input('category', '');

        if ($request->has('search') || $request->has('category')) {
            $query = LibraryBook::with('category')
                ->where('school_id', $schoolId)
                ->where(function($q) use ($student) {
                    $q->whereNull('class_id')->orWhere('class_id', $student->class_id);
                });

            if (!empty($searchTerm)) {
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('title', 'like', '%' . $searchTerm . '%')
                      ->orWhere('author', 'like', '%' . $searchTerm . '%')
                      ->orWhere('isbn', 'like', '%' . $searchTerm . '%');
                });
            }

            if (!empty($categoryFilter)) {
                $query->where('book_category_id', $categoryFilter);
            }

            $books = $query->orderBy('title')->paginate(18);
        }

        // Featured / recently added books (for the "Discover" section)
        $featuredBooks = LibraryBook::where('school_id', $schoolId)
            ->where('available_quantity', '>', 0)
            ->where(function($q) use ($student) {
                $q->whereNull('class_id')->orWhere('class_id', $student->class_id);
            })
            ->latest()
            ->limit(8)
            ->get();

        return view('parent.library.index', compact(
            'currentlyIssued', 'issueHistory', 'books', 'categories',
            'featuredBooks', 'totalBorrowed', 'currentCount', 'overdueCount',
            'searchTerm', 'categoryFilter'
        ));
    }

    /**
     * Show book details and inline ebook player.
     */
    public function show($id)
    {
        $book = LibraryBook::with(['category', 'ratings.member.user'])->findOrFail($id);
        
        $studentId = Session::get('active_student_id');
        $student = Student::find($studentId);

        // Security check: Ensure book is available to all or student's specific class
        if ($book->class_id !== null && $book->class_id != $student->class_id) {
            return back()->with('error', 'This book is restricted to another class.');
        }

        // Check if student has an active request
        $activeRequest = LibraryBookRequest::where('library_book_id', $id)
            ->where('member_type', Student::class)
            ->where('member_id', $studentId)
            ->whereIn('status', ['pending', 'approved'])
            ->first();

        // Check if student already rated
        $userRating = LibraryBookRating::where('library_book_id', $id)
            ->where('member_type', Student::class)
            ->where('member_id', $studentId)
            ->first();

        $averageRating = $book->ratings()->avg('rating') ?? 0;
        $totalRatings = $book->ratings()->count();

        // Sort the already eager-loaded ratings rather than re-querying, which
        // would drop the loaded member.user relation and re-introduce N+1.
        $reviews = $book->ratings->sortByDesc('created_at');

        return view('parent.library.show', compact('book', 'activeRequest', 'userRating', 'averageRating', 'totalRatings', 'reviews'));
    }

    /**
     * Request a physical book.
     */
    public function requestBook(Request $request, $id)
    {
        $book = LibraryBook::findOrFail($id);
        $studentId = Session::get('active_student_id');

        if ($book->available_quantity <= 0) {
            return back()->with('error', 'Book is currently out of stock.');
        }

        $existing = LibraryBookRequest::where('library_book_id', $id)
            ->where('member_type', Student::class)
            ->where('member_id', $studentId)
            ->whereIn('status', ['pending', 'approved'])
            ->exists();

        if ($existing) {
            return back()->with('error', 'You already have an active request for this book.');
        }

        LibraryBookRequest::create([
            'school_id' => $book->school_id,
            'library_book_id' => $id,
            'member_type' => Student::class,
            'member_id' => $studentId,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Book request submitted successfully.');
    }

    /**
     * Rate and review a book.
     */
    public function rateBook(Request $request, $id)
    {
        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'review' => 'nullable|string|max:1000',
        ]);

        $studentId = Session::get('active_student_id');

        LibraryBookRating::updateOrCreate(
            [
                'library_book_id' => $id,
                'member_type' => Student::class,
                'member_id' => $studentId,
            ],
            [
                'rating' => $request->rating,
                'review' => $request->review,
            ]
        );

        return back()->with('success', 'Thank you for your review!');
    }
}