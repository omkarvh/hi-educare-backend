<?php

namespace App\Http\Controllers\School\Library;

use App\Http\Controllers\Controller;
use App\Models\BookCategory;
use App\Models\LibraryBook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BookCategoryController extends Controller
{
    public function index()
    {
        $categories = BookCategory::withCount('books')->latest()->get();
        return view('school.library.categories.index', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate(['name' => 'required|string|max:255']);

        try {
            BookCategory::create($validated);
            return back()->with('success', 'Category created successfully.');
        } catch (\Exception $e) {
            Log::error('Category create failed: ' . $e->getMessage());
            return back()->with('error', 'Failed to create category. Please try again.');
        }
    }

    public function update(Request $request, BookCategory $bookCategory)
    {
        $validated = $request->validate(['name' => 'required|string|max:255']);

        try {
            $bookCategory->update($validated);
            return back()->with('success', 'Category updated successfully.');
        } catch (\Exception $e) {
            Log::error('Category update failed: ' . $e->getMessage());
            return back()->with('error', 'Failed to update category. Please try again.');
        }
    }

    public function destroy(BookCategory $bookCategory)
    {
        // Use raw DB count to bypass any global scopes
        $bookCount = DB::table('library_books')
            ->where('book_category_id', $bookCategory->id)
            ->count();

        if ($bookCount > 0) {
            return back()->with('error', "⚠️ Cannot delete \"{$bookCategory->name}\" — {$bookCount} book(s) are linked to this category. Please re-assign or delete them first.");
        }

        try {
            // Use DB::table to ensure actual deletion happens
            $deleted = DB::table('book_categories')->where('id', $bookCategory->id)->delete();

            if ($deleted) {
                return back()->with('success', 'Category deleted successfully.');
            } else {
                return back()->with('error', 'Could not delete the category. Please try again.');
            }
        } catch (\Exception $e) {
            Log::error('Category delete failed: ' . $e->getMessage());
            return back()->with('error', 'Failed to delete category: ' . $e->getMessage());
        }
    }
}