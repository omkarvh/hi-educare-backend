<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-school Firebase config (white-label / Tier B).
 *
 * Lets a school ship its own app package name (its own Play/App Store listing)
 * while the client app is initialised entirely from the backend at login — no
 * baked google-services.json needed. Each package name registered in the shared
 * Firebase project has its OWN App ID + API Key; those are stored here per school
 * and returned in the login `firebase_config`.
 *
 * The Messaging Sender ID / Project ID and the sending Service Account stay
 * platform-global (Tier B = same Firebase project), so no send-path change is
 * required. `server_config` is reserved (nullable, encrypted at the model layer)
 * for a future Tier C where a school brings its OWN Firebase project.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_fcm_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->unique()->constrained()->cascadeOnDelete();

            // Whether the school's own app_config below should be used (vs the
            // platform-global fcm_app_config).
            $table->boolean('is_active')->default(true);

            // Client app config returned to the app at login:
            // { apiKey, appId, messagingSenderId, projectId, storageBucket }.
            // Missing keys fall back to the global config (so a school only has
            // to fill the per-package App ID + API Key).
            $table->json('app_config')->nullable();

            // Reserved for Tier C (school brings its own Firebase project) — the
            // service-account JSON used to SEND. Encrypted via the model cast.
            $table->text('server_config')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_fcm_configs');
    }
};
