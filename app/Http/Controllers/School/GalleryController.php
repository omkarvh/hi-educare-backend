<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\GalleryAlbum;
use App\Models\GalleryImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class GalleryController extends Controller
{
    // =========================================================================
    // ALBUM CRUD
    // =========================================================================

    /**
     * Display all albums as a card grid.
     */
    public function index(): View
    {
        $albums = GalleryAlbum::withCount('images')
            ->orderBy('sort_order')
            ->orderByDesc('created_at')
            ->get();

        return view('school.gallery.index', compact('albums'));
    }

    /**
     * Show the form for creating a new album.
     */
    public function create(): View
    {
        return view('school.gallery.create');
    }

    /**
     * Store a newly created album.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'is_published' => 'nullable|boolean',
        ]);

        $validated['is_published'] = $request->boolean('is_published', true);
        $validated['created_by']   = Auth::id();

        if ($request->hasFile('cover_image')) {
            $validated['cover_image'] = $this->storeFile(
                $request->file('cover_image'),
                'gallery/' . Auth::user()->school_id . '/covers'
            );
        }

        GalleryAlbum::create($validated);

        // --- Social Media Autopost ---
        if ($request->has('post_to_facebook') || $request->has('post_to_instagram')) {
            $school = Auth::user()->school;
            $album = GalleryAlbum::where('school_id', $school->id)->latest()->first();
            $coverUrl = $album && $album->cover_image
                ? url('storage/' . $album->cover_image)
                : null;

            $socialMessage = "📸 New Gallery: {$validated['title']}\n\n"
                . ($validated['description'] ?? '') . "\n\n"
                . "🏫 " . ($school->name ?? '');

            $fbResult = false;
            $igResult = false;
            $service = app(\App\Services\SocialMediaService::class);

            if ($request->has('post_to_facebook')) {
                $fbResult = $service->postToFacebook($school, $socialMessage, $coverUrl);
            }
            if ($request->has('post_to_instagram') && $coverUrl) {
                $igResult = $service->postToInstagram($school, $socialMessage, $coverUrl);
            }

            if ($album) {
                $album->update(['social_posted_to' => [
                    'facebook'  => $fbResult,
                    'instagram' => $igResult,
                ]]);
            }
        }

        return redirect()
            ->route('school.gallery.index')
            ->with('success', 'Album created successfully.');
    }

    /**
     * Display album detail with all images.
     */
    public function show(GalleryAlbum $album): View
    {
        $this->authorizeSchoolOwnership($album);

        $album->load(['images' => fn($q) => $q->orderBy('sort_order'), 'creator']);
        $imageCount = $album->images->count();

        return view('school.gallery.show', compact('album', 'imageCount'));
    }

    /**
     * Show the form for editing an album.
     */
    public function edit(GalleryAlbum $album): View
    {
        $this->authorizeSchoolOwnership($album);

        return view('school.gallery.edit', compact('album'));
    }

    /**
     * Update the specified album.
     */
    public function update(Request $request, GalleryAlbum $album): RedirectResponse
    {
        $this->authorizeSchoolOwnership($album);

        $validated = $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'is_published' => 'nullable|boolean',
        ]);

        $validated['is_published'] = $request->boolean('is_published', true);

        if ($request->hasFile('cover_image')) {
            // Delete old cover
            if ($album->cover_image) {
                Storage::disk('public')->delete($album->cover_image);
            }
            $validated['cover_image'] = $this->storeFile(
                $request->file('cover_image'),
                'gallery/' . Auth::user()->school_id . '/covers'
            );
        }

        $album->update($validated);

        return redirect()
            ->route('school.gallery.show', $album)
            ->with('success', 'Album updated successfully.');
    }

    /**
     * Delete an album and all its images from DB and storage.
     */
    public function destroy(GalleryAlbum $album): RedirectResponse
    {
        $this->authorizeSchoolOwnership($album);

        try {
            DB::transaction(function () use ($album) {
                // Delete all image files from storage
                foreach ($album->images as $image) {
                    Storage::disk('public')->delete($image->file_path);
                    if ($image->thumbnail_path) {
                        Storage::disk('public')->delete($image->thumbnail_path);
                    }
                }

                // Delete cover image
                if ($album->cover_image) {
                    Storage::disk('public')->delete($album->cover_image);
                }

                // Delete the album directory
                $dirPath = 'gallery/' . $album->school_id . '/' . $album->id;
                Storage::disk('public')->deleteDirectory($dirPath);

                // Cascade delete handles DB records (images are FK-cascaded)
                $album->delete();
            });
        } catch (\Exception $e) {
            Log::error('Gallery album deletion failed: ' . $e->getMessage());
            return redirect()->route('school.gallery.index')
                ->with('error', 'Failed to delete album. Please try again.');
        }

        return redirect()
            ->route('school.gallery.index')
            ->with('success', 'Album and all images deleted successfully.');
    }

    // =========================================================================
    // IMAGE OPERATIONS (AJAX)
    // =========================================================================

    /**
     * Handle multi-image upload via AJAX (Dropzone.js).
     * Accepts a single file per request (Dropzone sends one at a time).
     */
    public function uploadImages(Request $request, GalleryAlbum $album): JsonResponse
    {
        $this->authorizeSchoolOwnership($album);

        $request->validate([
            'file' => 'required|image|mimes:jpeg,png,jpg,webp,gif|max:5120',
        ]);

        try {
            $file = $request->file('file');
            $storagePath = 'gallery/' . $album->school_id . '/' . $album->id;

            $filePath = $this->storeFile($file, $storagePath);

            $maxOrder = $album->images()->max('sort_order') ?? 0;

            $image = $album->images()->create([
                'school_id'   => Auth::user()->school_id,
                'file_path'   => $filePath,
                'file_size'   => $file->getSize(),
                'sort_order'  => $maxOrder + 1,
                'uploaded_by' => Auth::id(),
            ]);

            return response()->json([
                'status'  => 'success',
                'message' => 'Image uploaded successfully.',
                'image'   => [
                    'id'        => $image->id,
                    'url'       => $image->url,
                    'thumb_url' => $image->thumb_url,
                    'caption'   => $image->caption,
                    'file_size' => $this->formatBytes($image->file_size),
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Gallery image upload failed: ' . $e->getMessage());
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to upload image.',
            ], 500);
        }
    }

    /**
     * Delete a single image via AJAX.
     */
    public function destroyImage(GalleryImage $image): JsonResponse
    {
        $this->authorizeSchoolOwnership($image);

        try {
            Storage::disk('public')->delete($image->file_path);
            if ($image->thumbnail_path) {
                Storage::disk('public')->delete($image->thumbnail_path);
            }
            $image->delete();

            return response()->json([
                'status'  => 'success',
                'message' => 'Image deleted successfully.',
            ]);
        } catch (\Exception $e) {
            Log::error('Gallery image deletion failed: ' . $e->getMessage());
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to delete image.',
            ], 500);
        }
    }

    /**
     * Update image caption via AJAX.
     */
    public function updateImageCaption(Request $request, GalleryImage $image): JsonResponse
    {
        $this->authorizeSchoolOwnership($image);

        $validated = $request->validate([
            'caption' => 'nullable|string|max:500',
        ]);

        $image->update(['caption' => $validated['caption']]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Caption updated successfully.',
        ]);
    }

    /**
     * Reorder images within an album via AJAX drag-and-drop.
     */
    public function reorderImages(Request $request, GalleryAlbum $album): JsonResponse
    {
        $this->authorizeSchoolOwnership($album);

        $request->validate([
            'order'   => 'required|array',
            'order.*' => 'integer|exists:gallery_images,id',
        ]);

        DB::transaction(function () use ($request, $album) {
            foreach ($request->order as $position => $imageId) {
                GalleryImage::where('id', $imageId)
                    ->where('gallery_album_id', $album->id)
                    ->update(['sort_order' => $position + 1]);
            }
        });

        return response()->json([
            'status'  => 'success',
            'message' => 'Image order updated successfully.',
        ]);
    }

    // =========================================================================
    // HELPERS
    // =========================================================================

    /**
     * Store an uploaded file with a sanitized, unique name.
     */
    private function storeFile(\Illuminate\Http\UploadedFile $file, string $directory): string
    {
        $safeName = time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
        return $file->storeAs($directory, $safeName, 'public');
    }

    /**
     * Verify that the model belongs to the current user's school.
     */
    private function authorizeSchoolOwnership(GalleryAlbum|GalleryImage $model): void
    {
        if ($model->school_id !== Auth::user()->school_id) {
            abort(403, 'Unauthorized action.');
        }
    }

    /**
     * Format bytes into a human-readable string.
     */
    private function formatBytes(?int $bytes): string
    {
        if (!$bytes) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return round($bytes, 1) . ' ' . $units[$i];
    }
}
