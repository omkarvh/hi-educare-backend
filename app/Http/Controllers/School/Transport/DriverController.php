<?php

namespace App\Http\Controllers\School\Transport;

use App\Http\Controllers\Controller;
use App\Models\DriverDevice;
use App\Models\TransportDriver;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

/**
 * School-side management of driver identities.
 *
 * The credential a driver receives is a globally unique Driver ID plus a PIN —
 * never the school's email address, which is also the admin login.
 */
class DriverController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('transport.drivers.manage');

        $status = $request->get('status', 'all');
        $search = trim((string) $request->get('search', ''));

        $query = TransportDriver::query()
            ->withCount(['activeDevices as devices_count'])
            ->latest('id');

        if (in_array($status, array_keys(TransportDriver::STATUSES), true)) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('login_code', 'like', '%' . preg_replace('/\D/', '', $search) . '%')
                    ->orWhere('licence_number', 'like', "%{$search}%");
            });
        }

        $drivers = $query->paginate(20)->withQueryString();

        $counts = [
            'all' => TransportDriver::count(),
            'active' => TransportDriver::where('status', TransportDriver::STATUS_ACTIVE)->count(),
            'suspended' => TransportDriver::where('status', TransportDriver::STATUS_SUSPENDED)->count(),
            'left' => TransportDriver::where('status', TransportDriver::STATUS_LEFT)->count(),
        ];

        return view('school.transport.drivers.index', compact('drivers', 'counts', 'status', 'search'));
    }

    public function create()
    {
        Gate::authorize('transport.drivers.manage');

        return view('school.transport.drivers.create', ['vehicles' => $this->vehicles()]);
    }

    public function store(Request $request)
    {
        Gate::authorize('transport.drivers.manage');

        $validated = $this->validated($request);

        try {
            $validated['login_code'] = TransportDriver::generateLoginCode();
            $validated['status'] = $validated['status'] ?? TransportDriver::STATUS_ACTIVE;

            $driver = TransportDriver::create($validated);

            // Issue the setup QR straight away: the whole point is that the
            // office never has to read a PIN out loud.
            $driver->issueEnrolmentToken();

            return redirect()
                ->route('school.transport.drivers.show', $driver)
                ->with('success', 'Driver added. Show them the setup QR below to finish sign-in.');
        } catch (\Exception $e) {
            Log::error('Driver Store Error: ' . $e->getMessage());

            return back()->withInput()->with('error', 'Failed to add driver. Please try again.');
        }
    }

    public function show(TransportDriver $driver)
    {
        Gate::authorize('transport.drivers.manage');
        $this->assertSameSchool($driver);

        $driver->load(['devices' => fn ($q) => $q->latest('last_seen_at')]);

        return view('school.transport.drivers.show', compact('driver'));
    }

    public function edit(TransportDriver $driver)
    {
        Gate::authorize('transport.drivers.manage');
        $this->assertSameSchool($driver);

        return view('school.transport.drivers.edit', [
            'driver' => $driver,
            'vehicles' => $this->vehicles(),
        ]);
    }

    protected function vehicles()
    {
        return Vehicle::orderBy('vehicle_number')->get(['id', 'vehicle_number', 'model']);
    }

    public function update(Request $request, TransportDriver $driver)
    {
        Gate::authorize('transport.drivers.manage');
        $this->assertSameSchool($driver);

        $validated = $this->validated($request);

        try {
            $driver->update($validated);

            // A driver who is suspended or has left must go dark immediately —
            // waiting for the token to expire is not a thing here, they never do.
            if (!$driver->canSignIn()) {
                $driver->tokens()->delete();
            }

            return redirect()
                ->route('school.transport.drivers.index')
                ->with('success', 'Driver updated.');
        } catch (\Exception $e) {
            Log::error('Driver Update Error: ' . $e->getMessage());

            return back()->withInput()->with('error', 'Failed to update driver. Please try again.');
        }
    }

    public function destroy(TransportDriver $driver)
    {
        Gate::authorize('transport.drivers.manage');
        $this->assertSameSchool($driver);

        try {
            $driver->tokens()->delete();
            $driver->delete();

            return redirect()
                ->route('school.transport.drivers.index')
                ->with('success', 'Driver removed.');
        } catch (\Exception $e) {
            Log::error('Driver Delete Error: ' . $e->getMessage());

            return back()->with('error', 'Failed to remove driver. Please try again.');
        }
    }

    /** Re-issue the setup QR (the previous one stops working immediately). */
    public function regenerateEnrolment(TransportDriver $driver)
    {
        Gate::authorize('transport.drivers.manage');
        $this->assertSameSchool($driver);

        $driver->issueEnrolmentToken();

        return back()->with('success', 'New setup QR issued. The previous one no longer works.');
    }

    /**
     * Forget the PIN and force re-enrolment.
     *
     * Deliberately does NOT set a PIN the office would have to tell the driver.
     * It clears the old one, drops every session, and issues a fresh QR.
     */
    public function resetPin(TransportDriver $driver)
    {
        Gate::authorize('transport.drivers.manage');
        $this->assertSameSchool($driver);

        $driver->forceFill(['pin' => null])->save();
        $driver->tokens()->delete();
        $driver->issueEnrolmentToken();

        return back()->with('success', 'PIN cleared. The driver must scan the new setup QR and choose a new PIN.');
    }

    /** Sign one handset out. Other phones the driver uses are untouched. */
    public function revokeDevice(Request $request, TransportDriver $driver, DriverDevice $device)
    {
        Gate::authorize('transport.drivers.manage');
        $this->assertSameSchool($driver);

        if ($device->transport_driver_id !== $driver->id) {
            abort(404);
        }

        $device->forceFill([
            'revoked_at' => now(),
            'revoked_reason' => $request->input('reason'),
        ])->save();

        // Kill the token issued to this handset so the sign-out is immediate
        // rather than waiting for the next request to be rejected.
        $driver->tokens()->where('name', 'driver-device:' . $device->device_uuid)->delete();

        return back()->with('success', 'Device signed out.');
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            // Rule\Exists scoped to the school so a crafted id cannot attach a
            // driver to another tenant's bus.
            'vehicle_id' => [
                'nullable',
                \Illuminate\Validation\Rule::exists('vehicles', 'id')
                    ->where('school_id', auth()->user()->school_id),
            ],
            'phone' => 'nullable|string|max:30',
            'alt_phone' => 'nullable|string|max:30',
            'licence_number' => 'nullable|string|max:60',
            'licence_expiry' => 'nullable|date',
            'blood_group' => 'nullable|string|max:10',
            'address' => 'nullable|string|max:1000',
            'emergency_contact' => 'nullable|string|max:120',
            'status' => 'required|in:' . implode(',', array_keys(TransportDriver::STATUSES)),
            'joined_on' => 'nullable|date',
            'left_on' => 'nullable|date',
            'app_mode' => 'nullable|in:' . implode(',', array_keys(TransportDriver::APP_MODES)),
            'note' => 'nullable|string|max:2000',
        ]);
    }

    /**
     * Route-model binding resolves through SchoolScope, so a cross-tenant id
     * already 404s. This is belt-and-braces for the case where the scope is
     * bypassed (queue context, console, a future withoutGlobalScopes()).
     */
    protected function assertSameSchool(TransportDriver $driver): void
    {
        abort_unless($driver->school_id === auth()->user()->school_id, 404);
    }
}
