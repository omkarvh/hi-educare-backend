<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('broadcasts', function (Blueprint $table) {
            $table->json('channels')->nullable()->after('subject');
            $table->integer('total_recipients')->default(0)->after('recipient_details');
        });

        Schema::create('broadcast_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('broadcast_id')->constrained()->onDelete('cascade');
            $table->integer('school_id'); // Using integer instead of foreignId to match project pattern for school scoping
            $table->foreignId('user_id')->nullable()->comment('Recipient User ID');
            $table->string('channel')->comment('mail, sms, whatsapp');
            $table->string('status')->default('sent')->comment('sent, delivered, opened, failed');
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['broadcast_id', 'status']);
            $table->index('school_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('broadcast_logs');
        Schema::table('broadcasts', function (Blueprint $table) {
            $table->dropColumn(['channels', 'total_recipients']);
        });
    }
};
