<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\FeeDeposit;
use App\Models\KnowledgeBase\KbArticle;
use App\Models\StudentAttendance;
use App\Models\Setting;
use App\Services\KnowledgeBase\ChatbotService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class AiDataController extends Controller
{
    // =========================================================================
    // DATA APIs — Structured endpoints for AI function-calling
    // =========================================================================

    /**
     * GET /api/v1/ai/school-info
     * Returns basic school information for AI context.
     */
    public function schoolInfo(): JsonResponse
    {
        $user   = Auth::user();
        $school = $user->school;

        $currentSession = AcademicSession::where('school_id', $school->id)
            ->where('is_current', true)
            ->first();

        return response()->json([
            'data' => [
                'school_name'      => $school->name,
                'address'          => $school->address ?? '',
                'phone'            => $school->phone ?? '',
                'email'            => $school->email ?? '',
                'current_session'  => $currentSession?->name ?? 'N/A',
                'total_students'   => $currentSession ? $currentSession->students()->count() : 0,
                'total_staff'      => $school->staff()->count(),
                'currency_symbol'  => school_currency_symbol($school),
            ],
        ]);
    }

    /**
     * GET /api/v1/ai/attendance/today
     * Returns today's attendance summary.
     */
    public function attendanceToday(): JsonResponse
    {
        $school = Auth::user()->school;
        $today  = Carbon::today();

        $total   = StudentAttendance::where('school_id', $school->id)
            ->whereDate('attendance_date', $today)
            ->distinct('student_id')
            ->count();

        $present = StudentAttendance::where('school_id', $school->id)
            ->whereDate('attendance_date', $today)
            ->where('status', 'Present')
            ->count();

        $absent  = StudentAttendance::where('school_id', $school->id)
            ->whereDate('attendance_date', $today)
            ->where('status', 'Absent')
            ->count();

        $late    = StudentAttendance::where('school_id', $school->id)
            ->whereDate('attendance_date', $today)
            ->where('status', 'Late')
            ->count();

        return response()->json([
            'data' => [
                'date'       => $today->toDateString(),
                'total'      => $total,
                'present'    => $present,
                'absent'     => $absent,
                'late'       => $late,
                'percentage' => $total > 0 ? round(($present / $total) * 100, 1) : 0,
            ],
        ]);
    }

    /**
     * GET /api/v1/ai/fees/summary
     * Returns fee collection summary.
     */
    public function feesSummary(): JsonResponse
    {
        $school      = Auth::user()->school;
        $today       = Carbon::today();
        $monthStart  = Carbon::now()->startOfMonth();

        $collectedToday = (float) FeeDeposit::where('school_id', $school->id)
            ->whereDate('payment_date', $today)
            ->sum('amount');

        $collectedMonth = (float) FeeDeposit::where('school_id', $school->id)
            ->where('payment_date', '>=', $monthStart)
            ->sum('amount');

        $totalPending = (float) $school->students()
            ->withSum('studentFees', 'due_amount')
            ->get()
            ->sum('student_fees_sum_due_amount');

        return response()->json([
            'data' => [
                'currency_symbol'         => school_currency_symbol($school),
                'collected_today'         => $collectedToday,
                'collected_this_month'    => $collectedMonth,
                'total_pending'           => $totalPending,
            ],
        ]);
    }

    /**
     * GET /api/v1/ai/students/stats
     * Returns student enrollment statistics.
     */
    public function studentStats(): JsonResponse
    {
        $school = Auth::user()->school;

        $currentSession = AcademicSession::where('school_id', $school->id)
            ->where('is_current', true)
            ->first();

        $students = $currentSession
            ? $currentSession->students()->with('currentSession')->get()
            : collect();

        // Class-wise breakdown
        $classWise = $students->groupBy(function ($s) {
            $sess = $s->currentSession;
            return $sess ? ($sess->schoolClass->name ?? 'Unknown') : 'Unknown';
        })->map->count()->sortKeys();

        // Gender split
        $genderSplit = $students->groupBy('gender')->map->count();

        return response()->json([
            'data' => [
                'total_enrolled' => $students->count(),
                'class_wise'     => $classWise,
                'gender_split'   => $genderSplit,
            ],
        ]);
    }

    /**
     * GET /api/v1/ai/kb/search?q=
     * Search knowledge base articles. Returns top 5 matches.
     */
    public function kbSearch(Request $request): JsonResponse
    {
        $query = $request->get('q', '');

        if (strlen($query) < 2) {
            return response()->json(['data' => []]);
        }

        $school = Auth::user()->school;

        $articles = KbArticle::where('status', 'published')
            ->where(function ($q) use ($school) {
                $q->where('school_id', $school->id)
                  ->orWhereNull('school_id');
            })
            ->where(function ($q) use ($query) {
                $q->where('title', 'LIKE', "%{$query}%")
                  ->orWhere('content', 'LIKE', "%{$query}%");
            })
            ->select(['id', 'title', 'excerpt', 'slug'])
            ->limit(5)
            ->get();

        return response()->json(['data' => $articles]);
    }

    // =========================================================================
    // AI CHAT PROXY — Paid mode (Gemini / ChatGPT)
    // =========================================================================

    /**
     * POST /api/v1/ai/chat/proxy
     * Proxies a chat request to the configured AI provider.
     */
    public function chatProxy(Request $request, ChatbotService $chatbotService): JsonResponse
    {
        $request->validate([
            'message'         => 'required|string|max:2000',
            'conversation_id' => 'nullable|integer',
        ]);

        $user   = Auth::user();
        $school = $user->school;

        // Check if AI is enabled
        $aiEnabled = Setting::where('key', 'ai_enabled')->value('value');
        if ($aiEnabled !== 'true' && $aiEnabled !== '1') {
            return response()->json([
                'error'   => true,
                'message' => 'AI assistant is not enabled. Contact your platform administrator.',
            ], 403);
        }

        $aiMode = Setting::where('key', 'ai_mode')->value('value') ?? 'local';

        if ($aiMode === 'local') {
            return response()->json([
                'error'   => true,
                'message' => 'AI is configured for local (client-side) mode. No server proxy needed.',
            ], 400);
        }

        try {
            $result = $chatbotService->proxyToAi(
                userMessage:    $request->input('message'),
                user:           $user,
                schoolId:       $school->id,
                conversationId: $request->input('conversation_id'),
            );

            return response()->json([
                'data' => $result,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error'   => true,
                'message' => 'AI request failed: ' . $e->getMessage(),
            ], 500);
        }
    }
}
