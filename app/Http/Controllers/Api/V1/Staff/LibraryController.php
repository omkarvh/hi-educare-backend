<?php

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\LibraryBook;
use App\Models\LibraryIssue;
use App\Models\BookCategory;
use Illuminate\Support\Carbon;

class LibraryController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = $request->user();
        $schoolId = $user->school_id;

        if (!$user->school->isModuleEnabled('library')) {
            return response()->json([
                'error' => 'module_disabled',
                'message' => 'The Library Management module is currently disabled for your school.'
            ], 403);
        }

        // --- Stats ---
        $totalBooks     = (int) LibraryBook::where('school_id', $schoolId)->sum('quantity');
        $totalIssued    = LibraryIssue::where('school_id', $schoolId)->where('status', 'issued')->count();
        $totalOverdue   = LibraryIssue::where('school_id', $schoolId)->where('status', 'issued')->where('due_date', '<', today())->count();
        $totalAvailable = (int) LibraryBook::where('school_id', $schoolId)->sum('available_quantity');
        $newAcquisitions = LibraryBook::where('school_id', $schoolId)
                            ->whereMonth('created_at', date('m'))
                            ->whereYear('created_at', date('Y'))
                            ->count();

        // --- Overdue Alerts ---
        $overdueAlerts = LibraryIssue::with(['book:id,title', 'member.user:id,first_name,last_name'])
            ->where('school_id', $schoolId)
            ->where('status', 'issued')
            ->where('due_date', '<', today())
            ->orderBy('due_date')
            ->take(10)
            ->get(['id', 'library_book_id', 'member_id', 'due_date'])
            ->map(function ($issue) {
                $daysLate = Carbon::parse($issue->due_date)->diffInDays(today());
                return [
                    'id' => $issue->id,
                    'book_title' => $issue->book?->title ?? 'Unknown Book',
                    'user_name' => $issue->member?->user ? trim($issue->member->user->first_name . ' ' . $issue->member->user->last_name) : 'Unknown User',
                    'days_late' => $daysLate,
                ];
            });

        // --- Library Catalog ---
        $libraryCatalog = LibraryBook::with('category:id,name')
            ->where('school_id', $schoolId)
            ->latest()
            ->take(20)
            ->get(['id', 'title', 'author', 'book_category_id', 'available_quantity', 'quantity'])
            ->map(function ($book) {
                return [
                    'id' => $book->id,
                    'title' => $book->title,
                    'author' => $book->author ?? 'Unknown Author',
                    'category' => $book->category?->name ?? 'General',
                    'available_quantity' => $book->available_quantity,
                    'total_quantity' => $book->quantity,
                    'is_available' => $book->available_quantity > 0,
                ];
            });

        return response()->json([
            'stats' => [
                'total_books' => $totalBooks,
                'issued_books' => $totalIssued,
                'overdue_returns' => $totalOverdue,
                'available_books' => $totalAvailable,
                'new_acquisitions' => $newAcquisitions,
            ],
            'overdue_alerts' => $overdueAlerts,
            'library_catalog' => $libraryCatalog,
        ]);
    }
}
