<?php

declare(strict_types=1);

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\NsfwScan;
use App\Models\Setting;
use App\Services\Nsfw\NsfwModerationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Superadmin "Content Safety" panel (platform-wide).
 *
 * Phase 1: settings toggle, disk-sweep trigger, the browser scan engine
 * (Scan Pending → classify in the admin's browser → POST verdicts here), and the
 * quarantine review queue. Node/Chrome server engines and the school panel come
 * in later phases; the verdict endpoint is engine-agnostic so they slot in.
 */
class NsfwController extends Controller
{
    public function __construct(
        private readonly NsfwModerationService $service,
    ) {}

    public function index(Request $request)
    {
        $stats = $this->service->stats();

        $review = NsfwScan::needsReview()
            ->with('school:id,name')
            ->latest('scanned_at')
            ->paginate(24)
            ->withQueryString();

        return view('superadmin.nsfw.index', [
            'enabled'         => $this->service->isEnabled(),
            'threshold'       => $this->service->threshold(),
            'stats'           => $stats,
            'review'          => $review,
            'nodeAvailable'   => $this->checkNodeJs(),
            'chromeAvailable' => app(\App\Services\Nsfw\NsfwChromeEngine::class)->available(),
        ]);
    }

    /** Run the server scan engine (Chrome/Node) on the pending queue on demand. */
    public function serverScan(Request $request): JsonResponse
    {
        if (!$this->service->isEnabled()) {
            return response()->json(['success' => false, 'error' => 'Module is disabled.'], 422);
        }

        try {
            $exit   = \Illuminate\Support\Facades\Artisan::call('nsfw:scan', ['--limit' => (int) config('nsfw.batch_size', 200)]);
            $output = \Illuminate\Support\Facades\Artisan::output();

            return response()->json([
                'success' => $exit === 0,
                'output'  => trim($output),
                'stats'   => $this->service->stats(),
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /** Enable/disable the whole module. */
    public function toggle(Request $request): JsonResponse
    {
        $on = $request->boolean('enabled');
        Setting::updateOrCreate(['key' => 'nsfw_enabled'], ['value' => $on ? '1' : '0']);

        return response()->json(['success' => true, 'enabled' => $on]);
    }

    /** Trigger a discovery sweep on demand. */
    public function sweep(Request $request): JsonResponse
    {
        if (!$this->service->isEnabled()) {
            return response()->json(['success' => false, 'error' => 'Module is disabled.'], 422);
        }

        $added = $this->service->sweep();

        return response()->json([
            'success' => true,
            'added'   => $added,
            'pending' => NsfwScan::pending()->count(),
        ]);
    }

    /**
     * Pending images for the browser scan engine to classify. Returns same-origin
     * public URLs so the client can draw them to a canvas without tainting it.
     */
    public function pending(Request $request): JsonResponse
    {
        $limit = min(100, max(1, (int) $request->input('limit', 25)));

        $items = NsfwScan::pending()
            ->limit($limit)
            ->get(['id', 'path'])
            ->map(fn (NsfwScan $s) => [
                'id'  => $s->id,
                'url' => \App\Support\Media::url($s->path),
            ])
            ->filter(fn ($i) => $i['url'] !== null)
            ->values();

        return response()->json(['items' => $items]);
    }

    /** Verdict from a scan engine (browser here; Node/Chrome later). */
    public function verdict(Request $request): JsonResponse
    {
        $data = $request->validate([
            'scan_id'      => 'required|integer',
            'unsafe_score' => 'required|numeric|min:0|max:1',
            'labels'       => 'nullable|array',
            'engine'       => 'nullable|string|max:16',
        ]);

        $scan = NsfwScan::pending()->find($data['scan_id']);
        if (!$scan) {
            return response()->json(['success' => false, 'error' => 'Scan not found or already processed.'], 404);
        }

        $scan = $this->service->recordVerdict(
            $scan,
            (float) $data['unsafe_score'],
            $data['labels'] ?? [],
            $data['engine'] ?? 'browser',
        );

        return response()->json([
            'success' => true,
            'status'  => $scan->status,
            'score'   => $scan->unsafe_score,
        ]);
    }

    /** Report a client-side scan error for one image (no face/decode failure etc.). */
    public function verdictError(Request $request): JsonResponse
    {
        $data = $request->validate([
            'scan_id' => 'required|integer',
            'message' => 'nullable|string|max:1000',
        ]);

        $scan = NsfwScan::pending()->find($data['scan_id']);
        if ($scan) {
            $this->service->markError($scan, $data['message'] ?? 'browser scan error');
        }

        return response()->json(['success' => true]);
    }

    // ── Review actions ────────────────────────────────────────────────────────

    public function restore(Request $request, NsfwScan $scan): JsonResponse
    {
        $ok = $this->service->restore($scan, auth()->id());
        return response()->json(['success' => $ok]);
    }

    public function destroy(Request $request, NsfwScan $scan): JsonResponse
    {
        $ok = $this->service->deleteImage($scan, auth()->id());
        return response()->json(['success' => $ok]);
    }

    /**
     * Stream a scan's image for the review queue (quarantined files have no public
     * URL). Root-admin only (route-gated) and every reveal is logged.
     */
    public function image(Request $request, NsfwScan $scan): StreamedResponse
    {
        $disk = $scan->quarantine_path
            ? Storage::disk(config('nsfw.quarantine_disk', 'media_private'))
            : Storage::disk('public');
        $path = $scan->quarantine_path ?: $scan->path;

        abort_unless($disk->exists($path), 404);

        Log::info('NSFW: quarantined image revealed', ['scan_id' => $scan->id, 'by' => auth()->id()]);

        return $disk->response($path);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function checkNodeJs(): bool
    {
        $output = @shell_exec('node --version 2>&1');
        return $output !== null && str_starts_with(trim((string) $output), 'v');
    }
}
