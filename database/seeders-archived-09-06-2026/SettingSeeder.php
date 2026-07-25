<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Setting; // You will create this model next

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            // General
            ['key' => 'app_name', 'value' => 'PSchool SaaS'],
            ['key' => 'app_logo', 'value' => null],
            ['key' => 'footer_text', 'value' => '© ' . date('Y') . ' PSchool SaaS. All Rights Reserved.'],
            
            // Currency
            ['key' => 'currency_symbol', 'value' => '₹'],
            ['key' => 'currency_code', 'value' => 'INR'],

            // Mail (SMTP) - Leave blank to use .env by default
            ['key' => 'mail_mailer', 'value' => 'smtp'],
            ['key' => 'mail_host', 'value' => ''],
            ['key' => 'mail_port', 'value' => ''],
            ['key' => 'mail_username', 'value' => ''],
            ['key' => 'mail_password', 'value' => ''],
            ['key' => 'mail_encryption', 'value' => 'tls'],
            ['key' => 'mail_from_address', 'value' => ''],
            ['key' => 'mail_from_name', 'value' => ''],

            // Subscription Payments (Razorpay)
            ['key' => 'razorpay_key_id', 'value' => env('RAZORPAY_KEY_ID')],
            ['key' => 'razorpay_key_secret', 'value' => env('RAZORPAY_KEY_SECRET')],
            ['key' => 'razorpay_webhook_secret', 'value' => env('RAZORPAY_WEBHOOK_SECRET')],
        ];

        foreach ($settings as $setting) {
            Setting::create($setting);
        }
    }
}