<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CCTV Slice 2 — the three governance tables that make parent live-view
 * defensible rather than merely possible (docs/cctv-module-plan.md §4–§5).
 *
 *  1. cctv_stream_tokens  — a stream URL must not be a permanent, shareable
 *     secret. Every authorised view mints a short-lived, single-camera,
 *     single-viewer token; the media server calls back to validate it. Killing a
 *     row kills the stream. We store only a SHA-256 hash, so a database leak
 *     does not hand out live video.
 *
 *  2. cctv_view_logs      — who watched which camera, when, for how long, from
 *     where. This is the record a school needs when a parent asks "who has been
 *     looking at my child's classroom?", so it is written for EVERY viewer type,
 *     admins included — not just parents.
 *
 *  3. cctv_parent_consents — the per-parent acknowledgement of the school's
 *     camera policy, captured before the first view. Versioned, so re-issuing
 *     the policy re-prompts instead of silently inheriting an old consent.
 *
 * All three carry school_id and are read through BelongsToSchool models.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cctv_view_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('device_id')->constrained('biometric_devices')->cascadeOnDelete();

            // admin | staff | parent — the ROLE the view was granted under, not
            // the user's job title, so an audit reads the same way the access
            // decision was made.
            $table->string('viewer_type', 20);
            $table->foreignId('viewer_id')->nullable()->constrained('users')->nullOnDelete();

            // For a parent view: which child justified the access. Null for
            // admin/staff views, which are not child-derived.
            $table->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();

            $table->timestamp('started_at');
            // Bumped by the client heartbeat so an abandoned tab still yields a
            // truthful duration when it never sends a clean "stop".
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();

            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 512)->nullable();

            $table->timestamps();

            $table->index(['school_id', 'device_id', 'started_at']);
            $table->index(['school_id', 'viewer_id', 'started_at']);
        });

        Schema::create('cctv_stream_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('device_id')->constrained('biometric_devices')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('view_log_id')->nullable()->constrained('cctv_view_logs')->nullOnDelete();

            // SHA-256 of the token that travels in the stream URL. Never the
            // plaintext — see the class docblock.
            $table->string('token_hash', 64)->unique();
            // The MediaMTX path the token is good for (the camera's stream_key).
            // Pinned so a token minted for one camera cannot open another.
            $table->string('stream_path');

            $table->string('viewer_type', 20);
            $table->timestamp('expires_at');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->unsignedInteger('use_count')->default(0);
            $table->string('issued_ip', 45)->nullable();

            $table->timestamps();

            $table->index(['school_id', 'expires_at']);
        });

        Schema::create('cctv_parent_consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            $table->unsignedInteger('policy_version')->default(1);
            $table->timestamp('accepted_at');
            $table->timestamp('revoked_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 512)->nullable();

            $table->timestamps();

            // One live consent per parent per policy version.
            $table->unique(['school_id', 'user_id', 'policy_version'], 'cctv_consent_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cctv_parent_consents');
        Schema::dropIfExists('cctv_stream_tokens');
        Schema::dropIfExists('cctv_view_logs');
    }
};
