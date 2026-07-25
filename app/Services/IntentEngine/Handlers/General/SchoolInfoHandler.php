<?php

declare(strict_types=1);

namespace App\Services\IntentEngine\Handlers\General;

use App\Models\User;
use App\Services\IntentEngine\Contracts\AbstractIntentHandler;
use App\Services\IntentEngine\ExtractedParams;

/**
 * Handles school information queries:
 *   - "School info"
 *   - "School address"
 *   - "Contact details"
 *   - "School email"
 *   - "School phone number"
 */
class SchoolInfoHandler extends AbstractIntentHandler
{
    public function name(): string
    {
        return 'school.info';
    }

    public function description(): string
    {
        return 'View school information — name, address, contact details';
    }

    public function domain(): string
    {
        return 'general';
    }

    public function keywords(): array
    {
        return ['school', 'institute', 'institution', 'campus'];
    }

    public function requiredContext(): array
    {
        return ['info', 'information', 'address', 'contact', 'email', 'phone', 'details', 'about'];
    }

    public function priority(): int
    {
        return 30;
    }

    public function execute(ExtractedParams $params, User $user, int $schoolId, string $portal): array
    {
        $school = $this->getSchool($schoolId);
        $currentSession = $this->getCurrentSession($schoolId);

        return [
            'name'            => $school->name,
            'address'         => $school->address ?? 'Not set',
            'email'           => $school->email ?? 'Not set',
            'phone'           => $school->phone ?? 'Not set',
            'website'         => $school->website ?? '',
            'tagline'         => $school->tagline ?? '',
            'academic_session' => $currentSession?->name ?? 'N/A',
            'total_staff'     => $school->staff()->count(),
        ];
    }

    public function formatResponse(array $data, ExtractedParams $params): string
    {
        $lines = [
            "🏫 **{$data['name']}**",
            '',
        ];

        if (!empty($data['tagline'])) {
            $lines[] = "_{$data['tagline']}_";
            $lines[] = '';
        }

        $lines[] = $this->buildSummaryBlock([
            'address'          => "📍 {$data['address']}",
            'email'            => "📧 {$data['email']}",
            'phone'            => "📞 {$data['phone']}",
            'academic_session' => "📅 {$data['academic_session']}",
            'total_staff'      => "👨‍🏫 {$this->formatNumber($data['total_staff'])}",
        ]);

        if (!empty($data['website'])) {
            $lines[] = "- **Website:** 🌐 {$data['website']}";
        }

        return implode("\n", $lines);
    }
}
