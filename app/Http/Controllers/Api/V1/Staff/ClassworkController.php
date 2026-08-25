<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use App\Models\Classwork;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ClassworkController extends Controller
{
    use \App\Http\Controllers\Api\V1\Concerns\ScopesToCurrentSession;

    public function index(Request $request): JsonResponse
    {
        $staff = Auth::user()->staff;
        if (!$staff) {
            return response()->json(['success' => false, 'message' => 'Staff profile not found'], 404);
        }

        $classworks = Classwork::select('id', 'school_id', 'school_class_id', 'section_id', 'subject_id', 'staff_id', 'type', 'date', 'topic', 'attachments', 'created_at', 'updated_at')
            ->with(['schoolClass:id,name', 'section:id,name', 'subject:id,name'])
            ->where('school_id', Auth::user()->school_id)
            ->when($this->currentSessionWindow(), fn ($q, $window) => $q->whereBetween('date', $window))
            ->where('staff_id', $staff->id)
            ->orderBy('date', 'desc')
            ->paginate(15);

        $classworks->getCollection()->transform(function ($cw) {
            $cw->setAttribute('attachments', $this->resolveAttachmentUrls($cw->attachments));
            return $cw;
        });

        return response()->json([
            'success' => true,
            'data' => $classworks
        ]);
    }

    /**
     * Turn stored (relative) attachment paths into loadable URLs — public files
     * get a /storage URL, private ones a signed link — so the app never has to
     * guess how to build them (and never 404s a private file via /storage/).
     */
    private function resolveAttachmentUrls($attachments): array
    {
        if (!is_array($attachments)) {
            return [];
        }

        return collect($attachments)
            ->map(fn ($path) => \App\Support\Media::url($path))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Get details for a specific classwork entry.
     */
    public function show(Classwork $classwork): JsonResponse
    {
        $staff = Auth::user()->staff;
        if (!$staff || (int) $classwork->staff_id !== (int) $staff->id || (int) $classwork->school_id !== (int) Auth::user()->school_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized action.'], 403);
        }

        $classwork->load(['schoolClass:id,name', 'section:id,name', 'subject:id,name']);
        $classwork->setAttribute('attachments', $this->resolveAttachmentUrls($classwork->attachments));

        return response()->json([
            'success' => true,
            'data' => $classwork
        ]);
    }

    /**
     * Store a newly created classwork from the mobile app.
     */
    public function store(Request $request): JsonResponse
    {
        $staff = Auth::user()->staff;
        if (!$staff) {
            return response()->json(['success' => false, 'message' => 'Staff profile not found'], 403);
        }

        $validated = $request->validate([
            'type'            => 'required|in:classwork,logbook,notes',
            'school_class_id' => 'required|exists:school_classes,id',
            'section_id'      => 'required|exists:sections,id',
            'subject_id'      => [Rule::requiredIf(fn () => $request->input('type') !== 'logbook'), 'nullable', 'exists:subjects,id'],
            'date'            => 'required|date',
            'topic'           => 'required|string|max:255',
            'content'         => 'nullable|string',
            'file'            => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png,zip|max:10240',
        ]);

        $validated['school_id'] = Auth::user()->school_id;
        $validated['staff_id'] = $staff->id;
        
        if ($request->hasFile('file')) {
            $path = $request->file('file')->store('classwork_attachments', 'public');
            $validated['attachments'] = [$path];
        } else {
            $validated['attachments'] = [];
        }

        try {
            $classwork = Classwork::create($validated);
            return response()->json([
                'success' => true,
                'message' => 'Classwork entry created successfully.',
                'data' => $classwork
            ], 201);
        } catch (\Exception $e) {
            \Log::error('API: Failed to create classwork: ' . $e->getMessage());
            return response()->json([
                'success' => false, 
                'message' => 'An error occurred while creating the entry.'
            ], 500);
        }
    }

    /**
     * Update the specified classwork entry.
     */
    public function update(Request $request, Classwork $classwork): JsonResponse
    {
        $staff = Auth::user()->staff;
        if (!$staff || (int) $classwork->staff_id !== (int) $staff->id || (int) $classwork->school_id !== (int) Auth::user()->school_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized action.'], 403);
        }

        $validated = $request->validate([
            'type'            => 'required|in:classwork,logbook,notes',
            'school_class_id' => 'required|exists:school_classes,id',
            'section_id'      => 'required|exists:sections,id',
            'subject_id'      => [Rule::requiredIf(fn () => $request->input('type') !== 'logbook'), 'nullable', 'exists:subjects,id'],
            'date'            => 'required|date',
            'topic'           => 'required|string|max:255',
            'content'         => 'nullable|string',
            'file'            => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png,zip|max:10240',
        ]);

        if ($request->hasFile('file')) {
            $path = $request->file('file')->store('classwork_attachments', 'public');
            $validated['attachments'] = [$path];
        }

        try {
            $classwork->update($validated);
            return response()->json([
                'success' => true,
                'message' => 'Classwork entry updated successfully.',
                'data' => $classwork
            ]);
        } catch (\Exception $e) {
            \Log::error('API: Failed to update classwork: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'An error occurred while updating the entry.'], 500);
        }
    }

    /**
     * Remove the specified classwork entry.
     */
    public function destroy(Classwork $classwork): JsonResponse
    {
        $staff = Auth::user()->staff;
        if (!$staff || (int) $classwork->staff_id !== (int) $staff->id || (int) $classwork->school_id !== (int) Auth::user()->school_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized action.'], 403);
        }

        try {
            $classwork->delete();
            return response()->json([
                'success' => true,
                'message' => 'Classwork entry deleted successfully.'
            ]);
        } catch (\Exception $e) {
            \Log::error('API: Failed to delete classwork: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'An error occurred while deleting the entry.'], 500);
        }
    }
}
