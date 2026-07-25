<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Support Desk — a tenant→platform channel so a school admin can raise a query
 * (bug, billing, feature request, …) and the superadmin can triage & resolve it.
 *
 * support_tickets         — one row per query. school_id makes it tenant-scoped
 *                           (App\Traits\BelongsToSchool), so a school admin sees
 *                           only their own tickets while the root superadmin sees
 *                           every school's. admin_unread / school_unread drive the
 *                           topbar + sidebar "new activity" badges without a
 *                           per-user read table.
 * support_ticket_messages — the threaded conversation (opening message + replies)
 *                           for each ticket. Accessed only via the scoped ticket,
 *                           so it needs no school_id of its own.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // opener (school admin)
            $table->string('reference', 20)->unique();          // human code e.g. TKT-000042
            $table->string('subject', 160);
            $table->string('category', 40)->default('other');   // technical|billing|feature_request|bug|account|other
            $table->string('priority', 20)->default('normal');  // low|normal|high|urgent
            $table->string('status', 20)->default('open');      // open|in_progress|resolved|closed
            $table->unsignedInteger('admin_unread')->default(0);  // school messages the platform hasn't read
            $table->unsignedInteger('school_unread')->default(0); // platform messages the school hasn't read
            $table->timestamp('last_reply_at')->nullable();
            $table->string('last_reply_by', 20)->nullable();    // school|superadmin
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'status']);
            $table->index(['status', 'priority']);
        });

        Schema::create('support_ticket_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('support_ticket_id')->constrained('support_tickets')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('author_type', 20);                  // school|superadmin
            $table->text('body');
            $table->string('attachment_path')->nullable();      // relative path on the private 'local' disk
            $table->string('attachment_name')->nullable();      // original filename for display
            $table->timestamps();

            $table->index('support_ticket_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_ticket_messages');
        Schema::dropIfExists('support_tickets');
    }
};
