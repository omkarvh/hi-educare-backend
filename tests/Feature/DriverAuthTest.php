<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DriverAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_driver_can_login_with_school_email()
    {
        $school = School::create([
            'name' => 'Test School',
            'email' => 'admin@testschool.com',
            'status' => 'active',
        ]);

        $vehicle = Vehicle::create([
            'school_id' => $school->id,
            'vehicle_number' => 'V123',
            'driver_password' => Hash::make('password123'),
            'tracking_enabled' => true,
            'api_token' => 'test-token',
        ]);

        $response = $this->postJson('/api/v1/driver/login', [
            'school_email' => 'admin@testschool.com',
            'vehicle_number' => 'V123',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'data' => [
                    'vehicle_number' => 'V123',
                    'school_name' => 'Test School',
                    'api_token' => 'test-token',
                ],
            ]);
    }

    public function test_driver_login_fails_with_invalid_school_email()
    {
        $school = School::create([
            'name' => 'Test School',
            'email' => 'admin@testschool.com',
            'status' => 'active',
        ]);

        $vehicle = Vehicle::create([
            'school_id' => $school->id,
            'vehicle_number' => 'V123',
            'driver_password' => Hash::make('password123'),
            'tracking_enabled' => true,
            'api_token' => 'test-token',
        ]);

        $response = $this->postJson('/api/v1/driver/login', [
            'school_email' => 'wrong@school.com',
            'vehicle_number' => 'V123',
            'password' => 'password123',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'status' => 'error',
                'message' => 'Invalid school email. Please check and try again.',
            ]);
    }
}
