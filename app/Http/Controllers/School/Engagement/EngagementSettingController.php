<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Engagement;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\EngagementSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Per-school Engagement auto-send configuration: which birthday/festival designs
 * go out, whether each is enabled, and the daily send time (school timezone).
 */
class EngagementSettingController extends Controller
{
    public function edit(): View
    {
        $schoolId = auth()->user()->school_id;
        $setting = EngagementSetting::firstOrNew(['school_id' => $schoolId]);

        $birthdayDesigns = Certificate::where('category', 'birthday_card')->orderBy('name')->get();
        $festivalDesigns = Certificate::where('category', 'festival_banner')->orderBy('name')->get();

        return view('school.engagement.settings.edit', compact('setting', 'birthdayDesigns', 'festivalDesigns'));
    }

    public function update(Request $request): RedirectResponse
    {
        $schoolId = auth()->user()->school_id;

        $validated = $request->validate([
            'birthday_students_enabled'       => 'nullable|boolean',
            'birthday_staff_enabled'          => 'nullable|boolean',
            'festivals_enabled'               => 'nullable|boolean',
            'send_time'                       => 'required|date_format:H:i',
            'birthday_student_certificate_id' => [
                'nullable',
                Rule::exists('certificates', 'id')->where('school_id', $schoolId)->where('category', 'birthday_card'),
            ],
            'birthday_staff_certificate_id'   => [
                'nullable',
                Rule::exists('certificates', 'id')->where('school_id', $schoolId)->where('category', 'birthday_card'),
            ],
            'festival_certificate_id'         => [
                'nullable',
                Rule::exists('certificates', 'id')->where('school_id', $schoolId)->where('category', 'festival_banner'),
            ],
        ]);

        $setting = EngagementSetting::firstOrNew(['school_id' => $schoolId]);
        $setting->fill([
            'school_id'                       => $schoolId,
            'birthday_students_enabled'       => $request->boolean('birthday_students_enabled'),
            'birthday_staff_enabled'          => $request->boolean('birthday_staff_enabled'),
            'festivals_enabled'               => $request->boolean('festivals_enabled'),
            'send_time'                       => $validated['send_time'],
            'birthday_student_certificate_id' => $validated['birthday_student_certificate_id'] ?? null,
            'birthday_staff_certificate_id'   => $validated['birthday_staff_certificate_id'] ?? null,
            'festival_certificate_id'         => $validated['festival_certificate_id'] ?? null,
        ]);
        $setting->save();

        return redirect()
            ->route('school.engagement.settings.edit')
            ->with('success', 'Auto-send settings saved.');
    }
}
