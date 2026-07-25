<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kb_articles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable()->comment('NULL = global/platform-level article');
            $table->unsignedBigInteger('category_id')->nullable();
            $table->unsignedBigInteger('author_id')->comment('User who created the article');
            $table->string('title');
            $table->string('slug');
            $table->longText('content');
            $table->text('excerpt')->nullable()->comment('Short summary for previews');
            $table->enum('status', ['draft', 'published', 'archived'])->default('draft');
            $table->enum('visibility', ['public', 'staff', 'admin'])->default('public')
                ->comment('public=everyone, staff=staff+admin, admin=admin only');
            $table->boolean('is_pinned')->default(false);
            $table->unsignedInteger('view_count')->default(0);
            $table->json('meta')->nullable()->comment('Extensible metadata for future features');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('school_id')->references('id')->on('schools')->cascadeOnDelete();
            $table->foreign('category_id')->references('id')->on('kb_categories')->nullOnDelete();
            $table->foreign('author_id')->references('id')->on('users')->cascadeOnDelete();

            $table->unique(['school_id', 'slug']);
            $table->index(['school_id', 'status', 'visibility']);
            $table->index(['school_id', 'category_id', 'status']);
            $table->index(['school_id', 'is_pinned', 'published_at']);
        });

        // Add FULLTEXT index for search
        DB::statement('ALTER TABLE kb_articles ADD FULLTEXT INDEX kb_articles_fulltext (title, content, excerpt)');
    }

    public function down(): void
    {
        Schema::dropIfExists('kb_articles');
    }
};
