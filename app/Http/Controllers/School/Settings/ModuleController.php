<?php

namespace App\Http\Controllers\School\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ModuleController extends Controller
{
    /**
     * Show the module management page for the school.
     */
    public function index(): \Illuminate\View\View
    {
        $school = Auth::user()->school;
        $plan = $school->plan;

        $planFeatures = is_array($plan?->features) ? $plan->features : [];
        $disabledModules = is_array($school->disabled_modules) ? $school->disabled_modules : [];
        $restrictedModules = is_array($school->restricted_modules) ? $school->restricted_modules : [];
        $modules = config('modules', []);

        return view('school.settings.modules.index', compact('school', 'planFeatures', 'disabledModules', 'restrictedModules', 'modules'));
    }

    /**
     * Update the school's module preferences.
     */
    public function update(Request $request): \Illuminate\Http\RedirectResponse
    {
        $school = Auth::user()->school;

        $validated = $request->validate([
            'enabled_modules' => 'nullable|array',
        ]);

        $requestedEnabled = $validated['enabled_modules'] ?? [];
        $modulesConfig = config('modules', []);
        $restrictedModules = is_array($school->restricted_modules) ? $school->restricted_modules : [];

        $finalDisabled = [];

        // Any optional module that is NOT in the requestedEnabled list is effectively disabled
        foreach ($modulesConfig as $key => $module) {
            if (!$module['is_core']) {
                // If it's RESTRICTED by SuperAdmin, it stays disabled.
                // Otherwise, check if it was checked (enabled) by the school.
                if (in_array($key, $restrictedModules) || !in_array($key, $requestedEnabled)) {
                    $finalDisabled[] = $key;
                }
            }
        }

        $school->update([
            'disabled_modules' => $finalDisabled,
        ]);

        return redirect()->back()->with('success', 'Module settings updated successfully. Sidebar will refresh on next load.');
    }
}
