<?php

namespace App\Http\Controllers\School\Transport;

use App\Http\Controllers\Controller;
use App\Models\FeeGroup;
use App\Models\FeeType;
use App\Models\TransportFeeProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TransportFeeProfileController extends Controller
{
    /**
     * Show the transport fee configuration form.
     */
    public function edit()
    {
        $schoolId = auth()->user()->school_id;

        $profile = TransportFeeProfile::firstOrNew(
            ['school_id' => $schoolId],
            [
                'billing_months'       => 12,
                'due_day_of_month'     => 10,
                'auto_assign_on_route' => true,
                'is_active'            => true,
            ]
        );

        $feeTypes = FeeType::all();
        $feeGroups = FeeGroup::all();

        return view('school.transport.fee-profile.edit', compact('profile', 'feeTypes', 'feeGroups'));
    }

    /**
     * Save the transport fee configuration.
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'fee_type_id'          => 'required|exists:fee_types,id',
            'fee_group_id'         => 'required|exists:fee_groups,id',
            'billing_months'       => 'required|integer|min:1|max:12',
            'session_start_date'   => 'required|date',
            'due_day_of_month'     => 'required|integer|min:1|max:28',
            'auto_assign_on_route' => 'nullable|boolean',
            'is_active'            => 'nullable|boolean',
        ]);

        $schoolId = auth()->user()->school_id;

        try {
            DB::transaction(function () use ($validated, $schoolId) {
                $validated['auto_assign_on_route'] = $validated['auto_assign_on_route'] ?? false;
                $validated['is_active'] = $validated['is_active'] ?? false;

                TransportFeeProfile::updateOrCreate(
                    ['school_id' => $schoolId],
                    $validated
                );
            });

            return redirect()->back()->with('success', 'Transport fee settings saved successfully.');
        } catch (\Exception $e) {
            Log::error('Transport Fee Profile Update Error: ' . $e->getMessage());
            return back()->withInput()->with('error', 'Failed to save settings. Please try again.');
        }
    }
}
