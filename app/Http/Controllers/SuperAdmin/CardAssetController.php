<?php

declare(strict_types=1);

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Concerns\ManagesCardAssets;
use App\Http\Controllers\Controller;
use App\Models\CardAsset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Superadmin-managed GLOBAL Card Designer uploads (Phase 4 E6): assets stored
 * with school_id = null, offered to every school's Uploads library.
 */
class CardAssetController extends Controller
{
    use ManagesCardAssets;

    public function index(): JsonResponse
    {
        $assets = CardAsset::whereNull('school_id')
            ->latest()
            ->get()
            ->map(fn (CardAsset $a) => $this->assetPayload($a, true));

        return response()->json(['assets' => $assets]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->validateUpload($request);
        $asset = $this->persistUpload($request, null); // null = global

        return response()->json(['asset' => $this->assetPayload($asset, true)], 201);
    }

    public function data(CardAsset $asset): JsonResponse
    {
        abort_unless($asset->school_id === null, 403);

        return response()->json(['data_url' => $this->assetDataUri($asset)]);
    }

    public function destroy(CardAsset $asset): JsonResponse
    {
        // Superadmin manages global assets only.
        abort_unless($asset->school_id === null, 403);

        $this->deleteAsset($asset);

        return response()->json(['ok' => true]);
    }
}
