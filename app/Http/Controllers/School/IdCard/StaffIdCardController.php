<?php

namespace App\Http\Controllers\School\IdCard;

use App\Http\Controllers\Controller;
use App\Models\Staff;
use App\Models\Certificate;
use App\Models\Department;
use App\Models\Designation;
use App\Models\GeneratedDocument;
use App\Services\FabricCardData;
use App\Traits\GeneratesCardDocuments;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class StaffIdCardController extends Controller
{
    use GeneratesCardDocuments;

    /**
     * Display the ID card generation page with filters.
     */
    public function index(Request $request): \Illuminate\View\View
    {
        $schoolId = Auth::user()->school_id;

        $departments = Department::where('school_id', $schoolId)->orderBy('name')->get();
        $designations = Designation::where('school_id', $schoolId)->orderBy('name')->get();
        $roles = \Spatie\Permission\Models\Role::all();
        $templates = Certificate::where('type', 'staff_id_card')
            ->where('school_id', $schoolId)
            ->get();

        // Build staff query — always load all by default, filter if params present
        $query = Staff::where('school_id', $schoolId)->with('user');

        if ($request->filled('role_id')) {
            $query->whereHas('user.roles', function ($q) use ($request) {
                $q->where('id', $request->role_id);
            });
        }

        if ($request->filled('department')) {
            $query->where('department', $request->department);
        }

        if ($request->filled('designation')) {
            $query->where('designation', $request->designation);
        }

        $staffMembers = $query->orderBy('id')->get();

        return view('school.id-cards.staff', compact(
            'departments',
            'designations',
            'templates',
            'staffMembers',
            'roles'
        ));
    }

    /**
     * Generate the ID Cards — delegates to the shared imposition/PDF pipeline
     * (same engine as student documents: mm-accurate N-up grid, cut marks,
     * duplex backs, cut-and-stack, Canvas Designer per-staff rendering,
     * Browsershot PDF with DomPDF fallback).
     */
    public function generate(Request $request)
    {
        $request->validate([
            'staff_ids' => 'required|array|min:1',
            'template_id' => 'required|exists:certificates,id',
            'generation_mode' => 'required|in:id_card_grid,single_page',
            'output_type' => 'required|in:preview,pdf,images_zip',
        ] + $this->layoutValidationRules());

        // Per-card image export needs the imposed (grid) preview so each card
        // renders as its own canvas/cell — force grid mode for both the direct
        // server export (images_zip) and the client-side export (auto_images).
        if ($request->output_type === 'images_zip' || $request->boolean('auto_images')) {
            $request->merge(['generation_mode' => 'id_card_grid']);
        }

        $template = Certificate::findOrFail($request->template_id);
        $staffMembers = Staff::whereIn('id', $request->staff_ids)
            ->with(['user', 'school'])
            ->get();

        if ($staffMembers->isEmpty()) {
            return redirect()->back()->with('error', 'No staff members found for the selected criteria.');
        }

        $templateContent = html_entity_decode($template->content, ENT_QUOTES, 'UTF-8');

        $useFabric = $this->wantsFabricRender($request, $template);
        $wantsBack = in_array($request->input('back_mode'), ['duplex', 'side_by_side'], true)
            && $request->generation_mode === 'id_card_grid';
        $backTemplateContent = ($wantsBack && $template->back_content)
            ? html_entity_decode($template->back_content, ENT_QUOTES, 'UTF-8')
            : null;
        $useFabricBack = $useFabric && $wantsBack && !empty($template->back_content_json);

        $generatedDocs = [];
        $fabricDocs = [];
        $backDocs = [];
        $fabricBackDocs = [];
        $labels = [];

        foreach ($staffMembers as $staff) {
            $placeholders = $this->getPlaceholders($staff);
            $finalHtml = str_replace(array_keys($placeholders), array_values($placeholders), $templateContent);
            $generatedDocs[] = $finalHtml;
            $labels[] = ($staff->user->name ?? 'Staff') . '_' . ($staff->staff_id_card ?: $staff->id);

            if ($useFabric) {
                $doc = FabricCardData::substitute($template->content_json, $placeholders);
                if ($doc === null) {
                    $useFabric = false;
                } else {
                    $fabricDocs[] = $doc;
                }
            }
            if ($backTemplateContent !== null) {
                $backDocs[] = str_replace(array_keys($placeholders), array_values($placeholders), $backTemplateContent);
            }
            if ($useFabricBack) {
                $backDoc = FabricCardData::substitute($template->back_content_json, $placeholders);
                if ($backDoc === null) {
                    $useFabricBack = false;
                } else {
                    $fabricBackDocs[] = $backDoc;
                }
            }

            // Archive if requested
            if ($request->boolean('archive_document')) {
                GeneratedDocument::create([
                    'school_id' => auth()->user()->school_id,
                    'student_id' => null,
                    'certificate_id' => $template->id,
                    'document_type' => 'staff_id_card',
                    'html_content' => $finalHtml,
                    'generated_by' => auth()->id(),
                    'status' => 'active',
                ]);
            }
        }

        return $this->respondWithDocuments($request, $template, $generatedDocs, [
            'fabricDocs' => $useFabric ? $fabricDocs : null,
            'backDocs' => $backTemplateContent !== null ? $backDocs : null,
            'fabricBackDocs' => $useFabricBack ? $fabricBackDocs : null,
            'pdfAction' => route('school.id-cards.staff.generate'),
            'labels' => $labels,
            'allowImagesZip' => true,
        ]);
    }

    /**
     * Build the placeholder replacement map for a staff member.
     */
    private function getPlaceholders(Staff $staff): array
    {
        // Staff Photo — base64 encoded for PDF compatibility
        $photoUrl = '';
        if ($staff->photo && Storage::disk('public')->exists($staff->photo)) {
            $imageData = Storage::disk('public')->get($staff->photo);
            $imageMime = Storage::disk('public')->mimeType($staff->photo);
            $photoUrl = 'data:' . $imageMime . ';base64,' . base64_encode($imageData);
        } else {
            // Provide a default transparent pixel or a generic base64 avatar to prevent broken images
            $photoUrl = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';
        }

        // School Logo — base64 encoded
        $schoolLogoUrl = '';
        if ($staff->school && $staff->school->logo && Storage::disk('public')->exists($staff->school->logo)) {
            $logoData = Storage::disk('public')->get($staff->school->logo);
            $logoMime = Storage::disk('public')->mimeType($staff->school->logo);
            $schoolLogoUrl = 'data:' . $logoMime . ';base64,' . base64_encode($logoData);
        } else {
            $schoolLogoUrl = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';
        }

        // School Signature — base64 encoded
        $signatureUrl = '';
        if ($staff->school && $staff->school->signature && Storage::disk('public')->exists($staff->school->signature)) {
            $sigData = Storage::disk('public')->get($staff->school->signature);
            $sigMime = Storage::disk('public')->mimeType($staff->school->signature);
            $signatureUrl = 'data:' . $sigMime . ';base64,' . base64_encode($sigData);
        }

        // Resolve department/designation names if stored as IDs
        $deptName = is_numeric($staff->department)
            ? (Department::find($staff->department)?->name ?? $staff->department)
            : ($staff->department ?? '');
        $desigName = is_numeric($staff->designation)
            ? (Designation::find($staff->designation)?->name ?? $staff->designation)
            : ($staff->designation ?? '');

        // QR Code (SVG base64 — no Imagick dependency)
        $staffIdentifier = (string)($staff->staff_id_card ?? $staff->id);
        $qrCodeUrl = '';
        try {
            $qrCodeSvg = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')
                ->size(150)
                ->generate($staffIdentifier);
            $qrCodeUrl = 'data:image/svg+xml;base64,' . base64_encode($qrCodeSvg);
        } catch (\Exception $e) {
            Log::error("Staff ID Card QR Code Error: " . $e->getMessage());
        }

        // Barcode (PNG base64 via milon/barcode)
        $barcodeUrl = '';
        try {
            $barcodeGenerator = new \Milon\Barcode\DNS1D();
            $barcodeUrl = 'data:image/png;base64,' . $barcodeGenerator->getBarcodePNG($staffIdentifier, 'C128', 2, 40);
        } catch (\Exception $e) {
            Log::error("Staff ID Card Barcode Error: " . $e->getMessage());
        }

        // Secure, signed, school-scoped QR for QR-attendance scanning (locally rendered SVG).
        $secureQrUrl = '';
        try {
            $secureToken = app(\App\Services\Attendance\QrTokenService::class)->makeForStaff($staff);
            $secureSvg = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(150)->generate($secureToken);
            $secureQrUrl = 'data:image/svg+xml;base64,' . base64_encode($secureSvg);
        } catch (\Exception $e) {
            Log::error("Staff ID Card Secure QR Error: " . $e->getMessage());
        }

        return [
            '[staff_name]' => $staff->user->name ?? '',
            '[staff_no]' => $staff->staff_id_card ?? 'N/A',
            '[designation]' => $desigName,
            '[department]' => $deptName,
            '[phone]' => $staff->phone ?? '',
            '[email]' => $staff->user->email ?? '',
            '[gender]' => $staff->gender ?? '',
            '[date_of_birth]' => $staff->date_of_birth ? $staff->date_of_birth->format('d-M-Y') : '',
            '[date_of_joining]' => $staff->date_of_joining ? $staff->date_of_joining->format('d-M-Y') : '',
            '[blood_group]' => $staff->blood_group ?? '',
            '[address]' => $staff->address ?? '',
            '[father_name]' => $staff->father_name ?? '',
            '[qualification]' => $staff->qualification ?? '',
            '[staff_photo_url]' => $photoUrl,
            '[school_name]' => $staff->school->name ?? '',
            '[school_address]' => $staff->school->address ?? '',
            '[school_phone]' => $staff->school->phone ?? '',
            '[school_email]' => $staff->school->email ?? '',
            '[school_logo_url]' => $schoolLogoUrl,
            '[signature_url]' => $signatureUrl,
            '[qr_code_url]' => $qrCodeUrl,
            '[barcode_url]' => $barcodeUrl,
            '[secure_attendance_qr]' => $secureQrUrl,
            '[current_date]' => now()->format('d F, Y'),
            
            // --- ALIASES ---
            // If a user copy-pasted a student template, gracefully map student tags to staff data
            '[student_name]' => $staff->user->name ?? '',
            '[student_photo_url]' => $photoUrl,
            '[admission_no]' => $staff->staff_id_card ?? 'N/A',
        ];
    }
}
