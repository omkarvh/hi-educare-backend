<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 1 — give academic_sessions a real shape: dates, lifecycle status,
 * normalized labels, a lock flag, audit columns, and soft deletes.
 *
 * Strictly additive: every column is nullable / defaulted so the ~70 query
 * sites and 16 FK tables that depend on this table keep working untouched.
 * `is_current` and `name` are left exactly as they are. Dates/labels are
 * best-effort backfilled from `name`; admins confirm/adjust them in the UI,
 * and nothing is enforced or locked off inferred data.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('academic_sessions', function (Blueprint $table) {
            $table->date('start_date')->nullable()->after('name');
            $table->date('end_date')->nullable()->after('start_date');
            $table->string('status')->nullable()->after('is_current')
                ->comment('draft, upcoming, active, locked, archived');
            $table->boolean('is_locked')->default(false)->after('status');
            $table->string('code')->nullable()->after('is_locked')
                ->comment('normalized machine key, e.g. 2026-2027');
            $table->string('short_label')->nullable()->after('code')
                ->comment('stored display short form, e.g. 26-27');
            $table->integer('sort_order')->default(0)->after('short_label');
            $table->timestamp('locked_at')->nullable()->after('sort_order');
            $table->unsignedBigInteger('locked_by')->nullable()->after('locked_at');
            $table->unsignedBigInteger('created_by')->nullable()->after('locked_by');
            $table->json('settings')->nullable()->after('created_by');
            $table->softDeletes();
        });

        $this->backfill();
    }

    public function down(): void
    {
        Schema::table('academic_sessions', function (Blueprint $table) {
            $table->dropColumn([
                'start_date', 'end_date', 'status', 'is_locked', 'code',
                'short_label', 'sort_order', 'locked_at', 'locked_by',
                'created_by', 'settings',
            ]);
            $table->dropSoftDeletes();
        });
    }

    /**
     * Best-effort backfill. Defensive per-row so a single odd name can never
     * abort the migration.
     */
    private function backfill(): void
    {
        $today = Carbon::today();

        foreach (DB::table('academic_sessions')->orderBy('id')->get() as $s) {
            try {
                [$start, $end, $code, $short] = $this->parseName($s->name);

                DB::table('academic_sessions')->where('id', $s->id)->update([
                    'start_date'  => $start,
                    'end_date'    => $end,
                    'code'        => $code,
                    'short_label' => $short,
                    'status'      => $this->statusFor($s, $start, $end, $today),
                    'sort_order'  => $s->id,
                ]);
            } catch (\Throwable $e) {
                // Leave this row's new columns null; admin can fill them in the UI.
            }
        }
    }

    /**
     * Parse a session name into [start_date, end_date, code, short_label].
     * Assumes an April–March academic year for two-year names (the dominant
     * convention here); single-year names map to Jan–Dec. Unparseable → nulls.
     *
     * @return array{0:?string,1:?string,2:?string,3:?string}
     */
    private function parseName(?string $name): array
    {
        $name = (string) $name;

        // YYYY-YYYY  (e.g. 2026-2027, 2026/2027, "2026 to 2027")
        if (preg_match('/(\d{4})\s*[\-\/]\s*(\d{4})/', $name, $m)
            || preg_match('/(\d{4})\s+to\s+(\d{4})/i', $name, $m)) {
            return $this->range((int) $m[1], (int) $m[2]);
        }

        // YYYY-YY  (e.g. 2026-27)
        if (preg_match('/(\d{4})\s*[\-\/]\s*(\d{2})(?!\d)/', $name, $m)) {
            $y1 = (int) $m[1];
            $y2 = (int) (substr($m[1], 0, 2) . $m[2]);
            if ($y2 < $y1) {
                $y2 = $y1 + 1;
            }
            return $this->range($y1, $y2);
        }

        // Single YYYY  (e.g. 2026)
        if (preg_match('/(\d{4})/', $name, $m)) {
            $y = (int) $m[1];
            return [
                Carbon::create($y, 1, 1)->toDateString(),
                Carbon::create($y, 12, 31)->toDateString(),
                (string) $y,
                substr((string) $y, -2),
            ];
        }

        return [null, null, null, null];
    }

    /** Build an April 1 → March 31 range for a two-year session. */
    private function range(int $y1, int $y2): array
    {
        return [
            Carbon::create($y1, 4, 1)->toDateString(),
            Carbon::create($y2, 3, 31)->toDateString(),
            $y1 . '-' . $y2,
            substr((string) $y1, -2) . '-' . substr((string) $y2, -2),
        ];
    }

    /**
     * The current session is always 'active'. Otherwise infer from the dates:
     * before start → upcoming, after end → archived, within → active.
     * Unknown dates default to 'active' so nothing is unexpectedly hidden.
     */
    private function statusFor(object $s, ?string $start, ?string $end, Carbon $today): string
    {
        if (! empty($s->is_current)) {
            return 'active';
        }

        if ($start && $end) {
            if ($today->lt(Carbon::parse($start))) {
                return 'upcoming';
            }
            if ($today->gt(Carbon::parse($end))) {
                return 'archived';
            }
            return 'active';
        }

        return 'active';
    }
};
