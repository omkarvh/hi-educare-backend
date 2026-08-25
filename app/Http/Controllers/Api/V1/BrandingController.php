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
 *
 * `?app=parent|staff|driver` selects the per-app brand (see
 * docs/per-app-branding-plan.md). It is OPTIONAL and unvalidated by design:
 * app builds already in the field predate it and send nothing, and an unknown
 * value must degrade to the shared base brand rather than 4xx — same rule as a
 * bad school_id. The ETag is derived from the payload, so it varies per app for
 * free; the resolver's cache key carries the app so one app cannot serve
 * another's brand.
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

        $app = $request->query('app');

        $payload = $branding->resolveCached($school, is_string($app) ? $app : null);

        $etag = '"' . md5((string) json_encode($payload)) . '"';
        if (trim($request->headers->get('If-None-Match', '')) === $etag) {
            return response('', 304)->header('ETag', $etag);
        }

        return response()->json($payload)
            ->header('Cache-Control', 'public, max-age=3600')
            ->header('ETag', $etag);
    }
}
