<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\School;
use App\Models\Setting;
use App\Services\BrandingService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Coverage for the terminology slice of the /api/v1/branding payload
 * (schema v2 — academic-terminology-plan.md Phase 4).
 *
 * Same DB-safety pattern as TerminologyServiceTest: NO RefreshDatabase, only
 * the settings table on the phpunit.xml sqlite :memory: connection, and the
 * school modeled as an unsaved instance — this suite can never reach MySQL.
 */
class BrandingPayloadTerminologyTest extends TestCase
{
    private BrandingService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        $this->service = new BrandingService();
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('settings');
        parent::tearDown();
    }

    private function schoolWith(array $branding, int $id = 7): School
    {
        $school = new School(['branding' => $branding]);
        $school->id = $id;

        return $school;
    }

    public function test_schema_version_is_2(): void
    {
        $payload = $this->service->resolve(null);

        $this->assertSame(2, $payload['schema_version']);
    }

    public function test_payload_always_carries_complete_english_terms_when_flag_off(): void
    {
        // A british override is stored but terminology_enabled has no row -> off.
        $payload = $this->service->resolve(
            $this->schoolWith(['terms' => ['preset' => 'british']])
        );

        $this->assertFalse($payload['terminology_enabled']);
        $this->assertSame(
            ['singular' => 'Class', 'plural' => 'Classes'],
            $payload['terms']['class'],
            'Flag off must serve canonical English — the apps collapse to their compile-time fallback on this.'
        );
        $this->assertArrayHasKey('section', $payload['terms']);
        $this->assertArrayHasKey('subject', $payload['terms']);
    }

    public function test_school_wording_rides_the_branding_payload_when_enabled(): void
    {
        Setting::create(['key' => 'terminology_enabled', 'value' => '1']);

        $payload = $this->service->resolve(
            $this->schoolWith(['terms' => ['preset' => 'cbc']])
        );

        $this->assertTrue($payload['terminology_enabled']);
        $this->assertSame('Grade', $payload['terms']['class']['singular']);
        $this->assertSame('Streams', $payload['terms']['section']['plural']);
        $this->assertSame('Learning Areas', $payload['terms']['subject']['plural']);
    }

    public function test_platform_payload_without_school_uses_platform_preset(): void
    {
        Setting::create(['key' => 'terminology_enabled', 'value' => '1']);
        Setting::create(['key' => 'terminology_preset', 'value' => 'british']);

        $payload = $this->service->resolve(null);

        $this->assertTrue($payload['terminology_enabled']);
        $this->assertSame('Year', $payload['terms']['class']['singular']);
        $this->assertSame('Forms', $payload['terms']['section']['plural']);
    }

    public function test_terms_do_not_disturb_the_v1_branding_keys(): void
    {
        $payload = $this->service->resolve($this->schoolWith(['app_name' => 'My School']));

        // The v1 contract the deployed apps already parse must be intact.
        foreach (['branding_dynamic_enabled', 'app_name', 'logo_url', 'colors', 'updated_at'] as $key) {
            $this->assertArrayHasKey($key, $payload);
        }
        $this->assertSame('My School', $payload['app_name']);
        $this->assertArrayHasKey('onPrimary', $payload['colors']);
    }
}
