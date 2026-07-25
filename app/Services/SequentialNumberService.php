<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\School;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Generates unique, sequential, per-school document numbers.
 *
 * Format: {PREFIX}/{school_code}/{year}/{padded_sequence}
 * Example: PO/YIS/2026/00042
 */
class SequentialNumberService
{
    /**
     * @param  class-string<Model>  $modelClass  The model whose table holds the numbers.
     * @param  string  $column  The column storing the document number.
     */
    public function generate(School $school, string $prefix, string $modelClass, string $column): string
    {
        return DB::transaction(function () use ($school, $prefix, $modelClass, $column): string {
            /** @var School $lockedSchool */
            $lockedSchool = School::withoutGlobalScopes()
                ->where('id', $school->id)
                ->lockForUpdate()
                ->firstOrFail();

            $year = now()->format('Y');
            $code = strtoupper($lockedSchool->school_code ?? $lockedSchool->short_name ?? 'SCH');
            $base = "{$prefix}/{$code}/{$year}/";

            $last = $modelClass::withoutGlobalScopes()
                ->where('school_id', $lockedSchool->id)
                ->where($column, 'LIKE', $base . '%')
                ->orderByDesc('id')
                ->first();

            $next = 1;
            if ($last) {
                $parts = explode('/', $last->{$column});
                $next = (int) end($parts) + 1;
            }

            $build = fn (int $seq) => $base . str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
            $number = $build($next);

            while ($modelClass::withoutGlobalScopes()
                ->where('school_id', $lockedSchool->id)
                ->where($column, $number)
                ->exists()) {
                $number = $build(++$next);
            }

            return $number;
        });
    }
}
