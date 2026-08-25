<?php

namespace App\Http\Controllers\School\Compliance;

use App\Http\Controllers\Controller;
use App\Models\ComplianceDocument;
use App\Models\Staff;
use App\Services\Compliance\DocumentExpiryService;
use App\Services\Compliance\FieldLayerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * The statutory Document Vault. School-level and staff statutory documents with
 * category (from the installed pack), issue/expiry dates and computed status.
 * Files live on the private (local) disk and are streamed via an authorised
 * download route — never a public URL.
 */
class ComplianceDocumentController extends Controller
{
    /** Owner types offered in the create form (student docs deferred to a later phase). */
    private const OWNER_TYPES = [
        ComplianceDocument::OWNER_SCHOOL => 'School',
        ComplianceDocument::OWNER_STAFF  => 'Staff',
    ];

    public function __construct()
    {
        $this->middleware('permission:compliance.view')->only(['index', 'download']);
        $this->middleware('permission:compliance.manage')->only(['create', 'store', 'edit', 'update', 'destroy']);
    }

    public function index(Request $request, DocumentExpiryService $expiry)
    {
        $school    = Auth::user()->school;
        $ownerType = array_key_exists($request->query('owner_type'), self::OWNER_TYPES)
            ? $request->query('owner_type')
            : ComplianceDocument::OWNER_SCHOOL;

        $status   = $request->query('status');
        $category = $request->query('category');
        $search   = trim((string) $request->query('q', ''));

        $base = fn () => ComplianceDocument::where('school_id', $school->id)
            ->where('owner_type', $ownerType);

        // Status tiles always count the WHOLE owner-type set, not the filtered
        // page — they are the summary you filter *with*, so they must not move
        // when a filter is applied.
        $counts = $base()->selectRaw('status, COUNT(*) as c')->groupBy('status')
            ->pluck('c', 'status')->all();
        $counts = [
            'expired'  => (int) ($counts[ComplianceDocument::STATUS_EXPIRED] ?? 0),
            'expiring' => (int) ($counts[ComplianceDocument::STATUS_EXPIRING] ?? 0),
            'valid'    => (int) ($counts[ComplianceDocument::STATUS_VALID] ?? 0),
        ];

        $query = $base()
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($category, fn ($q) => $q->where('category', $category))
            ->when($search, fn ($q) => $q->where(fn ($w) => $w
                ->where('title', 'like', "%{$search}%")
                ->orWhere('doc_number', 'like', "%{$search}%")
                ->orWhere('issuing_authority', 'like', "%{$search}%")))
            ->orderByRaw("FIELD(status, 'expired','expiring','valid','no_expiry')")
            ->orderBy('expiry_date');

        $documents = $query->paginate(25)->withQueryString();

        // Enrich staff docs with owner name for display.
        $staffNames = [];
        if ($ownerType === ComplianceDocument::OWNER_STAFF) {
            $ids = $documents->pluck('owner_id')->filter()->unique();
            $staffNames = Staff::whereIn('id', $ids)->with('user')->get()
                ->mapWithKeys(fn ($s) => [$s->id => optional($s->user)->name ?? ('Staff #' . $s->id)])->all();
        }

        // Category filter options: what the packs expect, plus anything already
        // filed under a category the packs no longer declare (so nothing hides).
        $categories = collect($expiry->expectedCategories($school, $ownerType))
            ->map(fn ($meta, $key) => $meta['label'] ?? $key);
        foreach ($base()->distinct()->pluck('category') as $used) {
            $categories[$used] ??= $used;
        }

        return view('school.compliance.documents.index', [
            'documents'  => $documents,
            'ownerType'  => $ownerType,
            'ownerTypes' => self::OWNER_TYPES,
            'staffNames' => $staffNames,
            'counts'     => $counts,
            'status'     => $status,
            'category'   => $category,
            'search'     => $search,
            'categories' => $categories->sort(),
        ]);
    }

    public function create(Request $request, DocumentExpiryService $expiry, FieldLayerService $fields)
    {
        $school    = Auth::user()->school;
        $ownerType = array_key_exists($request->query('owner_type'), self::OWNER_TYPES)
            ? $request->query('owner_type')
            : ComplianceDocument::OWNER_SCHOOL;

        return view('school.compliance.documents.create', [
            'ownerType'  => $ownerType,
            'ownerTypes' => self::OWNER_TYPES,
            'categories' => $expiry->expectedCategories($school, $ownerType),
            'staff'      => $ownerType === ComplianceDocument::OWNER_STAFF ? $this->staffOptions($school) : collect(),
            'document'   => new ComplianceDocument(['reminder_days' => DocumentExpiryService::DEFAULT_REMINDER_DAYS]),
        ]);
    }

    public function store(Request $request, DocumentExpiryService $expiry)
    {
        $school = Auth::user()->school;
        $data = $this->validateDocument($request);

        $data['school_id'] = $school->id;
        if ($data['owner_type'] === ComplianceDocument::OWNER_SCHOOL) {
            $data['owner_id'] = null;
        }

        if ($request->hasFile('file')) {
            $data['file_path'] = $request->file('file')->store("compliance-documents/{$school->id}");
        }

        $doc = new ComplianceDocument($data);
        $doc->status = $expiry->computeStatus($doc);
        $doc->save();

        app(\App\Services\Compliance\ComplianceActionService::class)->forget($school);

        return redirect()
            ->route('school.compliance.documents.index', ['owner_type' => $doc->owner_type])
            ->with('success', 'Document added.');
    }

    public function edit(ComplianceDocument $document, DocumentExpiryService $expiry)
    {
        $this->authoriseOwnership($document);
        $school = Auth::user()->school;

        return view('school.compliance.documents.edit', [
            'document'   => $document,
            'ownerType'  => $document->owner_type,
            'ownerTypes' => self::OWNER_TYPES,
            'categories' => $expiry->expectedCategories($school, $document->owner_type),
            'staff'      => $document->owner_type === ComplianceDocument::OWNER_STAFF ? $this->staffOptions($school) : collect(),
        ]);
    }

    public function update(Request $request, ComplianceDocument $document, DocumentExpiryService $expiry)
    {
        $this->authoriseOwnership($document);
        $school = Auth::user()->school;
        $data = $this->validateDocument($request);

        if ($data['owner_type'] === ComplianceDocument::OWNER_SCHOOL) {
            $data['owner_id'] = null;
        }

        if ($request->hasFile('file')) {
            if ($document->file_path) {
                Storage::delete($document->file_path);
            }
            $data['file_path'] = $request->file('file')->store("compliance-documents/{$school->id}");
        }

        // Verify toggle
        if ($request->boolean('verified') && !$document->isVerified()) {
            $data['verified_by'] = Auth::id();
            $data['verified_at'] = now();
        } elseif (!$request->boolean('verified')) {
            $data['verified_by'] = null;
            $data['verified_at'] = null;
        }

        $document->fill($data);
        $document->status = $expiry->computeStatus($document);
        $document->save();

        app(\App\Services\Compliance\ComplianceActionService::class)->forget($school);

        return redirect()
            ->route('school.compliance.documents.index', ['owner_type' => $document->owner_type])
            ->with('success', 'Document updated.');
    }

    public function destroy(ComplianceDocument $document)
    {
        $this->authoriseOwnership($document);
        $ownerType = $document->owner_type;

        if ($document->file_path) {
            Storage::delete($document->file_path);
        }
        $document->delete();

        app(\App\Services\Compliance\ComplianceActionService::class)->forget(Auth::user()->school);

        return redirect()
            ->route('school.compliance.documents.index', ['owner_type' => $ownerType])
            ->with('success', 'Document deleted.');
    }

    public function download(ComplianceDocument $document)
    {
        $this->authoriseOwnership($document);

        if (!$document->file_path || !Storage::exists($document->file_path)) {
            abort(404);
        }

        return Storage::download($document->file_path, $document->title . '.' . pathinfo($document->file_path, PATHINFO_EXTENSION));
    }

    // ---------------------------------------------------------------------

    private function validateDocument(Request $request): array
    {
        $data = $request->validate([
            'owner_type'        => 'required|in:school,staff',
            'owner_id'          => 'nullable|integer',
            'category'          => 'required|string|max:64',
            'title'             => 'required|string|max:255',
            'doc_number'        => 'nullable|string|max:255',
            'issuing_authority' => 'nullable|string|max:255',
            'issue_date'        => 'nullable|date',
            'expiry_date'       => 'nullable|date|after_or_equal:issue_date',
            'reminder_days'     => 'nullable|array',
            'reminder_days.*'   => 'integer|min:1|max:365',
            'notes'             => 'nullable|string|max:2000',
            'file'              => 'nullable|file|max:10240|mimes:pdf,jpg,jpeg,png,webp,doc,docx',
        ]);

        // Staff docs must name an owner belonging to this school.
        if ($data['owner_type'] === ComplianceDocument::OWNER_STAFF) {
            $ok = Staff::where('school_id', Auth::user()->school_id)
                ->where('id', $data['owner_id'] ?? 0)->exists();
            abort_unless($ok, 422, 'Select a valid staff member.');
        }

        return $data;
    }

    /** Guard against IDOR: the route-model-bound doc must belong to this school. */
    private function authoriseOwnership(ComplianceDocument $document): void
    {
        abort_unless((int) $document->school_id === (int) Auth::user()->school_id, 404);
    }

    private function staffOptions($school)
    {
        return Staff::where('school_id', $school->id)
            ->with('user')
            ->get()
            ->map(fn ($s) => ['id' => $s->id, 'name' => optional($s->user)->name ?? ('Staff #' . $s->id)])
            ->sortBy('name')
            ->values();
    }
}
