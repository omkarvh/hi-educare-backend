<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\InventorySale;
use App\Models\School;
use Illuminate\Support\Facades\DB;

/**
 * Generates unique, sequential inventory sale invoice numbers per school.
 *
 * Format: INV/{school_code}/{year}/{padded_sequence}
 * Example: INV/YIS/2026/00042
 */
class InventoryInvoiceNumberService
{
    public function generate(School $school): string
    {
        return DB::transaction(function () use ($school): string {
            /** @var School $lockedSchool */
            $lockedSchool = School::withoutGlobalScopes()
                ->where('id', $school->id)
                ->lockForUpdate()
                ->firstOrFail();

            $year = now()->format('Y');
            $schoolCode = strtoupper($lockedSchool->school_code ?? $lockedSchool->short_name ?? 'SCH');
            $prefix = "INV/{$schoolCode}/{$year}/";

            $lastSale = InventorySale::withoutGlobalScopes()
                ->where('school_id', $lockedSchool->id)
                ->where('invoice_number', 'LIKE', $prefix . '%')
                ->orderByDesc('id')
                ->first();

            $nextSequence = 1;
            if ($lastSale) {
                $parts = explode('/', $lastSale->invoice_number);
                $nextSequence = (int) end($parts) + 1;
            }

            $build = fn (int $seq) => $prefix . str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
            $invoiceNumber = $build($nextSequence);

            while (InventorySale::withoutGlobalScopes()
                ->where('school_id', $lockedSchool->id)
                ->where('invoice_number', $invoiceNumber)
                ->exists()) {
                $invoiceNumber = $build(++$nextSequence);
            }

            return $invoiceNumber;
        });
    }
}
