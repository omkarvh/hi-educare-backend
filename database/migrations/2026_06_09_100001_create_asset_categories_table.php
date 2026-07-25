<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->foreignId('parent_id')->nullable()->constrained('asset_categories')->nullOnDelete();
            $table->string('name');
            $table->string('code')->nullable();
            $table->text('description')->nullable();

            // Depreciation defaults inherited by new assets in this category.
            $table->enum('default_depreciation_method', ['none', 'straight_line', 'declining_balance', 'wdv'])
                ->default('straight_line');
            $table->integer('default_useful_life_months')->nullable();
            $table->decimal('default_salvage_value_pct', 5, 2)->nullable(); // % of cost
            $table->decimal('default_depreciation_rate', 8, 4)->nullable(); // annual %

            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // Tenant-safe unique code (multiple NULLs allowed in MySQL).
            $table->unique(['school_id', 'code'], 'asset_categories_school_code_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_categories');
    }
};
