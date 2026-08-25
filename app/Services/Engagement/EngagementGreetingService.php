<?php

declare(strict_types=1);

namespace App\Services\Engagement;

use App\Models\Certificate;
use App\Models\GeneratedDocument;
use App\Models\School;
use App\Models\Staff;
use App\Models\Student;
use App\Traits\BuildsStudentCardPlaceholders;
use Illuminate\Support\Facades\Storage;

/**
 * Renders + stores an auto-greeting card (birthday / festival) and records the
 * GeneratedDocument. Unlike the manual preview/download (which stores on the
 * private disk), auto-send cards are stored on the PUBLIC disk: push (FCM image)
 * and future WhatsApp media fetch the card by URL, so it must be directly
 * reachable. Cards are regenerable and pruned by the Storage Center's cleanup.
 */
class EngagementGreetingService
{
    use BuildsStudentCardPlaceholders;

    public function __construct(private readonly EngagementRenderService $renderer) {}

    /** Birthday placeholder map for a student (photo embedded + [age]). */
    public function studentBirthdayPlaceholders(Student $student): array
    {
        $map = $this->studentPlaceholders($student);
        $map['[age]'] = (string) ($student->date_of_birth
            ? \Carbon\Carbon::parse($student->date_of_birth)->age
            : '');

        return $map;
    }

    /** Birthday placeholder map for a staff member (name lives on the User). */
    public function staffBirthdayPlaceholders(Staff $staff, School $school): array
    {
        $user = $staff->user;
        $full = $user
            ? (trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')) ?: ($user->name ?? 'Staff'))
            : 'Staff';
        $first = $user->first_name ?? ($user->name ?? 'Staff');

        return [
            '[student_name]'    => $full, // birthday designs reference [student_name]
            '[staff_name]'      => $full,
            '[first_name]'      => (string) $first,
            // A birthday design may reference [class_section]; for staff that
            // slot reads best as the designation/department (never leave a raw tag).
            '[class_section]'   => (string) ($staff->designation ?: ($staff->department ?? '')),
            '[designation]'     => (string) ($staff->designation ?? ''),
            '[department]'      => (string) ($staff->department ?? ''),
            '[dob]'             => (string) (optional($staff->date_of_birth)->format('d F, Y') ?? ''),
            '[age]'             => (string) ($staff->date_of_birth
                ? \Carbon\Carbon::parse($staff->date_of_birth)->age
                : ''),
            '[school_name]'     => (string) $school->name,
            '[school_logo_url]' => (string) ($school->logo_url ?? ''),
            '[current_date]'    => now()->format('d M Y'),
        ];
    }

    /** Festival placeholder map (school + festival details). */
    public function festivalPlaceholders(School $school, string $festivalName, ?string $greetingLine = null): array
    {
        return [
            '[festival_name]'   => $festivalName,
            '[year]'            => (string) now()->year,
            '[greeting_line]'   => (string) ($greetingLine ?? ''),
            '[school_name]'     => (string) $school->name,
            '[school_logo_url]' => (string) ($school->logo_url ?? ''),
            '[current_date]'    => now()->format('d M Y'),
        ];
    }

    /**
     * Render a design with a placeholder map, store the PNG on the public disk,
     * and record a GeneratedDocument. Returns ['url', 'path', 'doc'] or null on
     * failure (caller falls back to a text-only greeting).
     *
     * @param  array<string,string> $placeholders
     */
    public function renderAndStore(
        Certificate $design,
        array $placeholders,
        School $school,
        string $documentType,
        ?int $studentId = null
    ): ?array {
        try {
            $png = $this->renderer->renderToImage($design, $placeholders);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('[Engagement] card render failed: ' . $e->getMessage());
            return null;
        }

        $path = 'engagement/cards/' . $school->id . '/' . now()->format('Y/m/d') . '/'
            . $documentType . '-' . uniqid('', true) . '.png';

        Storage::disk('public')->put($path, $png);

        $doc = GeneratedDocument::create([
            'school_id'      => $school->id,
            'student_id'     => $studentId,
            'certificate_id' => $design->id,
            'document_type'  => $documentType,
            'html_content'   => null,
            'file_path'      => $path,
            'file_disk'      => 'public',
            'generated_by'   => null, // system
            'status'         => 'active',
        ]);

        return [
            'url'  => Storage::disk('public')->url($path),
            'path' => $path,
            'doc'  => $doc,
        ];
    }
}
