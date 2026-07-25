<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use App\Models\CardAsset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Shared upload/list/delete plumbing for the Card Designer's Uploads library
 * (Phase 4 E6), used by both the school and superadmin asset controllers.
 */
trait ManagesCardAssets
{
    protected function assetPayload(CardAsset $asset, bool $canDelete): array
    {
        return [
            'id'         => $asset->id,
            'name'       => $asset->name,
            'type'       => $asset->type,
            'url'        => $asset->url,
            'scope'      => $asset->isGlobal() ? 'global' : 'school',
            'can_delete' => $canDelete,
        ];
    }

    protected function validateUpload(Request $request): void
    {
        $request->validate([
            // image rule + explicit mimes deliberately excludes SVG (no inline-script risk).
            'file' => 'required|image|mimes:png,jpg,jpeg,webp|max:2048',
            'type' => 'nullable|in:image,logo,signature',
        ]);
    }

    protected function persistUpload(Request $request, ?int $schoolId): CardAsset
    {
        $file = $request->file('file');
        $dir  = 'card-assets/' . ($schoolId ?? 'global');
        $path = $file->storeAs($dir, uniqid('asset_', true) . '.' . $file->extension(), 'public');

        return CardAsset::create([
            'school_id'  => $schoolId,
            'type'       => $request->input('type', 'image'),
            'name'       => $this->cleanAssetName($file->getClientOriginalName()),
            'path'       => $path,
            'disk'       => 'public',
            'mime'       => $file->getMimeType(),
            'size'       => $file->getSize(),
            'created_by' => auth()->id(),
        ]);
    }

    protected function cleanAssetName(string $original): string
    {
        $name = pathinfo($original, PATHINFO_FILENAME);
        return Str::limit(trim($name) ?: 'Upload', 60, '');
    }

    protected function deleteAsset(CardAsset $asset): void
    {
        Storage::disk($asset->disk ?: 'public')->delete($asset->path);
        $asset->delete();
    }

    /**
     * Read the asset off its disk and return a base64 data URI. Served from a
     * same-origin app route so the designer never has to cross-origin fetch the
     * (possibly different-host or cloud) storage URL — that would be CORS-blocked
     * even though the <img> thumbnail loads fine.
     */
    protected function assetDataUri(CardAsset $asset): string
    {
        $disk = Storage::disk($asset->disk ?: 'public');
        abort_unless($disk->exists($asset->path), 404);

        return 'data:' . ($asset->mime ?: 'image/png') . ';base64,' . base64_encode($disk->get($asset->path));
    }
}
