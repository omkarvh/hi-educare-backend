<?php

namespace App\Services\KnowledgeBase;

use App\Exceptions\KnowledgeBaseException;
use App\Models\KnowledgeBase\KbCategory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CategoryService
{
    /**
     * Get categories as tree structure for a given scope.
     */
    public function getCategoryTree(?int $schoolId = null, ?string $visibleTo = null): Collection
    {
        $query = KbCategory::with('children')
            ->roots()
            ->orderBy('sort_order');

        if ($schoolId) {
            $query->forSchool($schoolId);
        } else {
            $query->global();
        }

        if ($visibleTo) {
            $query->visibleTo($visibleTo);
        }

        $query->active();

        return $query->get();
    }

    /**
     * Get all categories as flat list (for dropdowns).
     */
    public function getCategoriesFlat(?int $schoolId = null): Collection
    {
        $query = KbCategory::orderBy('sort_order');

        if ($schoolId) {
            $query->forSchool($schoolId);
        } else {
            $query->global();
        }

        return $query->get();
    }

    /**
     * Create a new category.
     */
    public function createCategory(array $data, ?int $schoolId = null): KbCategory
    {
        $slug = $this->generateUniqueSlug($data['name'], $schoolId);

        $category = KbCategory::create([
            'school_id'   => $schoolId,
            'parent_id'   => $data['parent_id'] ?? null,
            'name'        => $data['name'],
            'slug'        => $slug,
            'icon'        => $data['icon'] ?? null,
            'description' => $data['description'] ?? null,
            'sort_order'  => $data['sort_order'] ?? 0,
            'is_active'   => $data['is_active'] ?? true,
            'visibility'  => $data['visibility'] ?? 'public',
        ]);

        Log::info('KB Category created', ['id' => $category->id, 'name' => $category->name]);

        return $category;
    }

    /**
     * Update an existing category.
     */
    public function updateCategory(KbCategory $category, array $data): KbCategory
    {
        $updateData = [];

        if (isset($data['name'])) {
            $updateData['name'] = $data['name'];
            if ($data['name'] !== $category->name) {
                $updateData['slug'] = $this->generateUniqueSlug($data['name'], $category->school_id, $category->id);
            }
        }

        foreach (['parent_id', 'icon', 'description', 'sort_order', 'is_active', 'visibility'] as $field) {
            if (array_key_exists($field, $data)) {
                $updateData[$field] = $data[$field];
            }
        }

        // Prevent circular parent reference
        if (isset($updateData['parent_id']) && $updateData['parent_id'] == $category->id) {
            throw new KnowledgeBaseException(
                KnowledgeBaseException::VALIDATION,
                'A category cannot be its own parent.'
            );
        }

        $category->update($updateData);

        Log::info('KB Category updated', ['id' => $category->id, 'name' => $category->name]);

        return $category->fresh();
    }

    /**
     * Delete a category (move articles to uncategorized).
     */
    public function deleteCategory(KbCategory $category): bool
    {
        return DB::transaction(function () use ($category) {
            // Move child categories to parent (or root)
            KbCategory::where('parent_id', $category->id)
                ->update(['parent_id' => $category->parent_id]);

            // Uncategorize articles
            $category->articles()->update(['category_id' => null]);

            Log::info('KB Category deleted', ['id' => $category->id, 'name' => $category->name]);

            return $category->delete();
        });
    }

    /**
     * Reorder categories.
     */
    public function reorder(array $orderedIds): void
    {
        foreach ($orderedIds as $index => $id) {
            KbCategory::where('id', $id)->update(['sort_order' => $index]);
        }
    }

    // =========================================================================
    // PRIVATE HELPERS
    // =========================================================================

    private function generateUniqueSlug(string $name, ?int $schoolId, ?int $excludeId = null): string
    {
        $baseSlug = Str::slug($name);
        $slug = $baseSlug;
        $counter = 1;

        while (true) {
            $query = KbCategory::where('slug', $slug)
                ->where(function ($q) use ($schoolId) {
                    if ($schoolId) {
                        $q->where('school_id', $schoolId);
                    } else {
                        $q->whereNull('school_id');
                    }
                });

            if ($excludeId) {
                $query->where('id', '!=', $excludeId);
            }

            if (!$query->exists()) {
                break;
            }

            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
