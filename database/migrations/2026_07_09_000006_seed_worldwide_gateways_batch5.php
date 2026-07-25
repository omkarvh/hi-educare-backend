<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Worldwide gateway rollout — batch 5 (all `redirect` flow).
 * Monnify (Nigeria), VNPAY (Vietnam), Khalti (Nepal), Wompi (Colombia),
 * Fondy (Eastern Europe/CIS), DPO Pay (pan-Africa).
 * Encoded with Crypt::encryptString(json_encode()) to match the model's
 * `encrypted:array` cast — never encrypt() (serializes → reads back null).
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $gateways = [
            'Monnify' => ['live_key_id' => '', 'live_key_secret' => '', 'sandbox_key_id' => '', 'sandbox_key_secret' => '', 'contract_code' => ''],
            'Vnpay'   => ['live_key_id' => '', 'live_key_secret' => '', 'sandbox_key_id' => '', 'sandbox_key_secret' => ''],
            'Khalti'  => ['live_key_secret' => '', 'sandbox_key_secret' => ''],
            'Wompi'   => ['live_key_id' => '', 'live_key_secret' => '', 'sandbox_key_id' => '', 'sandbox_key_secret' => '', 'events_secret' => ''],
            'Fondy'   => ['merchant_id' => '', 'secret_key' => ''],
            'Dpo'     => ['company_token' => '', 'service_type' => ''],
        ];

        foreach ($gateways as $name => $credentials) {
            if (DB::table('gateways')->where('name', $name)->exists()) {
                continue;
            }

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
        DB::table('gateways')->whereIn('name', [
            'Monnify', 'Vnpay', 'Khalti', 'Wompi', 'Fondy', 'Dpo',
        ])->delete();
    }
};
