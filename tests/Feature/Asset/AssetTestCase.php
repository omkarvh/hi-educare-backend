<?php

namespace Tests\Feature\Asset;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\School;
use App\Models\User;
use App\Services\Asset\AssetTagService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * Shared fixtures for the Asset Management suite. Runs against the dev MySQL
 * "backend-webx" database inside a rolled-back transaction (nothing persists),
 * matching the project's other DB-backed feature tests.
 */
abstract class AssetTestCase extends TestCase
{
    use DatabaseTransactions;

    protected School $school;
    protected User $user;

    protected function setUp(): void
    {
        foreach (['DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'backend-webx'] as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        parent::setUp();

        $this->school = School::query()->orderBy('id')->firstOrFail();

        $this->user = User::where('school_id', $this->school->id)->first()
            ?? User::create([
                'name'      => 'Asset Test User',
                'email'     => 'asset_test_' . uniqid() . '@example.com',
                'password'  => bcrypt('secret'),
                'user_type' => 'school_admin',
                'school_id' => $this->school->id,
            ]);

        $this->actingAs($this->user);
    }

    /** Build a request that resolves to our authenticated user (for controller calls). */
    protected function req(array $data, string $method = 'POST'): Request
    {
        $r = Request::create('/', $method, $data);
        $r->setUserResolver(fn () => $this->user);

        return $r;
    }

    protected function makeCategory(array $overrides = []): AssetCategory
    {
        return AssetCategory::create(array_merge([
            'name'                        => 'Cat ' . uniqid(),
            'default_depreciation_method' => 'none',
            'is_active'                   => true,
        ], $overrides));
    }

    /** Create a persisted asset with an auto-generated tag. */
    protected function makeAsset(array $overrides = []): Asset
    {
        $asset = Asset::create(array_merge([
            'name'                => 'Asset ' . uniqid(),
            'asset_tag'           => '',
            'quantity'            => 1,
            'status'              => 'in_store',
            'condition'           => 'good',
            'depreciation_method' => 'none',
            'purchase_cost'       => 0,
        ], $overrides));

        $asset->asset_tag = app(AssetTagService::class)->generate($asset);
        $asset->save();

        return $asset;
    }

    /** Spin up an isolated second school + acting user (rolled back after the test). */
    protected function makeOtherSchoolUser(): array
    {
        // Log out while creating so the BelongsToSchool "creating" hook does not
        // stamp the CURRENT tenant's school_id onto the new school's user.
        $acting = auth()->user();
        auth()->logout();

        $school = School::create([
            'name'            => 'Other School ' . uniqid(),
            'slug'            => 'other-' . uniqid(),
            'email'           => 'other_' . uniqid() . '@example.com',
            'status'          => 'active',
            'school_code'     => 'OS' . random_int(10000, 99999),
            'currency_symbol' => '₹',
            'currency_code'   => 'INR',
        ]);

        $user = User::create([
            'name'      => 'Other Admin',
            'email'     => 'other_admin_' . uniqid() . '@example.com',
            'password'  => bcrypt('secret'),
            'user_type' => 'school_admin',
            'school_id' => $school->id,
        ]);

        if ($acting) {
            $this->actingAs($acting);
        }

        return [$school, $user];
    }
}
