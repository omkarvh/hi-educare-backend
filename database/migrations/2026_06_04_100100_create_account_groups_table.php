<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            // Self-referencing hierarchy (e.g. "Cash-in-Hand" under "Current Assets").
            $table->foreignId('parent_id')->nullable()->constrained('account_groups')->nullOnDelete();
            $table->string('name'); // "Current Assets"
            $table->enum('nature', ['asset', 'liability', 'income', 'expense', 'equity']);
            $table->boolean('is_system')->default(false); // seeded, non-deletable
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['school_id', 'name'], 'account_groups_school_name_unique');
            $table->index(['school_id', 'nature'], 'account_groups_school_nature_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_groups');
    }
};
