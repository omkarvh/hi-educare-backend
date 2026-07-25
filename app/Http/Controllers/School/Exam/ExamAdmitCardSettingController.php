<?php

namespace App\Http\Controllers\School\Exam;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Per-exam Admit Card release & lock configuration (Phase 1).
 */
class ExamAdmitCardSettingController extends Controller
{
    public function edit(Exam $exam): View
    {
        $setting = $exam->admitCardSetting; // may be null (legacy = released, no lock)
        return view('school.exams.admit_cards.settings', compact('exam', 'setting'));
    }

    public function update(Request $request, Exam $exam): RedirectResponse
    {
        $validated = $request->validate([
            'is_released'        => 'sometimes|boolean',
            'release_from'       => 'nullable|date',
            'available_until'    => 'nullable|date|after_or_equal:release_from',
            'fee_lock_mode'      => 'required|in:off,soft,hard',
            'max_allowed_due'    => 'nullable|numeric|min:0',
            'instructions'       => 'nullable|string',
            'reporting_time'     => 'nullable|string|max:255',
            'exam_centre'        => 'nullable|string|max:255',
            'show_photo'         => 'sometimes|boolean',
            'show_signature'     => 'sometimes|boolean',
            'principal_name'     => 'nullable|string|max:255',
            'controller_name'    => 'nullable|string|max:255',
            'hall_ticket_prefix' => 'nullable|string|max:50',
        ]);

        $exam->admitCardSetting()->updateOrCreate(
            ['exam_id' => $exam->id],
            [
                'is_released'        => $request->boolean('is_released'),
                'release_from'       => $validated['release_from'] ?? null,
                'available_until'    => $validated['available_until'] ?? null,
                'fee_lock_mode'      => $validated['fee_lock_mode'],
                'max_allowed_due'    => $validated['fee_lock_mode'] === 'off' ? null : ($validated['max_allowed_due'] ?? 0),
                'instructions'       => $validated['instructions'] ?? null,
                'reporting_time'     => $validated['reporting_time'] ?? null,
                'exam_centre'        => $validated['exam_centre'] ?? null,
                'show_photo'         => $request->boolean('show_photo'),
                'show_signature'     => $request->boolean('show_signature'),
                'principal_name'     => $validated['principal_name'] ?? null,
                'controller_name'    => $validated['controller_name'] ?? null,
                'hall_ticket_prefix' => $validated['hall_ticket_prefix'] ?? null,
            ]
        );

        return redirect()
            ->route('school.exams.admit-card-settings.edit', $exam)
            ->with('success', 'Admit card settings saved for "' . $exam->name . '".');
    }
}
