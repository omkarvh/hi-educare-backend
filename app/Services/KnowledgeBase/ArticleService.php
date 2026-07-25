<?php

namespace App\Services\KnowledgeBase;

use App\Exceptions\KnowledgeBaseException;
use App\Models\KnowledgeBase\KbArticle;
use App\Models\KnowledgeBase\KbArticleAttachment;
use App\Models\KnowledgeBase\KbTag;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ArticleService
{
    /**
     * Get paginated articles with filters.
     */
    public function getArticles(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = KbArticle::with(['category', 'author', 'tags']);

        // School scoping
        if (isset($filters['school_id'])) {
            $query->forSchool($filters['school_id']);
        } elseif (isset($filters['global_only']) && $filters['global_only']) {
            $query->global();
        }

        // Status filter
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        // Visibility filter
        if (isset($filters['role'])) {
            $query->visibleTo($filters['role']);
        }

        // Category filter
        if (isset($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        // Search
        if (!empty($filters['search'])) {
            $query->search($filters['search']);
        }

        // Tag filter
        if (!empty($filters['tag'])) {
            $query->whereHas('tags', function ($q) use ($filters) {
                $q->where('slug', $filters['tag']);
            });
        }

        return $query->defaultOrder()->paginate($perPage);
    }

    /**
     * Create a new article.
     */
    public function createArticle(array $data, ?int $schoolId, int $authorId): KbArticle
    {
        return DB::transaction(function () use ($data, $schoolId, $authorId) {
            // Generate unique slug
            $slug = $this->generateUniqueSlug($data['title'], $schoolId);

            $article = KbArticle::create([
                'school_id'   => $schoolId,
                'category_id' => $data['category_id'] ?? null,
                'author_id'   => $authorId,
                'title'       => $data['title'],
                'slug'        => $slug,
                'content'     => $data['content'],
                'excerpt'     => $data['excerpt'] ?? null,
                'status'      => $data['status'] ?? 'draft',
                'visibility'  => $data['visibility'] ?? 'public',
                'is_pinned'   => $data['is_pinned'] ?? false,
                'meta'        => $data['meta'] ?? null,
            ]);

            // Sync tags
            if (!empty($data['tags'])) {
                $this->syncTags($article, $data['tags'], $schoolId);
            }

            // Handle file attachments
            if (!empty($data['attachments'])) {
                $this->handleAttachments($article, $data['attachments']);
            }

            Log::info('KB Article created', ['id' => $article->id, 'title' => $article->title, 'school_id' => $schoolId]);

            return $article->load(['category', 'author', 'tags', 'attachments']);
        });
    }

    /**
     * Update an existing article.
     */
    public function updateArticle(KbArticle $article, array $data): KbArticle
    {
        return DB::transaction(function () use ($article, $data) {
            $updateData = array_filter([
                'category_id' => $data['category_id'] ?? $article->category_id,
                'title'       => $data['title'] ?? $article->title,
                'content'     => $data['content'] ?? $article->content,
                'excerpt'     => $data['excerpt'] ?? $article->excerpt,
                'status'      => $data['status'] ?? $article->status,
                'visibility'  => $data['visibility'] ?? $article->visibility,
                'is_pinned'   => $data['is_pinned'] ?? $article->is_pinned,
                'meta'        => $data['meta'] ?? $article->meta,
            ], fn($v) => $v !== null);

            // Regenerate slug if title changed
            if (isset($data['title']) && $data['title'] !== $article->title) {
                $updateData['slug'] = $this->generateUniqueSlug($data['title'], $article->school_id, $article->id);
            }

            $article->update($updateData);

            // Sync tags if provided
            if (isset($data['tags'])) {
                $this->syncTags($article, $data['tags'], $article->school_id);
            }

            // Handle new attachments
            if (!empty($data['attachments'])) {
                $this->handleAttachments($article, $data['attachments']);
            }

            // Remove attachments if specified
            if (!empty($data['remove_attachments'])) {
                $this->removeAttachments($data['remove_attachments']);
            }

            Log::info('KB Article updated', ['id' => $article->id, 'title' => $article->title]);

            return $article->fresh(['category', 'author', 'tags', 'attachments']);
        });
    }

    /**
     * Delete an article (soft delete).
     */
    public function deleteArticle(KbArticle $article): bool
    {
        return DB::transaction(function () use ($article) {
            // Delete physical attachment files
            foreach ($article->attachments as $attachment) {
                Storage::disk('public')->delete($attachment->file_path);
            }
            $article->attachments()->delete();
            $article->tags()->detach();
            $article->feedback()->delete();

            Log::info('KB Article deleted', ['id' => $article->id, 'title' => $article->title]);

            return $article->delete();
        });
    }

    /**
     * Increment view count with session-based debouncing.
     */
    public function trackView(KbArticle $article, string $sessionKey): void
    {
        $cacheKey = "kb_view_{$article->id}_{$sessionKey}";

        if (!cache()->has($cacheKey)) {
            $article->incrementViewCount();
            cache()->put($cacheKey, true, now()->addMinutes(30));
        }
    }

    /**
     * Submit feedback for an article.
     */
    public function submitFeedback(KbArticle $article, int $userId, bool $isHelpful, ?string $comment = null): void
    {
        $article->feedback()->updateOrCreate(
            ['user_id' => $userId],
            [
                'is_helpful' => $isHelpful,
                'comment'    => $comment,
            ]
        );
    }

    // =========================================================================
    // PRIVATE HELPERS
    // =========================================================================

    /**
     * Generate a unique slug for the article.
     */
    private function generateUniqueSlug(string $title, ?int $schoolId, ?int $excludeId = null): string
    {
        $baseSlug = Str::slug($title);
        $slug = $baseSlug;
        $counter = 1;

        while (true) {
            $query = KbArticle::withTrashed()
                ->where('slug', $slug)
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

    /**
     * Sync tags for an article, creating new tags if needed.
     */
    private function syncTags(KbArticle $article, array $tagNames, ?int $schoolId): void
    {
        $tagIds = [];

        foreach ($tagNames as $tagName) {
            $tagName = trim($tagName);
            if (empty($tagName)) continue;

            $tag = KbTag::firstOrCreate(
                ['slug' => Str::slug($tagName), 'school_id' => $schoolId],
                ['name' => $tagName]
            );
            $tagIds[] = $tag->id;
        }

        $article->tags()->sync($tagIds);
    }

    /**
     * Handle file attachments for an article.
     */
    private function handleAttachments(KbArticle $article, array $files): void
    {
        foreach ($files as $file) {
            if (!($file instanceof UploadedFile)) {
                continue;
            }

            try {
                $path = $file->store('knowledge-base/attachments/' . $article->id, 'public');

                KbArticleAttachment::create([
                    'article_id' => $article->id,
                    'file_path'  => $path,
                    'file_name'  => $file->getClientOriginalName(),
                    'file_type'  => $file->getMimeType(),
                    'file_size'  => $file->getSize(),
                ]);
            } catch (\Exception $e) {
                Log::error('KB Attachment upload failed', [
                    'article_id' => $article->id,
                    'file'       => $file->getClientOriginalName(),
                    'error'      => $e->getMessage(),
                ]);
                throw KnowledgeBaseException::uploadFailed($e->getMessage());
            }
        }
    }

    /**
     * Remove specific attachments by IDs.
     */
    private function removeAttachments(array $attachmentIds): void
    {
        $attachments = KbArticleAttachment::whereIn('id', $attachmentIds)->get();

        foreach ($attachments as $attachment) {
            Storage::disk('public')->delete($attachment->file_path);
            $attachment->delete();
        }
    }
}
