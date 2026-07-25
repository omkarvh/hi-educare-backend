<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\BookCategory;
use App\Models\LibraryBook;
use App\Models\LibraryBookRequest;
use App\Models\LibraryIssue;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LibraryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'student_id' => 'required|integer|exists:students,id',
            'search' => 'nullable|string',
            'category' => 'nullable|integer',
        ]);

        $studentId = (int) $request->input('student_id');
        $user = $request->user();

        // Retrieve and authorize student
        $student = Student::with('currentSession')->where('id', $studentId)
            ->where('school_id', $user->school_id)
            ->where(function ($query) use ($user) {
                $query->where('guardian_email', $user->email)
                      ->orWhere('parent_email', $user->email)
                      ->orWhere('student_email', $user->email);
            })
            ->first();

        if (!$student) {
            return response()->json(['message' => 'Unauthorized or student not found.'], 403);
        }

        $schoolId = $student->school_id;
        $classId = $student->currentSession->school_class_id ?? null;

        // Fetch student's borrowing records
        $issues = LibraryIssue::with('book')
            ->where('member_type', Student::class)
            ->where('member_id', $studentId)
            ->latest('issue_date')
            ->get();

        $issues->each(function ($issue) {
            if ($issue->book) {
                $issue->book->append('cover_url');
            }
        });

        $currentlyIssued = $issues->where('status', 'issued')->values();
        $issueHistory = $issues->where('status', 'returned')->values();

        // Stats
        $totalBorrowed = $issues->count();
        $currentCount = $currentlyIssued->count();
        $overdueCount = $currentlyIssued->filter(fn($i) => $i->due_date && $i->due_date->isPast())->count();

        // Categories
        $categories = BookCategory::where('school_id', $schoolId)
            ->withCount('books')
            ->orderBy('name')
            ->get();

        // Catalog Search/Browse
        $searchTerm = $request->input('search');
        $categoryFilter = $request->input('category');
        $catalogBooks = [];

        if ($request->has('search') || $request->has('category')) {
            $query = LibraryBook::with('category')
                ->where('school_id', $schoolId)
                ->where(function ($q) use ($classId) {
                    $q->whereNull('class_id')->orWhere('class_id', $classId);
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

            $catalogBooks = $query->orderBy('title')->get()->each->append('cover_url');
        }

        // Featured / Recently added books (default display)
        $featuredBooks = LibraryBook::with('category')
            ->where('school_id', $schoolId)
            ->where(function ($q) use ($classId) {
                $q->whereNull('class_id')->orWhere('class_id', $classId);
            })
            ->latest()
            ->limit(12)
            ->get()
            ->each->append('cover_url');

        return response()->json([
            'currently_issued' => $currentlyIssued,
            'issue_history' => $issueHistory,
            'categories' => $categories,
            'catalog_books' => $catalogBooks,
            'featured_books' => $featuredBooks,
            'total_borrowed' => $totalBorrowed,
            'current_count' => $currentCount,
            'overdue_count' => $overdueCount,
        ]);
    }

    public function requestBook(Request $request): JsonResponse
    {
        $request->validate([
            'student_id' => 'required|integer|exists:students,id',
            'book_id' => 'required|integer|exists:library_books,id',
        ]);

        $studentId = (int) $request->input('student_id');
        $bookId = (int) $request->input('book_id');
        $user = $request->user();

        // Retrieve and authorize student
        $student = Student::where('id', $studentId)
            ->where('school_id', $user->school_id)
            ->where(function ($query) use ($user) {
                $query->where('guardian_email', $user->email)
                      ->orWhere('parent_email', $user->email)
                      ->orWhere('student_email', $user->email);
            })
            ->first();

        if (!$student) {
            return response()->json(['message' => 'Unauthorized or student not found.'], 403);
        }

        $book = LibraryBook::where('id', $bookId)
            ->where('school_id', $student->school_id)
            ->first();

        if (!$book) {
            return response()->json(['message' => 'Book not found.'], 404);
        }

        if ($book->available_quantity <= 0) {
            return response()->json(['message' => 'Book is currently out of stock.'], 400);
        }

        $existing = LibraryBookRequest::where('library_book_id', $bookId)
            ->where('member_type', Student::class)
            ->where('member_id', $studentId)
            ->whereIn('status', ['pending', 'approved'])
            ->exists();

        if ($existing) {
            return response()->json(['message' => 'You already have an active request for this book.'], 400);
        }

        $bookRequest = LibraryBookRequest::create([
            'school_id' => $book->school_id,
            'library_book_id' => $bookId,
            'member_type' => Student::class,
            'member_id' => $studentId,
            'status' => 'pending',
        ]);

        return response()->json([
            'message' => 'Book request submitted successfully.',
            'request' => $bookRequest,
        ], 201);
    }
}
