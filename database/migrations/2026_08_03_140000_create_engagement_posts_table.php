<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The one publishable entity of the Engagement & Creatives module. `kind`
 * discriminates the nine brochure features (birthday card, festival banner,
 * thought, ticker, slider, story, pop-up, voice note); nothing else forks.
 * See docs/gaps/tier-1-engagement-creatives-plan.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engagement_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();

            // What this post is. Birthday/festival auto-sends record their runs
            // in engagement_greeting_runs; the design lives on `certificate_id`.
            $table->enum('kind', ['thought', 'ticker', 'slider', 'story', 'popup', 'banner', 'voice']);

            $table->string('title')->nullable();          // ticker/thought may be title-only
            $table->text('body')->nullable();             // thought text, story caption, ticker line
            $table->string('media_path')->nullable();     // image (slider/story/banner/popup) or audio (voice)
            $table->string('media_mime')->nullable();     // drives <audio> player vs <img> in the apps
            $table->string('link_url')->nullable();       // tap target

            // When the media was generated from a designer template.
            $table->foreignId('certificate_id')->nullable()->constrained()->nullOnDelete();

            // {roles:[], class_ids:[], section_ids:[], student_ids:[]} — same
            // targeting shape as Notice.recipient_type.
            $table->json('audience')->nullable();

            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();      // null = open-ended; stories default starts_at + 24h
            $table->unsignedTinyInteger('priority')->default(0); // ticker/slider ordering
            $table->boolean('is_published')->default(false);
            $table->boolean('notify_on_publish')->default(false); // push + optional SMS/WhatsApp (wallet-gated)
            $table->json('social_posted_to')->nullable();  // mirrors Notice
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['school_id', 'kind', 'is_published', 'starts_at']);
            $table->index(['school_id', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('engagement_posts');
    }
};
