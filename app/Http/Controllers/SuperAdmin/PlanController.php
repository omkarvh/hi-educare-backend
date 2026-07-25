<?php

declare(strict_types=1);

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class PlanController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $query = Plan::query();

        // --- Type tab ---
        $type = $request->query('type');
        if ($type === 'paid') {
            $query->where('is_trial', false);
        } elseif ($type === 'trial') {
            $query->where('is_trial', true);
        } elseif ($type === 'popular') {
            $query->where('is_popular', true);
        } else {
            $type = 'all';
        }

        // --- Search on name ---
        if ($request->filled('search')) {
            $term = trim((string) $request->query('search'));
            $query->where('name', 'like', "%{$term}%");
        }

        // --- Sort ---
        match ($request->query('sort')) {
            'name_asc'   => $query->orderBy('name'),
            'name_desc'  => $query->orderByDesc('name'),
            'price_low'  => $query->orderBy('price_monthly'),
            'price_high' => $query->orderByDesc('price_monthly'),
            default      => $query->latest(),
        };

        $plans = $query->paginate(15)->withQueryString();

        $counts = [
            'all'     => Plan::count(),
            'paid'    => Plan::where('is_trial', false)->count(),
            'trial'   => Plan::where('is_trial', true)->count(),
            'popular' => Plan::where('is_popular', true)->count(),
        ];

        return view('superadmin.plans.index', compact('plans', 'counts', 'type'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('superadmin.plans.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'             => 'required|string|max:255|unique:plans,name',
            'max_students'     => 'required|integer|min:1',
            'price_monthly'    => 'required|numeric|min:0',
            'price_yearly'     => 'required|numeric|min:0',
            'storage_limit_mb' => 'required|integer|min:100',
            'description'      => 'nullable|string',
            'features'         => 'nullable|array',
            'is_trial'         => 'nullable|boolean',
            'trial_days'       => 'nullable|integer|min:1|max:365',
            'is_popular'       => 'nullable|boolean',
        ]);

        $validated['is_trial']   = $request->has('is_trial');
        $validated['is_popular'] = $request->has('is_popular');

        // Only set trial_days if it's a trial plan
        if (!$validated['is_trial']) {
            $validated['trial_days'] = 0;
        }

        Plan::create($validated);

        return redirect()->route('superadmin.plans.index')->with('success', 'Plan created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Plan $plan): RedirectResponse
    {
        return redirect()->route('superadmin.plans.edit', $plan->id);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Plan $plan): View
    {
        return view('superadmin.plans.edit', compact('plan'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Plan $plan): RedirectResponse
    {
        $validated = $request->validate([
            'name'             => 'required|string|max:255|unique:plans,name,' . $plan->id,
            'max_students'     => 'required|integer|min:1',
            'price_monthly'    => 'required|numeric|min:0',
            'price_yearly'     => 'required|numeric|min:0',
            'storage_limit_mb' => 'required|integer|min:100',
            'description'      => 'nullable|string',
            'features'         => 'nullable|array',
            'is_trial'         => 'nullable|boolean',
            'trial_days'       => 'nullable|integer|min:1|max:365',
            'is_popular'       => 'nullable|boolean',
        ]);

        $validated['is_trial']   = $request->has('is_trial');
        $validated['is_popular'] = $request->has('is_popular');

        if (!$validated['is_trial']) {
            $validated['trial_days'] = 0;
        }

        $plan->update($validated);

        return redirect()->route('superadmin.plans.index')->with('success', 'Plan updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Plan $plan): RedirectResponse
    {
        // IMPORTANT: Prevent deletion if a school is subscribed to this plan.
        if ($plan->schools()->count() > 0) {
            return redirect()->route('superadmin.plans.index')
                ->with('error', 'Cannot delete this plan because one or more schools are currently subscribed to it.');
        }

        $plan->delete();

        return redirect()->route('superadmin.plans.index')->with('success', 'Plan deleted successfully.');
    }
}
