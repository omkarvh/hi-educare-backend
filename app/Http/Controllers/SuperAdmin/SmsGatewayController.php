<?php
namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\SmsGateway;
use App\Services\SmsGateways\SmsGatewayRegistry;
use App\Services\SmsGateways\SmsMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SmsGatewayController extends Controller
{
    public function index()
    {
        $gateways = SmsGateway::all();
        return view('superadmin.sms-gateways.index', compact('gateways'));
    }

    public function create()
    {
        // Only registered gateway classes not already seeded are offered —
        // a row whose name matches no class could never send.
        $existing  = SmsGateway::pluck('name')->map(fn ($n) => strtolower($n))->all();
        $available = collect(SmsGatewayRegistry::all())
            ->reject(fn ($schema, $name) => in_array(strtolower($name), $existing, true))
            ->all();

        return view('superadmin.sms-gateways.create', compact('available'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'        => 'required|string|unique:sms_gateways,name',
            'is_active'   => 'required|boolean',
            'credentials' => 'nullable|array',
        ]);

        if (!SmsGatewayRegistry::classFor($validated['name'])) {
            return back()->withInput()->withErrors([
                'name' => "No gateway class is registered for '{$validated['name']}'. Known gateways: "
                    . implode(', ', array_keys(SmsGatewayRegistry::map())) . '.',
            ]);
        }

        SmsGateway::create([
            'name'                => $validated['name'],
            'is_active'           => $validated['is_active'],
            'credentials'         => $validated['credentials'] ?? [],
            'is_platform_default' => false,
        ]);

        return redirect()->route('superadmin.sms-gateways.index')->with('success', 'SMS Gateway created successfully.');
    }

    public function edit(SmsGateway $smsGateway)
    {
        return view('superadmin.sms-gateways.edit', compact('smsGateway'));
    }

    /**
     * AJAX drawer content for one SMS gateway (console side panel).
     * Renders the credential form for this gateway; direct hits fall back to
     * the full edit page. Uses the existing update() save path unchanged.
     */
    public function show(Request $request, SmsGateway $smsGateway)
    {
        if (!$request->ajax()) {
            return redirect()->route('superadmin.sms-gateways.edit', $smsGateway->id);
        }
        return view('superadmin.sms-gateways._drawer', compact('smsGateway'));
    }

    public function update(Request $request, SmsGateway $smsGateway)
    {
        $validated = $request->validate([
            'name' => 'required|string|unique:sms_gateways,name,' . $smsGateway->id,
            'is_active' => 'required|boolean',
            'is_platform_default' => 'nullable|boolean',
            'credentials' => 'required|array',
        ]);

        DB::transaction(function () use ($validated, $smsGateway) {
            $isPlatformDefault = isset($validated['is_platform_default']) && $validated['is_platform_default'] == '1';
            if ($isPlatformDefault) {
                SmsGateway::where('id', '!=', $smsGateway->id)->update(['is_platform_default' => false]);
            }
            // Update the gateway with validated data
            $smsGateway->update($validated);
        });

        // Check which button was clicked
        if ($request->input('action') === 'save_and_test') {
            // Redirect to the test route with the gateway ID
            return redirect()->route('superadmin.sms-gateways.test', $smsGateway);
        }

        return redirect()->route('superadmin.sms-gateways.index')->with('success', 'SMS Gateway updated successfully.');
    }


    public function destroy(SmsGateway $smsGateway)
    {
        $smsGateway->delete();
        return redirect()->route('superadmin.sms-gateways.index')->with('success', 'SMS Gateway deleted successfully.');
    }

    public function test(SmsGateway $smsGateway)
    {
        $schema = SmsGatewayRegistry::schemaFor($smsGateway->name);
        return view('superadmin.sms-gateways.test', compact('smsGateway', 'schema'));
    }

    public function sendTest(Request $request, SmsGateway $smsGateway)
    {
        $request->validate([
            'test_phone_number' => 'required|string',
            'test_message'      => 'nullable|string|max:500',
            'dlt_template_id'   => 'nullable|string|max:60',
            'dlt_pe_id'         => 'nullable|string|max:60',
            'sender_id'         => 'nullable|string|max:20',
        ]);

        $gatewayInstance = SmsGatewayRegistry::make($smsGateway->name, $smsGateway->credentials);
        if (!$gatewayInstance) {
            return back()->with('error', "No gateway class is registered for '{$smsGateway->name}'.");
        }

        try {
            // DLT-bound routes (India) reject any wording that doesn't match a
            // registered template, so the form can supply the exact approved
            // message + template/sender IDs instead of the default English text.
            $result = $gatewayInstance->send(new SmsMessage(
                to: $request->test_phone_number,
                body: $request->filled('test_message')
                    ? $request->test_message
                    : "This is a test message from your Projectworlds ERP setup. The {$smsGateway->name} gateway is configured correctly!",
                dltTemplateId: (string) $request->input('dlt_template_id', ''),
                dltPeId: (string) $request->input('dlt_pe_id', ''),
                senderId: (string) $request->input('sender_id', ''),
            ));

            if ($result->ok) {
                return back()->with('success', 'Test message sent successfully!'
                    . ($result->providerMessageId ? " Provider message ID: {$result->providerMessageId}" : ''));
            }

            $detail = trim((string) ($result->error ?? ''));
            $raw = trim((string) ($result->raw ?? ''));
            return back()->with('error', 'The gateway failed to send the message.'
                . ($detail !== '' ? " {$detail}" : '')
                . ($raw !== '' && $raw !== $detail ? ' Provider response: ' . mb_substr($raw, 0, 300) : ''));
        } catch (\Exception $e) {
            \Log::error("SMS Gateway Test Failed for [{$smsGateway->name}]: " . $e->getMessage());
            return back()->with('error', 'An error occurred while trying to send the test message: ' . $e->getMessage());
        }
    }

}
