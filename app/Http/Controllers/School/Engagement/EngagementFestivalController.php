<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Engagement;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\EngagementSetting;
use App\Models\FestivalCalendarEntry;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Festival Greetings: the calendar of festivals a school can auto-greet on
 * (platform master rows + the school's own days), and a form to add its own.
 * The actual auto-send is gated by EngagementSetting (festivals_enabled +
 * festival design + send time) — this screen manages WHICH days.
 */
class EngagementFestivalController extends Controller
{
    public function index(): View
    {
        $schoolId = auth()->user()->school_id;
        $school = auth()->user()->school;
        $tz = $school->timezone ?: config('app.timezone', 'UTC');
        $today = Carbon::today($tz);

        $entries = FestivalCalendarEntry::forSchool($schoolId)->active()->get();

        // Annotate each with its next occurrence, then sort soonest-first.
        $upcoming = $entries
            ->map(function (FestivalCalendarEntry $e) use ($today) {
                $next = $this->nextOccurrence($e, $today);
                return [
                    'entry' => $e,
                    'next'  => $next,
                    'days'  => $next ? (int) $today->diffInDays($next) : null,
                    'own'   => $e->school_id !== null,
                ];
            })
            ->filter(fn ($r) => $r['next'] !== null)
            ->sortBy('days')
            ->values();

        $setting = EngagementSetting::firstOrNew(['school_id' => $schoolId]);

        // Festival designs for the per-festival quick "Card" action + the default.
        $festivalDesigns = Certificate::where('category', 'festival_banner')->orderBy('name')->get(['id', 'name']);
        $defaultFestivalId = $setting->festival_certificate_id;

        return view('school.engagement.festivals.index', compact(
            'upcoming', 'setting', 'today', 'festivalDesigns', 'defaultFestivalId'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $schoolId = auth()->user()->school_id;

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'date' => 'required|date',
        ]);

        FestivalCalendarEntry::create([
            'school_id' => $schoolId,
            'name'      => $validated['name'],
            'slug'      => Str::slug($validated['name']) . '-' . $schoolId . '-' . uniqid(),
            'date'      => $validated['date'],
            'is_active' => true,
        ]);

        return redirect()->route('school.engagement.festivals.index')
            ->with('success', 'Festival added to your calendar.');
    }

    public function destroy(FestivalCalendarEntry $festival): RedirectResponse
    {
        // Only a school's own entries may be removed — never a platform master row.
        if ($festival->school_id !== auth()->user()->school_id) {
            abort(403);
        }

        $festival->delete();

        return redirect()->route('school.engagement.festivals.index')
            ->with('success', 'Festival removed.');
    }

    /** Next date this festival occurs on or after $today. */
    private function nextOccurrence(FestivalCalendarEntry $e, Carbon $today): ?Carbon
    {
        // Movable: pick the earliest observed date >= today.
        if (is_array($e->observed_dates) && $e->observed_dates) {
            $future = collect($e->observed_dates)
                ->map(fn ($d) => Carbon::parse($d))
                ->filter(fn ($d) => $d->gte($today))
                ->sort()
                ->first();

            return $future ?: null;
        }

        // Fixed: this year's month-day, rolling to next year if already passed.
        if ($e->date) {
            $next = $e->date->copy()->year($today->year);
            if ($next->lt($today)) {
                $next->addYear();
            }
            return $next;
        }

        return null;
    }
}
