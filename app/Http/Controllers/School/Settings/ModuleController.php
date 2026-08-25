<?php

namespace App\Http\Controllers\School\Settings;

use App\Http\Controllers\Controller;
use App\Services\ParentAppCapabilities;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ModuleController extends Controller
{
    /**
     * Show the module management page for the school.
     */
    public function index(ParentAppCapabilities $capabilities): \Illuminate\View\View
    {
        $school = Auth::user()->school;
        $plan = $school->plan;

        $planFeatures = is_array($plan?->features) ? $plan->features : [];
        $disabledModules = is_array($school->disabled_modules) ? $school->disabled_modules : [];
        $restrictedModules = is_array($school->restricted_modules) ? $school->restricted_modules : [];
        $modules = config('modules', []);

        // Parent-app visibility: only modules the parent API actually gates on can be
        // hidden from parents — hiding anything else would have no effect.
        $parentGatedKeys = $capabilities->gatedModuleKeys();
        $parentHidden = is_array($school->parent_hidden_features) ? $school->parent_hidden_features : [];

        return view('school.settings.modules.index', compact(
            'school',
            'planFeatures',
            'disabledModules',
            'restrictedModules',
            'modules',
            'parentGatedKeys',
            'parentHidden'
        ));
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

    /**
     * Update which modules the PARENT app may show.
     *
     * Separate from update() on purpose. That action owns `disabled_modules`, which
     * is school-wide and also drives the staff sidebar; this one owns
     * `parent_hidden_features`, which only ever subtracts from what parents see.
     * Keeping them apart means neither can accidentally rewrite the other's list.
     */
    public function updateParentVisibility(Request $request, ParentAppCapabilities $capabilities): \Illuminate\Http\RedirectResponse
    {
        $school = Auth::user()->school;

        $validated = $request->validate([
            'parent_visible_modules' => 'nullable|array',
            'parent_visible_modules.*' => 'string',
        ]);

        $requested = $validated['parent_visible_modules'] ?? [];

        $hidden = [];
        foreach ($capabilities->gatedModuleKeys() as $key) {
            // Only record a choice for modules the school actually has. Storing keys
            // it never owned would make the list grow with noise and, worse, would
            // silently hide a module the moment a plan upgrade granted it.
            if (!$school->isModuleEnabled($key)) {
                continue;
            }

            if (!in_array($key, $requested, true)) {
                $hidden[] = $key;
            }
        }

        $school->update(['parent_hidden_features' => $hidden]);

        return redirect()->back()->with(
            'success',
            'Parent app visibility updated. Parents will see the change the next time the app refreshes.'
        );
    }
}
