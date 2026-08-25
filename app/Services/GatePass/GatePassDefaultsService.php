<?php

declare(strict_types=1);

namespace App\Services\GatePass;

use App\Models\GatePass;
use App\Models\GatePassReason;
use App\Models\GatePassSetting;

/**
 * Installs and resolves a school's gate pass policy: the settings row and the reason
 * catalogue. Both are created lazily on first use so a school that never opens the module
 * carries no rows, and the P0 migration can backfill existing schools with the same code.
 *
 * All lookups bypass SchoolScope and filter on an explicit school_id, so this is safe to
 * call from a migration, a console command, or a superadmin context where no school is
 * pinned on the session.
 */
class GatePassDefaultsService
{
    /**
     * Default reason catalogue. Shape:
     *   [name, applies_to, attendance effect, requires_approval, requires_parent_consent]
     *
     * "School event / match" and "Official duty" keep the person Present — they are working
     * or representing the school, not absent.
     *
     * `requires_approval` is false throughout on purpose: whether an office-issued pass
     * needs a second signature is a *school* policy (gate_pass_settings), not a property
     * of the reason. The per-reason flag exists so a school can single out one reason —
     * "Family emergency", say — as always needing the principal, and it only ever adds a
     * requirement, never removes one.
     */
    public const DEFAULT_REASONS = [
        ['Sick / unwell',            GatePassReason::APPLIES_STUDENT, GatePass::EFFECT_HALF_DAY,     false, true],
        ['Parent pickup',            GatePassReason::APPLIES_STUDENT, GatePass::EFFECT_HALF_DAY,     false, true],
        ['Doctor appointment',       GatePassReason::APPLIES_STUDENT, GatePass::EFFECT_HALF_DAY,     false, true],
        ['Family emergency',         GatePassReason::APPLIES_STUDENT, GatePass::EFFECT_HALF_DAY,     false, true],
        ['School event / match',     GatePassReason::APPLIES_STUDENT, GatePass::EFFECT_KEEP_PRESENT, false, false],
        ['Personal work',            GatePassReason::APPLIES_STAFF,   GatePass::EFFECT_NONE,         false, false],
        ['Bank / official errand',   GatePassReason::APPLIES_STAFF,   GatePass::EFFECT_NONE,         false, false],
        ['Official duty — off campus', GatePassReason::APPLIES_STAFF, GatePass::EFFECT_KEEP_PRESENT, false, false],
        ['Medical',                  GatePassReason::APPLIES_STAFF,   GatePass::EFFECT_NONE,         false, false],
        ['Other',                    GatePassReason::APPLIES_BOTH,    GatePass::EFFECT_NONE,         false, false],
    ];

    /**
     * The school's settings row, created on first access.
     */
    public function settingsFor(int $schoolId): GatePassSetting
    {
        $setting = GatePassSetting::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->first();

        if ($setting) {
            return $setting;
        }

        $setting = new GatePassSetting(GatePassSetting::DEFAULTS);
        $setting->school_id = $schoolId;
        $setting->save();

        return $setting;
    }

    /**
     * A settings object that is never persisted — for read-only callers (the parent app,
     * a report) that should not create rows as a side effect of being viewed.
     */
    public function settingsOrDefault(int $schoolId): GatePassSetting
    {
        $setting = GatePassSetting::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->first();

        if ($setting) {
            return $setting;
        }

        $setting = new GatePassSetting(GatePassSetting::DEFAULTS);
        $setting->school_id = $schoolId;

        return $setting;
    }

    /**
     * Install the default reason catalogue, once.
     *
     * Deliberately a no-op when the school already has *any* reason row: a school that
     * renamed or deleted the defaults has made a decision, and re-adding what they removed
     * on the next page load would be a bug, not a repair.
     *
     * @return int number of reasons created
     */
    public function ensureReasons(int $schoolId): int
    {
        $hasAny = GatePassReason::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->exists();

        if ($hasAny) {
            return 0;
        }

        $created = 0;
        foreach (self::DEFAULT_REASONS as $index => [$name, $appliesTo, $effect, $requiresApproval, $requiresConsent]) {
            $reason = new GatePassReason([
                'name' => $name,
                'applies_to' => $appliesTo,
                'default_attendance_effect' => $effect,
                'requires_approval' => $requiresApproval,
                'requires_parent_consent' => $requiresConsent,
                'is_active' => true,
                'sort_order' => $index,
            ]);
            $reason->school_id = $schoolId;
            $reason->save();

            $created++;
        }

        return $created;
    }

    /**
     * One call for the module's entry points: settings row + reason catalogue in place.
     */
    public function install(int $schoolId): void
    {
        $this->settingsFor($schoolId);
        $this->ensureReasons($schoolId);
    }
}
