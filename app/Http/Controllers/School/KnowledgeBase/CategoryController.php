<?php

namespace App\Http\Controllers\School\KnowledgeBase;

use App\Http\Controllers\Controller;
use App\Models\KnowledgeBase\KbCategory;
use App\Services\KnowledgeBase\CategoryService;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function __construct(
        protected CategoryService $categoryService
    ) {}

    /**
     * Display school categories (includes global read-only).
     */
    public function index()
    {
        $schoolId = auth()->user()->school_id;

        // School's own categories
        $ownCategories = KbCategory::ownedBySchool($schoolId)
            ->with('children')
            ->roots()
            ->orderBy('sort_order')
            ->get();

        // Global categories (read-only)
        $globalCategories = KbCategory::global()
            ->active()
            ->with('children')
            ->roots()
            ->orderBy('sort_order')
            ->get();

        return view('school.knowledge-base.categories.index', compact('ownCategories', 'globalCategories'));
    }

    /**
     * Show the form for creating a new category.
     */
    public function create()
    {
        $schoolId = auth()->user()->school_id;
        $parentCategories = KbCategory::ownedBySchool($schoolId)->orderBy('name')->get();

        return view('school.knowledge-base.categories.create-edit', [
            'category' => null,
            'parentCategories' => $parentCategories,
        ]);
    }

    /**
     * Store a newly created category.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:255',
            'parent_id'   => 'nullable|exists:kb_categories,id',
            'icon'        => 'nullable|string|max:100',
            'description' => 'nullable|string|max:1000',
            'sort_order'  => 'nullable|integer|min:0',
            'is_active'   => 'nullable|boolean',
            'visibility'  => 'required|in:public,staff,admin',
        ]);

        $schoolId = auth()->user()->school_id;

        // Validate parent belongs to same school
        if (!empty($data['parent_id'])) {
            $parent = KbCategory::find($data['parent_id']);
            if ($parent && $parent->school_id !== $schoolId) {
                return back()->withErrors(['parent_id' => 'Invalid parent category.'])->withInput();
            }
        }

        $this->categoryService->createCategory($data, $schoolId);

        return redirect()
            ->route('school.knowledge-base.categories.index')
            ->with('success', 'Category created successfully.');
    }

    /**
     * Show the form for editing the specified category.
     */
    public function edit(KbCategory $category)
    {
        $schoolId = auth()->user()->school_id;

        // Ensure school owns this category
        if ($category->school_id !== $schoolId) {
            abort(403, 'You do not have access to this category.');
        }

        $parentCategories = KbCategory::ownedBySchool($schoolId)
            ->where('id', '!=', $category->id)
            ->orderBy('name')
            ->get();

        return view('school.knowledge-base.categories.create-edit', [
            'category' => $category,
            'parentCategories' => $parentCategories,
        ]);
    }

    /**
     * Update the specified category.
     */
    public function update(Request $request, KbCategory $category)
    {
        $schoolId = auth()->user()->school_id;

        if ($category->school_id !== $schoolId) {
            abort(403, 'You do not have access to this category.');
        }

        $data = $request->validate([
            'name'        => 'required|string|max:255',
            'parent_id'   => 'nullable|exists:kb_categories,id',
            'icon'        => 'nullable|string|max:100',
            'description' => 'nullable|string|max:1000',
            'sort_order'  => 'nullable|integer|min:0',
            'is_active'   => 'nullable|boolean',
            'visibility'  => 'required|in:public,staff,admin',
        ]);

        $this->categoryService->updateCategory($category, $data);

        return redirect()
            ->route('school.knowledge-base.categories.index')
            ->with('success', 'Category updated successfully.');
    }

    /**
     * Remove the specified category.
     */
    public function destroy(KbCategory $category)
    {
        $schoolId = auth()->user()->school_id;

        if ($category->school_id !== $schoolId) {
            abort(403, 'You do not have access to this category.');
        }

        $this->categoryService->deleteCategory($category);

        return redirect()
            ->route('school.knowledge-base.categories.index')
            ->with('success', 'Category deleted successfully.');
    }

    /**
     * Reorder categories via AJAX.
     */
    public function reorder(Request $request)
    {
        $data = $request->validate([
            'order' => 'required|array',
            'order.*' => 'integer|exists:kb_categories,id',
        ]);

        $this->categoryService->reorder($data['order']);

        return response()->json(['success' => true]);
    }
}
