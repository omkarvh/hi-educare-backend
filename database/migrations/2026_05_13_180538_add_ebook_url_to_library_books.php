<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('library_books', function (Blueprint $table) {
            $table->string('ebook_url', 500)->nullable()->after('cover_image_url');
            $table->enum('book_type', ['physical', 'ebook', 'both'])->default('physical')->after('ebook_url');
        });
    }

    public function down(): void
    {
        Schema::table('library_books', function (Blueprint $table) {
            $table->dropColumn(['ebook_url', 'book_type']);
        });
    }
};
