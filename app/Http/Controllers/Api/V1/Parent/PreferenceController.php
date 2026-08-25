<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Parent-app personalisation that must outlive the device — currently just the
 * "Pinned" home shortcuts (P4). Stored per user so they follow the parent to a
 * new phone and survive a reinstall; Recently-used stays device-local.
 */
class PreferenceController extends Controller
{
    /** Keep this in step with kMaxPinnedFeatures in the app. */
    private const MAX_PINNED = 6;

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'pinned_features' => ['present', 'array'],
            'pinned_features.*' => ['string', 'max:64'],
        ]);

        $user = $request->user();
        // Cap defensively; the app enforces the same limit but the server owns
        // the stored value.
        $user->parent_pinned_features = array_slice(
            array_values(array_unique($data['pinned_features'])),
            0,
            self::MAX_PINNED,
        );
        $user->save();

        return response()->json([
            'data' => ['pinned_features' => $user->parent_pinned_features],
        ]);
    }
}
