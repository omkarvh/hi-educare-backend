<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CBSE Mandatory Public Disclosure structured data — categories A through H,
 * each field being text / a document upload / or an external link.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_website_disclosures', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();

            // CBSE category A|B|C|D|E|F|G|H
            $table->string('category', 2);
            $table->string('field_key');
            $table->string('field_label');
            // text|document|link
            $table->string('value_type', 20)->default('text');
            $table->text('value')->nullable();
            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            $table->unique(['school_id', 'field_key']);
            $table->index(['school_id', 'category', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_website_disclosures');
    }
};
