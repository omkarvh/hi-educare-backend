<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Services\BrandingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Public, unauthenticated branding endpoint for the mobile apps.
 *
 * Pre-login the app has no school context → it gets the PLATFORM brand. Once the
 * app knows its school_id (from the login/`/me` response) it may pass
 * `?school_id=` to get the resolved per-school brand. An unknown/invalid id is
 * NOT an error — it simply falls back to the platform brand (branding is
 * presentation-only, see plan §0 N4). This endpoint always returns 200 with a
 * complete payload, or 304 when the client's ETag still matches.
 */
class BrandingController extends Controller
{
    public function index(Request $request, BrandingService $branding): JsonResponse|Response
    {
        $school = null;
        $schoolId = $request->query('school_id');
        if ($schoolId !== null && $schoolId !== '') {
            // find() (not findOrFail): a bad id degrades to platform brand, never 404s.
            $school = School::find($schoolId);
        }

        $payload = $branding->resolveCached($school);

        $etag = '"' . md5((string) json_encode($payload)) . '"';
        if (trim($request->headers->get('If-None-Match', '')) === $etag) {
            return response('', 304)->header('ETag', $etag);
        }

        return response()->json($payload)
            ->header('Cache-Control', 'public, max-age=3600')
            ->header('ETag', $etag);
    }
}
