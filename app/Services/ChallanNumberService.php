<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\FeeChallan;
use App\Models\School;
use Illuminate\Support\Facades\DB;

/**
 * Generates unique, sequential challan numbers per school.
 *
 * Format: VCH/{school_code}/{year}/{padded_sequence}
 * Example: VCH/YIS/2026/00142
 */
class ChallanNumberService
{
    /**
     * Generate the next challan number for the given school.
     */
    public function generate(School $school): string
    {
        return DB::transaction(function () use ($school): string {
            // Row-level lock on school to serialize concurrent challan generation
            /** @var School $lockedSchool */
            $lockedSchool = School::withoutGlobalScopes()
                ->where('id', $school->id)
                ->lockForUpdate()
                ->firstOrFail();

            $year = now()->format('Y');
            $schoolCode = strtoupper($lockedSchool->school_code ?? $lockedSchool->short_name ?? 'SCH');

            // Find the highest existing challan number for this school + year
            $lastChallan = FeeChallan::withoutGlobalScopes()
                ->where('school_id', $lockedSchool->id)
                ->where('challan_number', 'LIKE', "VCH/{$schoolCode}/{$year}/%")
                ->orderByDesc('id')
                ->first();

            $nextSequence = 1;
            if ($lastChallan) {
                $parts = explode('/', $lastChallan->challan_number);
                $lastSequence = (int) end($parts);
                $nextSequence = $lastSequence + 1;
            }

            $paddedSequence = str_pad((string) $nextSequence, 5, '0', STR_PAD_LEFT);
            $challanNumber = "VCH/{$schoolCode}/{$year}/{$paddedSequence}";

            // Uniqueness safety check
            while (FeeChallan::withoutGlobalScopes()->where('challan_number', $challanNumber)->exists()) {
                $nextSequence++;
                $paddedSequence = str_pad((string) $nextSequence, 5, '0', STR_PAD_LEFT);
                $challanNumber = "VCH/{$schoolCode}/{$year}/{$paddedSequence}";
            }

            return $challanNumber;
        });
    }
}
