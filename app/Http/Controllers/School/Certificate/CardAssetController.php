<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Certificate;

use App\Http\Controllers\Concerns\ManagesCardAssets;
use App\Http\Controllers\Controller;
use App\Models\CardAsset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * School-scoped Card Designer uploads (Phase 4 E6). A school sees its own uploads
 * plus every global (superadmin) asset, but can only delete its own.
 */
class CardAssetController extends Controller
{
    use ManagesCardAssets;

    public function index(): JsonResponse
    {
        $schoolId = (int) auth()->user()->school_id;

        $assets = CardAsset::where(fn ($q) => $q->where('school_id', $schoolId)->orWhereNull('school_id'))
            ->latest()
            ->get()
            ->map(fn (CardAsset $a) => $this->assetPayload($a, $a->school_id !== null && (int) $a->school_id === $schoolId));

        return response()->json(['assets' => $assets]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->validateUpload($request);
        $asset = $this->persistUpload($request, (int) auth()->user()->school_id);

        return response()->json(['asset' => $this->assetPayload($asset, true)], 201);
    }

    public function data(CardAsset $asset): JsonResponse
    {
        // Visible to this school if it's the school's own asset or a global one.
        $schoolId = (int) auth()->user()->school_id;
        abort_if($asset->school_id !== null && (int) $asset->school_id !== $schoolId, 403);

        return response()->json(['data_url' => $this->assetDataUri($asset)]);
    }

    public function destroy(CardAsset $asset): JsonResponse
    {
        // A school may only delete its own uploads — never a global asset.
        abort_if($asset->school_id === null || (int) $asset->school_id !== (int) auth()->user()->school_id, 403);

        $this->deleteAsset($asset);

        return response()->json(['ok' => true]);
    }
}
