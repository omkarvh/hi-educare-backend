<?php

namespace App\Http\Controllers\School\Transport;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use App\Models\VehicleDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Vehicle paperwork (plan §4.7 / §9 item 6).
 *
 * Lives on the vehicle's own page rather than as a separate module: nobody goes
 * looking for "documents", they go looking for a bus.
 */
class VehicleDocumentController extends Controller
{
    /** Fleet-wide expiry view — the page a transport manager checks monthly. */
    public function index(Request $request)
    {
        Gate::authorize('transport.manage');

        $documents = VehicleDocument::with('vehicle:id,vehicle_number')
            ->whereNotNull('expires_on')
            ->orderBy('expires_on')
            ->get();

        return view('school.transport.documents.index', [
            'documents' => $documents,
            'expired' => $documents->filter->isExpired(),
            'expiring' => $documents->filter->isExpiringSoon(),
        ]);
    }

    public function store(Request $request, Vehicle $vehicle)
    {
        Gate::authorize('transport.manage');

        abort_unless($vehicle->school_id === auth()->user()->school_id, 404);

        $data = $this->validated($request);
        $data['school_id'] = $vehicle->school_id;
        $data['vehicle_id'] = $vehicle->id;

        if ($request->hasFile('file')) {
            $data['file_path'] = $request->file('file')->store('transport/documents', 'public');
        }

        VehicleDocument::create($data);

        return back()->with('success', 'Document saved.');
    }

    public function update(Request $request, VehicleDocument $document)
    {
        Gate::authorize('transport.manage');

        abort_unless($document->school_id === auth()->user()->school_id, 404);

        $data = $this->validated($request);

        if ($request->hasFile('file')) {
            // Replace rather than accumulate — a renewed insurance certificate
            // supersedes the old scan, and orphaned files are what fills a disk.
            if ($document->file_path) {
                Storage::disk('public')->delete($document->file_path);
            }

            $data['file_path'] = $request->file('file')->store('transport/documents', 'public');
        }

        // A renewal resets the reminder clock. Without this the row keeps its
        // old `last_reminded_on` and the school gets no warning at all before
        // the NEW expiry date.
        if (($data['expires_on'] ?? null) !== optional($document->expires_on)->toDateString()) {
            $data['last_reminded_on'] = null;
        }

        $document->update($data);

        return back()->with('success', 'Document updated.');
    }

    public function destroy(VehicleDocument $document)
    {
        Gate::authorize('transport.manage');

        abort_unless($document->school_id === auth()->user()->school_id, 404);

        // Soft delete, so the file stays: a deleted insurance record may still
        // be the evidence a school needs about the period it covered.
        $document->delete();

        return back()->with('success', 'Document removed.');
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'type' => ['required', Rule::in(array_keys(VehicleDocument::TYPES))],
            'number' => 'nullable|string|max:100',
            'issued_on' => 'nullable|date',
            'expires_on' => 'nullable|date|after_or_equal:issued_on',
            'reminder_days' => 'nullable|integer|min:1|max:180',
            'notes' => 'nullable|string|max:500',
            'file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);
    }
}
