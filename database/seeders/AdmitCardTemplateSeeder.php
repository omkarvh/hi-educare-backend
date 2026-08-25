<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ReadyTemplate;
use App\Services\AdmitCardTemplateLibrary;
use Illuminate\Database\Seeder;

/**
 * Puts the built-in admit card designs into the gallery, so a school can start
 * from one under Certificates → Templates → New instead of an empty editor.
 *
 * Idempotent (updateOrCreate on name) and safe to re-run after every release —
 * that is how design fixes reach existing installs. It only touches the shared
 * gallery; a school's own edited copy in `certificates` is never overwritten.
 */
class AdmitCardTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $library = app(AdmitCardTemplateLibrary::class);

        foreach ($library->all() as $design) {
            ReadyTemplate::updateOrCreate(
                ['name' => $design['name']],
                [
                    'content'  => $design['html'],
                    'category' => 'admit_card',
                ]
            );
        }
    }
}
