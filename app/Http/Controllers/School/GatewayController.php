<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\Gateway;
use App\Services\GatewayRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class GatewayController extends Controller
{
    public function index()
    {
        Gate::authorize('settings.gateway.manage');
        $school = Auth::user()->school;

        // Fetch all globally active payment gateways created by the Superadmin
        $availableGateways = Gateway::where('type', 'payment')->where('is_active', true)->get();

        // Get the specific gateway the school has currently configured
        $schoolGateway = $school->gateways()->where('gateways.type', 'payment')->first();

        // Self-describing schema (fields + instructions) for each available gateway,
        // keyed by gateway id so the form can render the right inputs per provider.
        $gatewaySchemas = [];
        foreach ($availableGateways as $gateway) {
            $gatewaySchemas[$gateway->id] = GatewayRegistry::schemaFor($gateway->name);
        }

        return view('school.gateways.index', compact('school', 'availableGateways', 'schoolGateway', 'gatewaySchemas'));
    }

    public function update(Request $request)
    {
        Gate::authorize('settings.gateway.manage');

        $request->validate([
            'online_fee_payment_enabled' => 'required|boolean',
            'gateway_id' => 'required_if:online_fee_payment_enabled,1|exists:gateways,id',
            'payment_mode' => 'required_if:online_fee_payment_enabled,1|in:sandbox,live',
            'credentials' => 'nullable|array',
            'credentials.*' => 'nullable|string|max:2000',
            'charge_type' => ['nullable', Rule::in(['fixed', 'percentage'])],
            'charge_amount' => 'nullable|numeric|min:0',
        ]);

        // Schema-driven required-field validation for the chosen gateway.
        if ($request->online_fee_payment_enabled && $request->gateway_id) {
            $gateway = Gateway::find($request->gateway_id);
            $schema = $gateway ? GatewayRegistry::schemaFor($gateway->name) : null;
            if ($schema) {
                $mode = $request->payment_mode ?? 'sandbox';
                $credentials = $request->input('credentials', []);
                $errors = [];
                foreach ($schema['fields'] as $field) {
                    $scope = $field['scope'] ?? 'shared';
                    $appliesToMode = $scope === 'shared' || $scope === $mode;
                    if (!empty($field['required']) && $appliesToMode && empty($credentials[$field['key']] ?? null)) {
                        $errors["credentials.{$field['key']}"] = "{$field['label']} is required for {$gateway->name} in {$mode} mode.";
                    }
                }
                if ($errors) {
                    if ($request->expectsJson()) {
                        return response()->json(['message' => reset($errors), 'errors' => collect($errors)->map(fn ($e) => [$e])->all()], 422);
                    }
                    return back()->withErrors($errors)->withInput();
                }
            }
        }

        $school = Auth::user()->school;

        // Save the primary toggle and the payment mode directly to the schools table
        $school->online_fee_payment_enabled = $request->online_fee_payment_enabled;
        if ($request->online_fee_payment_enabled) {
            $school->payment_mode = $request->payment_mode;
        }
        $school->save();

        if ($request->online_fee_payment_enabled) {
            // Use sync to attach/update the school's chosen gateway and their custom credentials
            $school->gateways()->sync([
                $request->gateway_id => [
                    'credentials' => $request->credentials, // The entire credentials array (live, sandbox, webhook)
                    'is_active'   => true,
                    'charge_type' => $request->filled('charge_amount') && $request->charge_amount > 0 ? $request->charge_type : null,
                    'charge_amount' => $request->filled('charge_amount') && $request->charge_amount > 0 ? $request->charge_amount : null,
                ],
            ]);
        } else {
            // If online payments are disabled, find the currently attached gateway and set its pivot status to inactive.
            // This preserves the school's keys if they decide to re-enable it later.
            $currentGateway = $school->gateways()->where('gateways.type', 'payment')->first();
            if ($currentGateway) {
                $school->gateways()->updateExistingPivot($currentGateway->id, ['is_active' => false]);
            }
        }

        if ($request->expectsJson()) {
            return response()->json(['status' => 'success', 'message' => 'Gateway settings updated successfully.']);
        }

        return redirect()->route('school.gateways.index')->with('success', 'Gateway settings updated successfully.');
    }
}
