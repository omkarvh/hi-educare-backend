<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Public nav + footer upgrade (landing plan Phase C3/C4):
 * - menu_items gains parent_id (one level of dropdowns) and target (_blank).
 * - landing_page_sections gains a stable `anchor` slug; existing rows are
 *   backfilled and legacy "#<row-id>" menu URLs are rewritten to the anchor.
 * - footer_columns stores the editable footer link columns (links as JSON),
 *   seeded with the columns that were previously hardcoded in the blade.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->after('order')
                ->constrained('menu_items')->nullOnDelete();
            $table->string('target', 10)->nullable()->after('parent_id');
        });

        Schema::table('landing_page_sections', function (Blueprint $table) {
            $table->string('anchor', 100)->nullable()->after('section_type');
        });

        if (!Schema::hasTable('footer_columns')) {
            Schema::create('footer_columns', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->integer('order')->default(0);
                $table->json('links'); // [{label, url, target?}]
                $table->timestamps();
            });
        }

        // Backfill unique anchors from section titles ({highlight} markers stripped).
        $used = [];
        foreach (DB::table('landing_page_sections')->orderBy('id')->get(['id', 'title']) as $section) {
            $base = Str::slug(str_replace(['{', '}'], '', (string) $section->title)) ?: 'section';
            $anchor = $base;
            $i = 2;
            while (in_array($anchor, $used, true)) {
                $anchor = $base . '-' . $i++;
            }
            $used[] = $anchor;
            DB::table('landing_page_sections')->where('id', $section->id)->update(['anchor' => $anchor]);
        }

        // Rewrite legacy "#<id>" / "/#<id>" menu URLs to the section's anchor.
        foreach (DB::table('menu_items')->get(['id', 'url']) as $item) {
            if (preg_match('/^\/?#(\d+)$/', trim((string) $item->url), $m)) {
                $anchor = DB::table('landing_page_sections')->where('id', $m[1])->value('anchor');
                if ($anchor) {
                    DB::table('menu_items')->where('id', $item->id)->update(['url' => '/#' . $anchor]);
                }
                // No matching section: left as-is; the admin list flags it as a dead link.
            }
        }

        // Seed the columns that used to be hardcoded in the footer blade.
        if (DB::table('footer_columns')->count() === 0) {
            DB::table('footer_columns')->insert([
                [
                    'title' => 'Links',
                    'order' => 1,
                    'links' => json_encode([
                        ['label' => 'Home', 'url' => '/'],
                        ['label' => 'Features', 'url' => '/#features'],
                        ['label' => 'Pricing', 'url' => '/#pricing'],
                    ]),
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'title' => 'Explore',
                    'order' => 2,
                    'links' => json_encode([
                        ['label' => 'Blog', 'url' => '/blog'],
                        ['label' => 'Contact Us', 'url' => '/#contact'],
                    ]),
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_id');
            $table->dropColumn('target');
        });
        Schema::table('landing_page_sections', function (Blueprint $table) {
            $table->dropColumn('anchor');
        });
        Schema::dropIfExists('footer_columns');
    }
};
