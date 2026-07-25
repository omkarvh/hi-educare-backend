<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\StudentFee;
use App\Models\Gateway;
use App\Models\OnlinePaymentRecord;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MpesaIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    protected School $school;
    protected StudentFee $studentFee;
    protected Gateway $gateway;

    protected function setUp(): void
    {
        foreach (['DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'backend-webx'] as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        parent::setUp();

        $this->school = School::firstOrFail();
        $this->studentFee = StudentFee::with('student')->firstOrFail();

        // Assign student to this school just in case
        $this->studentFee->student->update(['school_id' => $this->school->id]);

        // Ensure Mpesa gateway exists in DB and is active for the school
        $this->gateway = Gateway::firstOrCreate(
            ['name' => 'Mpesa'],
            [
                'type' => 'payment',
                'is_active' => true,
            ]
        );
        $this->gateway->update([
            'credentials' => [
                'sandbox_shortcode' => '174379',
                'sandbox_passkey' => 'bfb279f9aa9bdbcf158e97dd71a467cd2e0c893059b10f78e6b72ada1ed2c919',
                'sandbox_key_id' => 'testkey',
                'sandbox_key_secret' => 'testsecret',
                'webhook_secret' => 'sandbox',
            ],
            'is_active' => true
        ]);
        
        $this->gateway->refresh();
        if (empty($this->gateway->credentials['sandbox_key_id'])) {
            throw new \Exception("Gateway credentials not saved properly! " . json_encode($this->gateway->getAttributes()));
        }

        // Attach to school (mocking the SuperAdmin setup)
        $this->school->gateways()->syncWithoutDetaching([
            $this->gateway->id => [
                'is_active' => true,
                'charge_type' => 'fixed',
                'charge_amount' => 0,
                'credentials' => json_encode([
                    'sandbox_shortcode' => '174379',
                    'sandbox_passkey' => 'bfb279f9aa9bdbcf158e97dd71a467cd2e0c893059b10f78e6b72ada1ed2c919',
                    'sandbox_key_id' => 'testkey',
                    'sandbox_key_secret' => 'testsecret',
                    'webhook_secret' => 'sandbox',
                ]),
            ]
        ]);
        
        // Clean up any pending records for this fee so duplicate guards don't trigger by accident
        OnlinePaymentRecord::where('student_fee_id', $this->studentFee->id)->delete();
    }

    public function test_mpesa_stk_push_initiation_success()
    {
        \Laravel\Sanctum\Sanctum::actingAs($this->studentFee->student->user, ['*']);

        // Mock Safaricom API endpoints
        Http::fake([
            '*oauth/v1/generate*' => Http::response(['access_token' => 'mock_token', 'expires_in' => 3599], 200),
            '*stkpush/v1/processrequest*' => Http::response([
                'ResponseCode' => '0',
                'CheckoutRequestID' => 'ws_CO_12345',
                'CustomerMessage' => 'Success'
            ], 200),
        ]);

        $response = $this->postJson('/api/v1/parent/fees/create-order', [
            'student_fee_id' => $this->studentFee->id,
            'amount' => 100,
            'phone_number' => '0700000000'
        ]);

        $response->assertStatus(200)
                 ->assertJson([
                     'gateway' => 'mpesa',
                     'order_id' => 'ws_CO_12345',
                     'stk_push_sent' => true,
                 ]);

        $this->assertDatabaseHas('online_payment_records', [
            'order_id' => 'ws_CO_12345',
            'status' => 'pending',
            'amount' => 100,
            'student_fee_id' => $this->studentFee->id,
        ]);
    }

    public function test_mpesa_stk_push_duplicate_prevention()
    {
        \Laravel\Sanctum\Sanctum::actingAs($this->studentFee->student->user, ['*']);

        // Force a pending record within 5 minutes
        OnlinePaymentRecord::create([
            'school_id' => $this->school->id,
            'student_fee_id' => $this->studentFee->id,
            'order_id' => 'ws_CO_ALREADY_PENDING',
            'amount' => 100,
            'total_amount' => 100,
            'currency' => 'KES',
            'status' => 'pending',
            'created_at' => now(), // Just created
            'updated_at' => now(),
        ]);

        $response = $this->postJson('/api/v1/parent/fees/create-order', [
            'student_fee_id' => $this->studentFee->id,
            'amount' => 100,
            'phone_number' => '0700000000'
        ]);

        // Should return 200 but block new API call and return existing order_id
        $response->assertStatus(200)
                 ->assertJson([
                     'gateway' => 'mpesa',
                     'order_id' => 'ws_CO_ALREADY_PENDING',
                     'stk_push_sent' => true,
                     'message' => 'A payment request is already pending. Check your phone for the M-Pesa prompt.',
                 ]);

        Http::assertNothingSent(); // Assert we didn't hit Safaricom again
    }

    public function test_mpesa_invalid_phone_rejection()
    {
        \Laravel\Sanctum\Sanctum::actingAs($this->studentFee->student->user, ['*']);

        $response = $this->postJson('/api/v1/parent/fees/create-order', [
            'student_fee_id' => $this->studentFee->id,
            'amount' => 100,
            'phone_number' => '' // Empty phone
        ]);

        $response->assertStatus(422)
                 ->assertJson([
                     'success' => false,
                     'error_code' => 'MPESA_INVALID_PHONE',
                 ]);
    }

    public function test_mpesa_webhook_success_idempotency_and_security()
    {
        $record = OnlinePaymentRecord::create([
            'school_id' => $this->school->id,
            'student_fee_id' => $this->studentFee->id,
            'order_id' => 'ws_CO_WEBHOOK_TEST',
            'amount' => 500,
            'total_amount' => 500,
            'currency' => 'KES',
            'status' => 'pending',
        ]);
        
        \Illuminate\Support\Facades\DB::table('online_payment_records')
            ->where('id', $record->id)
            ->update([
                'created_at' => now()->subMinutes(2),
                'updated_at' => now()->subMinutes(2),
            ]);

        $validPayload = [
            'Body' => [
                'stkCallback' => [
                    'CheckoutRequestID' => 'ws_CO_WEBHOOK_TEST',
                    'ResultCode' => 0,
                    'ResultDesc' => 'Success',
                    'CallbackMetadata' => [
                        'Item' => [
                            ['Name' => 'Amount', 'Value' => 500],
                            ['Name' => 'MpesaReceiptNumber', 'Value' => 'RKT1234567'],
                        ]
                    ]
                ]
            ]
        ];

        // 2. Fire valid webhook
        $response = $this->postJson('/school/webhooks/mpesa', $validPayload);
        $response->assertStatus(200)->assertJson(['status' => 'success']);

        $record->refresh();
        $this->assertEquals('successful', $record->status);
        $this->assertEquals('RKT1234567', $record->transaction_id);

        // 3. Fire exact same webhook again (Idempotency)
        $response2 = $this->postJson('/school/webhooks/mpesa', $validPayload);
        $response2->assertStatus(200)->assertJson(['status' => 'already_processed']);

        // 4. Create another record for Amount Mismatch Test (Security)
        OnlinePaymentRecord::create([
            'school_id' => $this->school->id,
            'student_fee_id' => $this->studentFee->id,
            'order_id' => 'ws_CO_MISMATCH',
            'amount' => 500,
            'total_amount' => 500,
            'currency' => 'KES',
            'status' => 'pending',
        ]);

        $mismatchPayload = [
            'Body' => [
                'stkCallback' => [
                    'CheckoutRequestID' => 'ws_CO_MISMATCH',
                    'ResultCode' => 0,
                    'ResultDesc' => 'Success',
                    'CallbackMetadata' => [
                        'Item' => [
                            ['Name' => 'Amount', 'Value' => 10], // Attacker altered amount
                            ['Name' => 'MpesaReceiptNumber', 'Value' => 'RKT1234567'],
                        ]
                    ]
                ]
            ]
        ];

        $response3 = $this->postJson('/school/webhooks/mpesa', $mismatchPayload);
        $response3->assertStatus(400)->assertJson(['error' => 'Amount mismatch']);
        
        $mismatchRecord = OnlinePaymentRecord::where('order_id', 'ws_CO_MISMATCH')->first();
        $this->assertEquals('failed', $mismatchRecord->status);
    }

    public function test_mpesa_status_polling_reconciliation()
    {
        // Create an old pending record (>30 minutes)
        $record = OnlinePaymentRecord::create([
            'school_id' => $this->school->id,
            'student_fee_id' => $this->studentFee->id,
            'order_id' => 'ws_CO_STALE',
            'amount' => 200,
            'total_amount' => 200,
            'currency' => 'KES',
            'status' => 'pending',
        ]);
        
        \Illuminate\Support\Facades\DB::table('online_payment_records')
            ->where('id', $record->id)
            ->update([
                'created_at' => now()->subMinutes(35),
                'updated_at' => now()->subMinutes(35),
            ]);

        // Mock Safaricom STK Query to return success
        Http::fake([
            '*oauth/v1/generate*' => Http::response(['access_token' => 'mock_token', 'expires_in' => 3599], 200),
            '*stkpushquery/v1/query*' => Http::response([
                'ResponseCode' => '0',
                'ResultCode' => '0', // 0 = Paid
                'ResultDesc' => 'The service request is processed successfully.',
                'CheckoutRequestID' => 'ws_CO_STALE'
            ], 200),
        ]);

        \Laravel\Sanctum\Sanctum::actingAs($this->studentFee->student->user, ['*']);

        // Hit the polling endpoint
        $response = $this->postJson('/api/v1/parent/fees/mpesa-status', [
            'order_id' => 'ws_CO_STALE'
        ]);

        $response->assertStatus(200)
                 ->assertJson([
                     'status' => 'successful',
                     'message' => 'Payment confirmed.',
                 ]);

        $record->refresh();
        $this->assertEquals('successful', $record->status);
    }
}
