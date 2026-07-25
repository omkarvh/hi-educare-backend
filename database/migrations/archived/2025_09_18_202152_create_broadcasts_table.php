<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('broadcasts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->comment('The admin who sent it')->constrained()->onDelete('cascade');
            $table->string('subject');
            $table->longText('body');
            $table->json('recipient_details'); // Store info about who it was sent to
            $table->string('status')->default('sent');
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('broadcasts'); }
};