<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\FrontOffice;

use App\Http\Controllers\Controller;
use App\Models\CampusWorkerLog;
use App\Models\GatePass;
use App\Services\GatePass\GatePassDefaultsService;
use App\Services\GatePass\GatePassVerificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * The gate terminal — a desk screen at the gate itself.
 *
 * Deliberately its own full-screen page rather than a card inside the admin chrome: the
 * person using it is standing at a gate with someone waiting, and needs one enormous
 * answer, not a dashboard.
 */
class GatePassGateController extends Controller
{
    public function __construct(
        private readonly GatePassVerificationService $verifier,
        private readonly GatePassDefaultsService $defaults,
    ) {}

    public function terminal(Request $request): View
    {
        Gate::authorize('frontoffice.gatepass.verify');

        $schoolId = (int) auth()->user()->school_id;
        $settings = $this->defaults->settingsOrDefault($schoolId);

        return view('school.front-office.gate-passes.gate', [
            'gates' => $settings->gates(),
            'selectedGate' => $request->query('gate'),
            'outNow' => GatePass::currentlyOut()->count(),
            'workersIn' => CampusWorkerLog::forDate()->onCampus()->count(),
        ]);
    }

    /**
     * One endpoint for both halves of the interaction: `preview` shows the guard what
     * would happen, `commit` records it. The client replays only the raw scanned code —
     * the decision is always re-derived server-side, never trusted from the client.
     */
    public function scan(Request $request): JsonResponse
    {
        Gate::authorize('frontoffice.gatepass.verify');

        $data = $request->validate([
            'code' => ['required', 'string', 'max:255'],
            'mode' => ['nullable', 'in:preview,commit'],
            'gate' => ['nullable', 'string', 'max:60'],
        ]);

        $schoolId = (int) auth()->user()->school_id;
        $context = [
            'gate' => $data['gate'] ?? null,
            'source' => 'gate_terminal',
        ];

        $result = ($data['mode'] ?? 'preview') === 'commit'
            ? $this->verifier->commit($schoolId, $data['code'], $request->user(), $context)
            : $this->verifier->verify($schoolId, $data['code'], $context);

        // Eloquent handles are internal to commit(); they never leave here.
        unset($result['pass_model'], $result['worker_model']);

        $result['out_now'] = GatePass::currentlyOut()->count();
        $result['workers_in'] = CampusWorkerLog::forDate()->onCampus()->count();

        return response()->json($result);
    }
}
