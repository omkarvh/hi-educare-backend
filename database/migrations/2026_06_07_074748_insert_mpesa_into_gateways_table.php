<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $now = now();

        $existing = DB::table('gateways')->where('name', 'Mpesa')->exists();

        if (!$existing) {
            DB::table('gateways')->insert([
                'name' => 'Mpesa',
                'type' => 'payment',
                'credentials' => encrypt([
                    'sandbox_shortcode' => '',
                    'sandbox_passkey' => '',
                    'sandbox_key_id' => '',
                    'sandbox_key_secret' => '',
                    'live_shortcode' => '',
                    'live_passkey' => '',
                    'live_key_id' => '',
                    'live_key_secret' => '',
                    'webhook_secret' => 'sandbox', // Used as environment switch
                ]),
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('gateways')->where('name', 'Mpesa')->delete();
    }
};
