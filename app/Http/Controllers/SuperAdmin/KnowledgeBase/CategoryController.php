<?php

namespace App\Http\Controllers\SuperAdmin\KnowledgeBase;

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
     * Display all global categories.
     */
    public function index()
    {
        $categories = KbCategory::global()
            ->with('children')
            ->roots()
            ->orderBy('sort_order')
            ->get();

        return view('superadmin.knowledge-base.categories.index', compact('categories'));
    }

    /**
     * Show the form for creating a new category.
     */
    public function create()
    {
        $parentCategories = KbCategory::global()->orderBy('name')->get();
        return view('superadmin.knowledge-base.categories.create-edit', [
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

        $this->categoryService->createCategory($data, null); // null = global

        return redirect()
            ->route('superadmin.knowledge-base.categories.index')
            ->with('success', 'Category created successfully.');
    }

    /**
     * Show the form for editing the specified category.
     */
    public function edit(KbCategory $category)
    {
        $parentCategories = KbCategory::global()
            ->where('id', '!=', $category->id)
            ->orderBy('name')
            ->get();

        return view('superadmin.knowledge-base.categories.create-edit', [
            'category' => $category,
            'parentCategories' => $parentCategories,
        ]);
    }

    /**
     * Update the specified category.
     */
    public function update(Request $request, KbCategory $category)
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

        $this->categoryService->updateCategory($category, $data);

        return redirect()
            ->route('superadmin.knowledge-base.categories.index')
            ->with('success', 'Category updated successfully.');
    }

    /**
     * Remove the specified category.
     */
    public function destroy(KbCategory $category)
    {
        $this->categoryService->deleteCategory($category);

        return redirect()
            ->route('superadmin.knowledge-base.categories.index')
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
