<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Locks in the orphan-sweep behaviour — critically, that it removes dangling rows
 * (parent gone) WITHOUT touching dependent rows whose parent still exists (e.g. a
 * superadmin's role assignment, whose user has no school).
 */
class PurgeOrphanCommandTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        foreach (['DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'backend-webx'] as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
        parent::setUp();
    }

    public function test_force_deletes_dangling_but_preserves_valid_global_rows(): void
    {
        $phantomSchoolId = 990000 + random_int(1, 9999);
        $missingUserId = 990000 + random_int(1, 9999);
        $roleId = DB::table('roles')->value('id');

        // A real user whose role assignment must survive (models a superadmin/global user).
        $liveUser = User::create([
            'name' => 'Keep Me', 'email' => 'keep_' . uniqid() . '@example.com',
            'password' => bcrypt('secret'), 'user_type' => 'superadmin',
        ]);

        // 1. Tenant orphan: row for a school that does not exist (apps_qp_templates has
        //    no FK on school_id — exactly how real orphans slip in).
        DB::table('apps_qp_templates')->insert([
            'school_id' => $phantomSchoolId, 'name' => 'ZZ orphan', 'style_type' => 'cbse',
        ]);

        // 2. Dangling dependent: role assignment for a non-existent user.
        DB::table('model_has_roles')->insert([
            'role_id' => $roleId, 'model_type' => 'App\\Models\\User', 'model_id' => $missingUserId,
        ]);

        // 3. VALID dependent: role assignment for the live user — must be preserved.
        DB::table('model_has_roles')->insert([
            'role_id' => $roleId, 'model_type' => 'App\\Models\\User', 'model_id' => $liveUser->id,
        ]);

        $this->artisan('schools:purge-orphans --force')->assertExitCode(0);

        // Orphans gone.
        $this->assertSame(0, DB::table('apps_qp_templates')->where('school_id', $phantomSchoolId)->count());
        $this->assertSame(0, DB::table('model_has_roles')->where('model_id', $missingUserId)->count());

        // Valid global row preserved.
        $this->assertSame(1, DB::table('model_has_roles')->where('model_id', $liveUser->id)->count());
    }
}
