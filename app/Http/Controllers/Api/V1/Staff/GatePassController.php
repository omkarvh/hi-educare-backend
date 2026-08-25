<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use App\Models\GatePass;
use App\Services\GatePass\GatePassDefaultsService;
use App\Services\GatePass\GatePassVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Staff-app Gate tab — the guard's phone as a gate terminal.
 *
 * JSON-only sibling of the web terminal (School\FrontOffice\GatePassGateController).
 * Both share GatePassVerificationService, so the allow/deny rules exist in exactly one
 * place; only the presentation differs.
 *
 * The client never sends back a decision — it replays the raw scanned code and the server
 * re-derives everything. A phone that has been tampered with therefore cannot open a gate.
 */
class GatePassController extends Controller
{
    public function __construct(
        private readonly GatePassVerificationService $verifier,
        private readonly GatePassDefaultsService $defaults,
    ) {}

    /** What this operator may do, and which gates exist. */
    public function config(Request $request): JsonResponse
    {
        $user = $request->user();
        $schoolId = (int) $user->school_id;
        $settings = $this->defaults->settingsOrDefault($schoolId);

        return response()->json([
            'status' => true,
            'data' => [
                'enabled' => (bool) $settings->enable_qr_verify,
                'gates' => $settings->gates(),
                'can_verify' => $user->can('frontoffice.gatepass.verify'),
                'can_manage' => $user->can('frontoffice.gatepass.manage'),
                'school_timezone' => $user->school->timezone ?? config('app.timezone'),
                'out_now' => GatePass::currentlyOut()->count(),
            ],
        ]);
    }

    /** Decide, without recording anything. */
    public function verify(Request $request): JsonResponse
    {
        $data = $this->payload($request);

        $result = $this->verifier->verify(
            (int) $request->user()->school_id,
            $data['code'],
            $this->context($data)
        );

        return $this->respond($result);
    }

    /** Decide and, if allowed, record the crossing. */
    public function commit(Request $request): JsonResponse
    {
        $data = $this->payload($request);

        $result = $this->verifier->commit(
            (int) $request->user()->school_id,
            $data['code'],
            $request->user(),
            $this->context($data)
        );

        return $this->respond($result);
    }

    /**
     * Who is off campus right now. This is the list that matters in a fire drill, so it
     * is deliberately available to anyone who may work the gate.
     */
    public function outNow(Request $request): JsonResponse
    {
        $passes = GatePass::currentlyOut()
            ->with(['student:id,first_name,middle_name,last_name', 'staff:id,user_id', 'staff.user:id,name', 'schoolClass:id,name', 'section:id,name', 'reason:id,name'])
            ->orderBy('gate_out_at')
            ->limit(200)
            ->get();

        return response()->json([
            'status' => true,
            'data' => $passes->map(fn (GatePass $p) => [
                'id' => $p->id,
                'pass_no' => $p->pass_no,
                'name' => $p->subjectName(),
                'sub' => $p->isStudentPass()
                    ? trim(($p->schoolClass?->name ?? '') . ' ' . ($p->section?->name ?? ''))
                    : ($p->staff?->designation ?? ''),
                'reason' => $p->reasonLabel(),
                'out_at' => $p->gate_out_at?->toIso8601String(),
                'returning' => (bool) $p->is_return_expected,
            ])->values(),
        ]);
    }

    // --------------------------------------------------------------------- internals

    /** @return array<string,mixed> */
    private function payload(Request $request): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:255'],
            'gate' => ['nullable', 'string', 'max:60'],
            'device_uuid' => ['nullable', 'string', 'max:64'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric'],
            'is_mocked' => ['nullable', 'boolean'],
        ]);
    }

    /** @param array<string,mixed> $data */
    private function context(array $data): array
    {
        return [
            'gate' => $data['gate'] ?? null,
            'device_uuid' => $data['device_uuid'] ?? null,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'accuracy' => $data['accuracy'] ?? null,
            'is_mocked' => $data['is_mocked'] ?? null,
            'source' => 'staff_app',
        ];
    }

    /** @param array<string,mixed> $result */
    private function respond(array $result): JsonResponse
    {
        // Eloquent handles are internal to the service; they must never be serialised.
        unset($result['pass_model'], $result['worker_model']);

        $result['out_now'] = GatePass::currentlyOut()->count();

        return response()->json([
            'status' => true,
            'data' => $result,
        ]);
    }
}
