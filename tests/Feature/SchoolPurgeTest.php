<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use App\Scopes\SchoolScope;
use App\Services\Tenancy\SchoolDataMap;
use App\Services\Tenancy\SchoolPurgeService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Verifies the SchoolDataMap-driven purge leaves zero orphans — including the 6 tenant
 * tables that have no cascading FK to `schools` and the polymorphic `notifications` table.
 */
class SchoolPurgeTest extends TestCase
{
    use DatabaseTransactions;

    private SchoolDataMap $map;

    protected function setUp(): void
    {
        foreach (['DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'backend-webx'] as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        parent::setUp();
        $this->map = new SchoolDataMap();
    }

    public function test_purge_removes_all_rows_including_non_cascading_orphans(): void
    {
        // A throwaway school with one user.
        $school = School::create([
            'name' => 'Purge Test ' . uniqid(),
            'slug' => 'purge-' . uniqid(),
            'email' => 'purge_school_' . uniqid() . '@example.com',
            'status' => 'active',
        ]);
        $sid = $school->id;
        $user = User::create([
            'name' => 'Purge User', 'email' => 'purge_' . uniqid() . '@example.com',
            'password' => bcrypt('secret'), 'user_type' => 'school_admin', 'school_id' => $sid,
        ]);

        // Cascade table (control) + genuine parentless non-cascading orphan tables
        // (no FK on school_id, no cascading parent → orphaned under plain $school->delete()).
        DB::table('school_classes')->insert(['name' => 'ZZ Class', 'school_id' => $sid]);
        DB::table('school_data_edits')->insert(['school_id' => $sid, 'target_table' => 'students', 'operation' => 'update']);
        DB::table('apps_qp_templates')->insert(['school_id' => $sid, 'name' => 'ZZ Tpl', 'style_type' => 'cbse']);

        // Polymorphic dependent row (would orphan under cascade-only deletion).
        DB::table('notifications')->insert([
            'id' => (string) Str::uuid(), 'type' => 'App\\Notifications\\Test',
            'notifiable_type' => 'App\\Models\\User', 'notifiable_id' => $user->id,
            'data' => '[]', 'created_at' => now(), 'updated_at' => now(),
        ]);

        // Sanity: rows exist before purge.
        $this->assertGreaterThan(0, count($this->map->rowCounts($sid)));
        $this->assertSame(1, DB::table('apps_qp_templates')->where('school_id', $sid)->count());

        // Act.
        $result = app(SchoolPurgeService::class)->purge($school);

        // School master gone.
        $this->assertNull(School::withoutGlobalScope(SchoolScope::class)->find($sid));

        // Every tenant + dependent table is empty for this school.
        $this->assertSame([], $this->map->rowCounts($sid), 'rowCounts must be empty after purge');

        // Explicit checks on the non-cascading orphans.
        $this->assertSame(0, DB::table('school_data_edits')->where('school_id', $sid)->count());
        $this->assertSame(0, DB::table('apps_qp_templates')->where('school_id', $sid)->count());
        $this->assertSame(0, DB::table('school_classes')->where('school_id', $sid)->count());
        $this->assertSame(0, DB::table('notifications')->where('notifiable_id', $user->id)->count());

        $this->assertGreaterThan(0, $result['rows']);
    }
}
