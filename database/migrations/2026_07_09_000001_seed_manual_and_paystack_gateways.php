<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Seed the first batch of plugin-architecture gateways. Each corresponds to a
 * self-describing class in app/Services/Gateways. Adding future gateways is the
 * same two-step recipe: create the class, then add a row like these.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        // name => empty credential set (schools fill these in via the settings form)
        $gateways = [
            'BankTransfer' => [],
            'MobileMoney'  => [],
            'Paystack'     => [
                'live_key_id' => '', 'live_key_secret' => '',
                'sandbox_key_id' => '', 'sandbox_key_secret' => '',
            ],
        ];

        foreach ($gateways as $name => $credentials) {
            if (DB::table('gateways')->where('name', $name)->exists()) {
                continue;
            }

            // Encode exactly as the Gateway model's `encrypted:array` cast does
            // (JSON, not PHP serialize) so the row round-trips back to an array.
            // Using encrypt() here would store a serialized blob the cast reads as null.
            DB::table('gateways')->insert([
                'name'        => $name,
                'type'        => 'payment',
                'credentials' => Crypt::encryptString(json_encode($credentials)),
                'is_active'   => true,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('gateways')->whereIn('name', ['BankTransfer', 'MobileMoney', 'Paystack'])->delete();
    }
};
