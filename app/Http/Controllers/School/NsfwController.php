<?php

declare(strict_types=1);

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\NsfwScan;
use App\Services\Nsfw\NsfwModerationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * School-admin "Content Safety" panel — the own-school twin of the superadmin
 * module. A school reviews only ITS OWN flagged uploads and can run a browser
 * scan of its own pending images (self-service for shared hosting). Every action
 * is hard-scoped to the authenticated user's school_id.
 */
class NsfwController extends Controller
{
    public function __construct(
        private readonly NsfwModerationService $service,
    ) {}

    private function schoolId(): int
    {
        return (int) auth()->user()->school_id;
    }

    /** Ensure a scan belongs to this school before acting on it. */
    private function ownedOrAbort(NsfwScan $scan): void
    {
        abort_unless($scan->school_id === $this->schoolId(), 404);
    }

    public function index(Request $request)
    {
        $schoolId = $this->schoolId();

        $review = NsfwScan::needsReview()
            ->forSchool($schoolId)
            ->latest('scanned_at')
            ->paginate(24)
            ->withQueryString();

        return view('school.nsfw.index', [
            'enabled' => $this->service->isEnabled(),
            'stats'   => $this->service->stats($schoolId),
            'review'  => $review,
        ]);
    }

    /** Own-school pending images for the browser scan engine. */
    public function pending(Request $request): JsonResponse
    {
        $limit = min(100, max(1, (int) $request->input('limit', 25)));

        $items = NsfwScan::pending()
            ->forSchool($this->schoolId())
            ->limit($limit)
            ->get(['id', 'path'])
            ->map(fn (NsfwScan $s) => ['id' => $s->id, 'url' => \App\Support\Media::url($s->path)])
            ->filter(fn ($i) => $i['url'] !== null)
            ->values();

        return response()->json(['items' => $items]);
    }

    public function verdict(Request $request): JsonResponse
    {
        $data = $request->validate([
            'scan_id'      => 'required|integer',
            'unsafe_score' => 'required|numeric|min:0|max:1',
            'labels'       => 'nullable|array',
        ]);

        $scan = NsfwScan::pending()->forSchool($this->schoolId())->find($data['scan_id']);
        if (!$scan) {
            return response()->json(['success' => false, 'error' => 'Not found or already processed.'], 404);
        }

        $scan = $this->service->recordVerdict($scan, (float) $data['unsafe_score'], $data['labels'] ?? [], 'browser');

        return response()->json(['success' => true, 'status' => $scan->status, 'score' => $scan->unsafe_score]);
    }

    public function verdictError(Request $request): JsonResponse
    {
        $data = $request->validate(['scan_id' => 'required|integer', 'message' => 'nullable|string|max:1000']);

        $scan = NsfwScan::pending()->forSchool($this->schoolId())->find($data['scan_id']);
        if ($scan) {
            $this->service->markError($scan, $data['message'] ?? 'browser scan error');
        }

        return response()->json(['success' => true]);
    }

    public function restore(Request $request, NsfwScan $scan): JsonResponse
    {
        $this->ownedOrAbort($scan);
        return response()->json(['success' => $this->service->restore($scan, auth()->id())]);
    }

    public function destroy(Request $request, NsfwScan $scan): JsonResponse
    {
        $this->ownedOrAbort($scan);
        return response()->json(['success' => $this->service->deleteImage($scan, auth()->id())]);
    }

    public function image(Request $request, NsfwScan $scan): StreamedResponse
    {
        $this->ownedOrAbort($scan);

        $disk = $scan->quarantine_path
            ? Storage::disk(config('nsfw.quarantine_disk', 'media_private'))
            : Storage::disk('public');
        $path = $scan->quarantine_path ?: $scan->path;

        abort_unless($disk->exists($path), 404);

        Log::info('NSFW: quarantined image revealed (school)', ['scan_id' => $scan->id, 'by' => auth()->id()]);

        return $disk->response($path);
    }
}
