<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\SchoolWebsite\Config as WebsiteConfig;
use App\Services\PublicResultService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * School-scoped public result portal (Phase 5).
 *
 * Same methods serve both the slug form (/s/{school_slug}/results) and the
 * custom-domain form (/results); the slug is read from the route so callers
 * never need two code paths.
 */
class PublicResultController extends Controller
{
    public function __construct(private PublicResultService $svc)
    {
    }

    public function landing(Request $request)
    {
        $slug   = $request->route('school_slug');
        $school = $this->svc->resolveSchool($slug);
        $exams  = $this->svc->publicExams($school);

        return view('public.results.landing', compact('school', 'exams', 'slug') + [
            'brand' => $this->brandColor($school),
        ]);
    }

    /**
     * Primary brand colour the school picked in the Website Builder, so the
     * standalone result portal matches their public site instead of showing a
     * generic theme. Falls back to the portal's default green when the school
     * has no builder website (or no colour set).
     */
    private function brandColor(School $school): string
    {
        $scheme = WebsiteConfig::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->value('color_scheme'); // cast to array by the model

        $hex = is_array($scheme) ? ($scheme['primary'] ?? null) : null;

        return (is_string($hex) && preg_match('/^#[0-9a-fA-F]{3,8}$/', $hex))
            ? $hex
            : '#1a5c1a';
    }

    public function lookup(Request $request)
    {
        $slug   = $request->route('school_slug');
        $school = $this->svc->resolveSchool($slug);

        $request->validate([
            'exam_id'      => 'required|integer',
            'admission_no' => 'required|string|max:100',
            'dob'          => 'required|date',
        ]);

        // Per-(school + admission) lockout to stop DOB brute-forcing one student.
        $key = 'pubresult:' . $school->id . ':' . Str::lower(trim($request->admission_no));
        if (RateLimiter::tooManyAttempts($key, 6)) {
            return back()->withInput()->with('lookup_error',
                'Too many attempts. Please wait a while and try again.');
        }
        RateLimiter::hit($key, 3600);

        $res = $this->svc->lookup($school, (int) $request->exam_id, $request->admission_no, $request->dob);

        // Audit every attempt (server-side only).
        Log::info('Public result lookup', [
            'school_id'    => $school->id,
            'exam_id'      => $request->exam_id,
            'admission_no' => $request->admission_no,
            'ip'           => $request->ip(),
            'ok'           => $res['ok'],
            'reason'       => $res['reason'],
        ]);

        if (!$res['ok']) {
            // Uniform message for every failure mode — no enumeration.
            return back()->withInput()->with('lookup_error',
                'No matching published result was found. Please check the admission number and date of birth, or contact the school office.');
        }

        RateLimiter::clear($key);

        return view('public.results.show', [
            'r'     => $res['result'],
            'slug'  => $slug,
            'brand' => $this->brandColor($school),
        ]);
    }

    public function summary(Request $request, $exam)
    {
        $slug   = $request->route('school_slug');
        $school = $this->svc->resolveSchool($slug);

        $data = $this->svc->summary($school, (int) $exam);
        if (!$data) {
            abort(404, 'Result summary not available.');
        }

        return view('public.results.summary', compact('school', 'data', 'slug') + [
            'brand' => $this->brandColor($school),
        ]);
    }
}
