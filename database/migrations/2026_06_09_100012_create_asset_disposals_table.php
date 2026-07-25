<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Disposal / retirement records with an approval gate. On approval the asset is
 * locked (status disposed/lost), final depreciation is posted, and gain/loss is
 * snapshotted. "One live disposal per asset" is enforced in the service (so a
 * rejected request can be re-raised) rather than by a DB unique.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_disposals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->foreignId('asset_id')->constrained('assets')->onDelete('cascade');

            $table->enum('disposal_method', ['sold', 'scrapped', 'donated', 'written_off', 'lost', 'returned_to_vendor', 'traded_in']);
            $table->date('disposal_date');
            $table->text('reason');

            $table->decimal('realised_value', 14, 2)->nullable();        // sale proceeds
            $table->decimal('book_value_at_disposal', 14, 2)->default(0); // snapshot after final depreciation
            $table->decimal('gain_loss', 14, 2)->default(0);             // realised - book value

            $table->string('recipient')->nullable(); // buyer / donee

            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['pending_approval', 'approved', 'completed', 'rejected'])->default('pending_approval');

            $table->string('document')->nullable();
            $table->text('remarks')->nullable();

            $table->timestamps();
            $table->index(['asset_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_disposals');
    }
};
