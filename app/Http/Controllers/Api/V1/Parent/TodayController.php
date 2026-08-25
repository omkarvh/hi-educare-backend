<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Services\Parent\TodayService;
use App\Traits\AuthorizesParentStudent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The parent app's "Today" screen — one call for the whole home tab.
 *
 * Replaces what would otherwise be six round-trips on app open (fees, homework,
 * notices, surveys, PTM, attendance). All band logic lives in {@see TodayService};
 * this controller only authorises the child and hands back the payload.
 *
 * The response always carries `moment` and `from_school`, currently null and [].
 * They are part of the frozen contract so the Engagement module can fill them
 * without an app release — see docs/gaps/parent-app-home-navigation-plan.md.
 */
class TodayController extends Controller
{
    use AuthorizesParentStudent;

    public function index(Request $request, TodayService $today): JsonResponse
    {
        $request->validate(['student_id' => 'required|integer']);

        $student = $this->authorizeStudent($request, ['currentSession', 'school']);

        return response()->json([
            'data' => $today->build($student, $request->user()),
        ]);
    }
}
