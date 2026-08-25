<?php

namespace App\Console\Commands;

use App\Services\Compliance\DocumentExpiryService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Daily recompute of compliance-document statuses across every school (no Auth
 * context → SchoolScope is inert, so this sweeps all tenants). Persists fresh
 * statuses and logs a per-school summary of expiring/expired documents.
 *
 * Notification delivery (email/SMS/WhatsApp to school admins) is a deliberate
 * extension point — mirrors SendAssetMaintenanceReminders. Statuses surface in
 * real time through the Compliance dashboard, Document Vault and Checklist; a
 * later pass can dispatch a ComplianceDocumentExpiry notification here once its
 * notification type + templates are seeded.
 */
class ScanComplianceDocuments extends Command
{
    protected $signature = 'compliance:scan-documents';

    protected $description = 'Recompute statutory document statuses and surface expiring/expired documents per school.';

    public function handle(DocumentExpiryService $service): int
    {
        $summary = $service->scan();

        if (empty($summary)) {
            $this->info('No compliance documents with expiry dates to scan.');
            return self::SUCCESS;
        }

        $flagged = 0;
        foreach ($summary as $schoolId => $counts) {
            if ($counts['expiring'] === 0 && $counts['expired'] === 0) {
                continue;
            }
            $flagged++;
            Log::info('Compliance document scan', [
                'school_id' => $schoolId,
                'expiring'  => $counts['expiring'],
                'expired'   => $counts['expired'],
                'total'     => $counts['total'],
            ]);
            $this->line("School #{$schoolId}: {$counts['expiring']} expiring, {$counts['expired']} expired (of {$counts['total']}).");

            // Extension point: notify school admins of this school here.
        }

        $this->info("Scanned " . count($summary) . " school(s); {$flagged} with action needed.");

        return self::SUCCESS;
    }
}
