<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->foreignId('asset_category_id')->nullable()->constrained('asset_categories')->nullOnDelete();

            // Identity
            $table->string('asset_tag'); // QR/barcode payload, auto-generated (AST-00001)
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('brand')->nullable();
            $table->string('model_number')->nullable();
            $table->string('serial_number')->nullable();
            $table->unsignedInteger('quantity')->default(1);

            // Lifecycle
            $table->enum('status', ['in_store', 'in_use', 'under_maintenance', 'retired', 'disposed', 'lost'])
                ->default('in_store');
            $table->enum('condition', ['new', 'good', 'fair', 'poor', 'damaged'])->default('new');
            $table->string('location')->nullable();

            // Acquisition / financial
            $table->foreignId('supplier_id')->nullable()->constrained('inventory_suppliers')->nullOnDelete();
            $table->date('purchase_date')->nullable();
            $table->decimal('purchase_cost', 14, 2)->default(0);
            $table->string('invoice_number')->nullable();
            $table->string('funding_source')->nullable();

            // Depreciation config (seeded from category, overridable)
            $table->enum('depreciation_method', ['none', 'straight_line', 'declining_balance', 'wdv'])->default('none');
            $table->date('depreciation_start_date')->nullable();
            $table->integer('useful_life_months')->nullable();
            $table->decimal('salvage_value', 14, 2)->default(0);
            $table->decimal('depreciation_rate', 8, 4)->nullable();
            $table->decimal('opening_book_value', 14, 2)->nullable();
            // Denormalised, maintained by DepreciationService (Phase 3).
            $table->decimal('accumulated_depreciation', 14, 2)->default(0);
            $table->decimal('current_book_value', 14, 2)->nullable();
            $table->date('last_depreciated_on')->nullable();

            // Warranty / insurance
            $table->string('warranty_provider')->nullable();
            $table->date('warranty_expiry_date')->nullable();
            $table->string('warranty_document')->nullable();
            $table->boolean('is_insured')->default(false);
            $table->string('insurance_provider')->nullable();
            $table->string('insurance_policy_number')->nullable();
            $table->date('insurance_expiry_date')->nullable();

            // Media / meta
            $table->string('image')->nullable();
            $table->string('purchase_document')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
            $table->softDeletes(); // audit integrity: erroneous deletes must be recoverable

            $table->unique(['school_id', 'asset_tag'], 'assets_school_tag_unique');
            $table->index('status');
            $table->index('asset_category_id');
            $table->index('serial_number');
            $table->index('warranty_expiry_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};
