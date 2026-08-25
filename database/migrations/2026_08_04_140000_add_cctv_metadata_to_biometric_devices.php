<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CCTV Slice 2 — camera metadata + the school-level parent-viewing policy.
 *
 * A camera stays ONE physical device row with several duties (attendance /
 * monitoring / CCTV live-view). Slice 1 showed every push_mode='camera' device
 * on the wall; from here a camera has to be explicitly opted in, and — far more
 * importantly — has to say WHICH class it covers before a teacher or parent can
 * be scoped to it.
 *
 * Everything parent-facing is off by default, at BOTH levels:
 *   - schools.cctv_parent_view_enabled = false  → the school has not turned the
 *     feature on at all, so no camera flag can grant access.
 *   - biometric_devices.is_parent_viewable = false → this particular camera is
 *     not opted in even if the school-wide switch is on.
 * A parent needs both, plus a class match, plus the permitted-hours window, plus
 * consent. See docs/cctv-module-plan.md §5 — parents watching a classroom see
 * OTHER people's children, so nothing here may be implicit.
 *
 * parent_view_start/end are plain TIME columns interpreted in the SCHOOL's
 * timezone (schools.timezone), never the server's — see CctvAccessService.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('biometric_devices', function (Blueprint $table) {
            // Scope: which class/section this camera covers. NULL class_id means
            // the camera is a common area (gate, corridor) — admins/teachers with
            // full cctv.view still see it, but no parent ever can, because parent
            // access is derived from a class match.
            $table->foreignId('school_class_id')->nullable()->after('is_monitoring')
                ->constrained('school_classes')->nullOnDelete();
            $table->foreignId('section_id')->nullable()->after('school_class_id')
                ->constrained('sections')->nullOnDelete();

            // Human labels for the wall.
            $table->string('location')->nullable()->after('section_id')
                ->comment('Human label: "Main Gate", "Class 5A", "Playground"');
            $table->string('zone')->nullable()->after('location')
                ->comment('Wall grouping: "Ground Floor", "Perimeter"');

            // CCTV duty + the parent gate.
            $table->boolean('is_cctv_enabled')->default(true)->after('zone')
                ->comment('Camera participates in the CCTV module (wall + scoped views)');
            $table->boolean('is_parent_viewable')->default(false)->after('is_cctv_enabled')
                ->comment('Parents of the assigned class may view — off by default');
            $table->time('parent_view_start')->nullable()->after('is_parent_viewable')
                ->comment('Permitted-hours window start, in the SCHOOL timezone');
            $table->time('parent_view_end')->nullable()->after('parent_view_start')
                ->comment('Permitted-hours window end, in the SCHOOL timezone');
        });

        Schema::table('schools', function (Blueprint $table) {
            $table->boolean('cctv_parent_view_enabled')->default(false)
                ->comment('School-wide master switch for parent CCTV live-view');
            $table->boolean('cctv_parent_consent_required')->default(true)
                ->comment('Require a per-parent acknowledgement before the first view');
        });
    }

    public function down(): void
    {
        Schema::table('biometric_devices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('school_class_id');
            $table->dropConstrainedForeignId('section_id');
            $table->dropColumn([
                'location',
                'zone',
                'is_cctv_enabled',
                'is_parent_viewable',
                'parent_view_start',
                'parent_view_end',
            ]);
        });

        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn(['cctv_parent_view_enabled', 'cctv_parent_consent_required']);
        });
    }
};
