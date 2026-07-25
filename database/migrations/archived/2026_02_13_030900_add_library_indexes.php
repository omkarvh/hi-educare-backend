<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('library_issues', function (Blueprint $table) {
            $table->index('status');
            $table->index('due_date');
            $table->index(['library_book_id', 'status']);
            $table->index(['member_type', 'member_id', 'status']);
        });

        Schema::table('library_books', function (Blueprint $table) {
            $table->index('available_quantity');
        });
    }

    public function down(): void
    {
        Schema::table('library_issues', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['due_date']);
            $table->dropIndex(['library_book_id', 'status']);
            $table->dropIndex(['member_type', 'member_id', 'status']);
        });

        Schema::table('library_books', function (Blueprint $table) {
            $table->dropIndex(['available_quantity']);
        });
    }
};
