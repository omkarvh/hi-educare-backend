<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('sms_gateways', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique(); // e.g., Twilio, Gupshup
            $table->text('credentials');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_platform_default')->default(false); // The one active for the whole platform
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_gateways');
    }
};