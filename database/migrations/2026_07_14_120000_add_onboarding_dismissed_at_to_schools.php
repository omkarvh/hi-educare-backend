<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Separate "I skipped the wizard for now" from "my school is actually set up".
 *
 * OnboardingController::skip() used to write onboarding_completed_at — the same column that
 * means "fully onboarded". So skipping permanently marked a school as complete: the admin was
 * dropped on an empty dashboard with no classes, no subjects and no way back into the wizard,
 * and the system believed setup was finished.
 *
 * Skipping now writes onboarding_dismissed_at instead. That stops the forced redirect into the
 * wizard (which is all the user asked for) while leaving onboarding_completed_at null, so the
 * dashboard can keep showing a "finish setting up" checklist until the work is really done.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->timestamp('onboarding_dismissed_at')->nullable()->after('onboarding_completed_at');
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn('onboarding_dismissed_at');
        });
    }
};
