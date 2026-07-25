<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per asset expected in an audit session. The verifier marks each as
 * present / missing / misplaced / damaged (typically by scanning its QR tag).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_audit_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->foreignId('asset_audit_id')->constrained('asset_audits')->onDelete('cascade');
            $table->foreignId('asset_id')->constrained('assets')->onDelete('cascade');

            $table->string('expected_location')->nullable(); // snapshot at session start
            $table->string('expected_holder')->nullable();

            $table->enum('result', ['pending', 'present', 'missing', 'misplaced', 'damaged'])->default('pending');
            $table->string('found_location')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('verified_at')->nullable();
            $table->string('remark')->nullable();

            $table->timestamps();
            $table->unique(['asset_audit_id', 'asset_id'], 'asset_audit_lines_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_audit_lines');
    }
};
