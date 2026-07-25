<?php

namespace Tests\Unit;

use App\Landing\SectionRegistry;
use Tests\TestCase;

/**
 * Drift guard for the landing section catalog: every registered type must
 * have BOTH blade partials, and every partial must be a registered type.
 * (Before this test existed, "cta" shipped in the picker with no public
 * partial — it rendered nothing on production, silently.)
 */
class LandingSectionRegistryTest extends TestCase
{
    private function sectionViewDir(): string
    {
        return resource_path('views/landing-page/sections');
    }

    private function formViewDir(): string
    {
        return resource_path('views/superadmin/landing-page/partials/forms');
    }

    public function test_registry_discovers_types(): void
    {
        $this->assertGreaterThanOrEqual(24, count(SectionRegistry::all()));
        $this->assertArrayHasKey('hero', SectionRegistry::all());
        $this->assertArrayHasKey('cta', SectionRegistry::all());
        $this->assertArrayHasKey('panel_preview', SectionRegistry::all());
    }

    public function test_every_registered_type_has_both_partials(): void
    {
        foreach (SectionRegistry::keys() as $key) {
            $this->assertFileExists(
                $this->sectionViewDir() . "/{$key}.blade.php",
                "Section type '{$key}' is registered but has no public partial — it would render NOTHING on the landing page."
            );
            $this->assertFileExists(
                $this->formViewDir() . "/{$key}.blade.php",
                "Section type '{$key}' is registered but has no edit form partial."
            );
        }
    }

    public function test_every_partial_is_a_registered_type(): void
    {
        foreach (glob($this->sectionViewDir() . '/*.blade.php') as $file) {
            $key = basename($file, '.blade.php');
            if ($key === 'default') {
                continue; // debug-only fallback view
            }
            $this->assertContains(
                $key,
                SectionRegistry::keys(),
                "Partial sections/{$key}.blade.php exists but no SectionType class registers '{$key}' — it is unreachable from the picker."
            );
        }
    }

    public function test_groups_are_known(): void
    {
        foreach (SectionRegistry::all() as $key => $class) {
            $this->assertContains(
                $class::group(),
                SectionRegistry::GROUP_ORDER,
                "Type '{$key}' uses unknown group '{$class::group()}'."
            );
        }
    }
}
