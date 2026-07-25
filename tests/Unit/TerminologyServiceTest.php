<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\School;
use App\Models\Setting;
use App\Services\TerminologyService;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Database\Schema\Blueprint;
use Tests\TestCase;

/**
 * Coverage for the per-school academic vocabulary.
 *
 * DELIBERATELY DOES NOT USE RefreshDatabase (see Tests\TestCase's wipe guard,
 * and the 2026-07-12 incident where a leaked MySQL connection let a
 * migrate:fresh destroy the dev database). Instead this builds the ONE tiny
 * table it needs on the phpunit.xml sqlite :memory: connection, and models the
 * school as an unsaved School instance — so it never runs a migration and can
 * never reach MySQL.
 *
 * The single most important test here is flag_off_ignores_every_override():
 * that is the invariant the whole Blade sweep is proved against.
 */
class TerminologyServiceTest extends TestCase
{
    private TerminologyService $service;

    protected function setUp(): void
    {
        parent::setUp();

        // Only the settings table — nothing else is read from the DB.
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        $this->service = new TerminologyService();
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('settings');
        parent::tearDown();
    }

    // =========================================================================
    // Helpers
    // =========================================================================

    private function enableFlag(): void
    {
        Setting::create(['key' => 'terminology_enabled', 'value' => '1']);
    }

    private function schoolWith(array $terms, int $id = 7): School
    {
        $school = new School(['branding' => ['terms' => $terms]]);
        // The id is the cache key, so tests that model two DIFFERENT schools must
        // pass different ids — otherwise they are the same school changing its
        // mind, and the cache is right to hold the first answer.
        $school->id = $id;

        return $school;
    }

    /** @return array<string,string> flattened "key" => singular|plural for readable assertions */
    private function flatten(array $payload): array
    {
        $out = [];
        foreach ($payload['terms'] as $key => $forms) {
            $out[$key] = $forms['singular'] . '|' . $forms['plural'];
        }

        return $out;
    }

    // =========================================================================
    // THE safety invariant
    // =========================================================================

    public function test_flag_off_ignores_every_override(): void
    {
        // No terminology_enabled row at all -> flag off.
        $school = $this->schoolWith(['preset' => 'british', 'class' => 'Cohort']);

        $payload = $this->service->resolve($school);

        $this->assertFalse($payload['terminology_enabled']);
        $this->assertSame([
            'class'   => 'Class|Classes',
            'section' => 'Section|Sections',
            'subject' => 'Subject|Subjects',
        ], $this->flatten($payload), 'Flag off MUST serve canonical English — the Blade sweep is proved against this.');
    }

    public function test_flag_off_matches_the_literal_strings_hardcoded_in_blade(): void
    {
        // A swept view renders term('class') where it used to say "Class". If
        // these ever diverge, every swept view silently changes.
        $defaults = $this->service->hardDefaults();

        $this->assertSame('Class', $defaults['class']);
        $this->assertSame('Section', $defaults['section']);
        $this->assertSame('Subject', $defaults['subject']);
        $this->assertSame('Classes', Str::plural($defaults['class']));
        $this->assertSame('Sections', Str::plural($defaults['section']));
        $this->assertSame('Subjects', Str::plural($defaults['subject']));
    }

    // =========================================================================
    // Layering
    // =========================================================================

    public function test_flag_on_without_any_override_is_still_english(): void
    {
        $this->enableFlag();

        $payload = $this->service->resolve(null);

        $this->assertTrue($payload['terminology_enabled']);
        $this->assertSame('indian', $payload['preset']);
        $this->assertSame('Class|Classes', $this->flatten($payload)['class']);
    }

    public function test_school_preset_applies(): void
    {
        $this->enableFlag();

        $payload = $this->service->resolve($this->schoolWith(['preset' => 'british']));

        $this->assertSame('british', $payload['preset']);
        $this->assertSame([
            'class'   => 'Year|Years',
            'section' => 'Form|Forms',
            'subject' => 'Subject|Subjects',
        ], $this->flatten($payload));
    }

    public function test_cbc_preset_pluralizes_a_multi_word_term(): void
    {
        $this->enableFlag();

        $payload = $this->service->resolve($this->schoolWith(['preset' => 'cbc']));

        $this->assertSame('Learning Area|Learning Areas', $this->flatten($payload)['subject']);
        $this->assertSame('Grade|Grades', $this->flatten($payload)['class']);
        $this->assertSame('Stream|Streams', $this->flatten($payload)['section']);
    }

    public function test_platform_preset_applies_when_school_has_no_override(): void
    {
        $this->enableFlag();
        Setting::create(['key' => 'terminology_preset', 'value' => 'american']);

        $payload = $this->service->resolve(null);

        $this->assertSame('american', $payload['preset']);
        $this->assertSame('Grade|Grades', $this->flatten($payload)['class']);
        $this->assertSame('Course|Courses', $this->flatten($payload)['subject']);
    }

    public function test_school_override_beats_platform_preset(): void
    {
        $this->enableFlag();
        Setting::create(['key' => 'terminology_preset', 'value' => 'american']);

        $payload = $this->service->resolve($this->schoolWith(['preset' => 'higher_ed']));

        $this->assertSame('higher_ed', $payload['preset']);
        $this->assertSame('Course|Courses', $this->flatten($payload)['class']);
        $this->assertSame('Batch|Batches', $this->flatten($payload)['section']);
    }

    public function test_custom_singular_overrides_preset_and_derives_plural(): void
    {
        $this->enableFlag();

        $payload = $this->service->resolve($this->schoolWith([
            'preset' => 'british',
            'class'  => 'Standard',
        ]));

        $this->assertSame('Standard|Standards', $this->flatten($payload)['class']);
        // Untouched keys still come from the preset.
        $this->assertSame('Form|Forms', $this->flatten($payload)['section']);
    }

    public function test_explicit_plural_override_wins_over_derivation(): void
    {
        $this->enableFlag();

        $payload = $this->service->resolve($this->schoolWith([
            'class'        => 'Klass',
            'class_plural' => 'Klassen',
        ]));

        $this->assertSame('Klass|Klassen', $this->flatten($payload)['class']);
    }

    // =========================================================================
    // Totality — every one of these must degrade, never throw
    // =========================================================================

    public function test_unknown_preset_falls_back_to_default(): void
    {
        $this->enableFlag();

        $payload = $this->service->resolve($this->schoolWith(['preset' => 'klingon']));

        $this->assertSame('indian', $payload['preset']);
        $this->assertSame('Class|Classes', $this->flatten($payload)['class']);
    }

    /**
     * @dataProvider junkOverrides
     */
    public function test_junk_override_degrades_to_english(mixed $branding): void
    {
        $this->enableFlag();

        $school = new School();
        $school->id = 7;
        $school->branding = $branding;

        $payload = $this->service->resolve($school);

        $this->assertSame('Class|Classes', $this->flatten($payload)['class']);
    }

    public static function junkOverrides(): array
    {
        return [
            'null branding'      => [null],
            'terms not an array' => [['terms' => 'british']],
            'terms empty'        => [['terms' => []]],
            'wrong value types'  => [['terms' => ['class' => ['nested'], 'section' => 42, 'subject' => null]]],
            'blank strings'      => [['terms' => ['class' => '   ', 'section' => '']]],
            'no terms key'       => [['app_name' => 'Something']],
        ];
    }

    public function test_null_school_is_not_an_error(): void
    {
        $this->enableFlag();

        $payload = $this->service->resolve(null);

        $this->assertSame([], $this->service->schoolOverride(null));
        $this->assertSame('Class|Classes', $this->flatten($payload)['class']);
    }

    public function test_html_in_a_custom_term_is_stripped(): void
    {
        $this->enableFlag();

        $payload = $this->service->resolve($this->schoolWith([
            'class' => '<b>Year</b>',
        ]));

        // Blade escapes on output anyway, but a term carrying markup would still
        // be junk in the sidebar, page titles and generated PDFs.
        $this->assertSame('Year|Years', $this->flatten($payload)['class']);
    }

    public function test_quotes_are_stripped_so_escaping_is_a_no_op(): void
    {
        $this->enableFlag();

        $payload = $this->service->resolve($this->schoolWith([
            'class'   => "Bob's Year",
            'section' => 'The "Form"',
            'subject' => 'A\\B`C',
        ]));

        $terms = $payload['terms'];

        $this->assertSame('Bobs Year', $terms['class']['singular']);
        $this->assertSame('The Form', $terms['section']['singular']);
        $this->assertSame('ABC', $terms['subject']['singular']);

        // The invariant the whole Blade sweep leans on: e($term) === $term, so
        // @term is safe in HTML text, HTML attributes AND JS string literals.
        foreach ($terms as $forms) {
            foreach ($forms as $word) {
                $this->assertSame($word, e($word), "e() must be a no-op for '{$word}' — otherwise @term breaks inside <script>.");
            }
        }
    }

    public function test_every_preset_survives_escaping_untouched(): void
    {
        foreach (TerminologyService::PRESETS as $name => $preset) {
            foreach (TerminologyService::KEYS as $key) {
                $word = $preset[$key];
                $this->assertSame($word, e($word), "Preset {$name}.{$key} would be altered by e().");
                $this->assertSame(Str::plural($word), e(Str::plural($word)));
            }
        }
    }

    public function test_absurdly_long_term_is_truncated(): void
    {
        $this->enableFlag();

        $payload = $this->service->resolve($this->schoolWith([
            'class' => str_repeat('A', 200),
        ]));

        $singular = explode('|', $this->flatten($payload)['class'])[0];
        $this->assertSame(30, mb_strlen($singular), 'A joke value must not be able to break the sidebar layout.');
    }

    public function test_whitespace_is_collapsed(): void
    {
        $this->enableFlag();

        $payload = $this->service->resolve($this->schoolWith([
            'subject' => "  Learning    Area \n ",
        ]));

        $this->assertSame('Learning Area|Learning Areas', $this->flatten($payload)['subject']);
    }

    public function test_payload_is_always_complete(): void
    {
        $this->enableFlag();

        $payload = $this->service->resolve($this->schoolWith(['class' => 'Year']));

        $this->assertSame(TerminologyService::SCHEMA_VERSION, $payload['schema_version']);
        $this->assertArrayHasKey('terminology_enabled', $payload);
        $this->assertArrayHasKey('preset', $payload);
        $this->assertArrayHasKey('updated_at', $payload);

        foreach (TerminologyService::KEYS as $key) {
            $this->assertArrayHasKey($key, $payload['terms']);
            $this->assertNotEmpty($payload['terms'][$key]['singular']);
            $this->assertNotEmpty($payload['terms'][$key]['plural']);
        }
    }

    // =========================================================================
    // localize() — the DB-driven sidebar labels
    // =========================================================================

    public function test_localize_is_identity_when_flag_is_off(): void
    {
        Config::set('app.current_school', $this->schoolWith(['preset' => 'british']));
        $service = app(TerminologyService::class);

        foreach (['Classes', 'Sections', 'Assign Class Teacher', 'Class Timetable', 'Subjects'] as $label) {
            $this->assertSame($label, $service->localize($label), 'Flag off must leave menu labels untouched.');
        }
    }

    public function test_localize_is_identity_on_the_default_vocabulary(): void
    {
        $this->enableFlag();
        Config::set('app.current_school', $this->schoolWith(['preset' => 'indian']));

        $this->assertSame('Assign Class Teacher', app(TerminologyService::class)->localize('Assign Class Teacher'));
    }

    public function test_localize_rewrites_the_real_menu_labels(): void
    {
        $this->enableFlag();
        Config::set('app.current_school', $this->schoolWith(['preset' => 'british']));
        $service = app(TerminologyService::class);

        // The exact strings in master_menu_items for module=academics.
        $this->assertSame('Years', $service->localize('Classes'));
        $this->assertSame('Forms', $service->localize('Sections'));
        $this->assertSame('Subjects', $service->localize('Subjects'));
        $this->assertSame('Assign Subjects', $service->localize('Assign Subjects'));
        $this->assertSame('Assign Year Teacher', $service->localize('Assign Class Teacher'));
        $this->assertSame('Year Timetable', $service->localize('Class Timetable'));
    }

    public function test_localize_leaves_live_class_alone(): void
    {
        $this->enableFlag();
        Config::set('app.current_school', $this->schoolWith(['preset' => 'british']));
        $service = app(TerminologyService::class);

        // A "Live Class" is a video session, not an academic class. A naive word
        // swap renders these "Live Years" — the §2 trap, present in real data.
        $this->assertSame('Live Classes', $service->localize('Live Classes'));
        $this->assertSame('Manage Live Classes', $service->localize('Manage Live Classes'));
        $this->assertSame('Live Class Settings', $service->localize('Live Class Settings'));
    }

    public function test_localize_matches_whole_words_only(): void
    {
        $this->enableFlag();
        Config::set('app.current_school', $this->schoolWith(['preset' => 'british']));
        $service = app(TerminologyService::class);

        // Substrings must not be touched.
        $this->assertSame('Classical Music', $service->localize('Classical Music'));
        $this->assertSame('Subjective Remarks', $service->localize('Subjective Remarks'));
        $this->assertSame('Sectional Report', $service->localize('Sectional Report'));
    }

    public function test_localize_prefers_the_plural_over_the_singular(): void
    {
        $this->enableFlag();
        Config::set('app.current_school', $this->schoolWith(['preset' => 'cbc']));
        $service = app(TerminologyService::class);

        // "Classes" must not be matched as "Class" + a stray "es".
        $this->assertSame('Grades', $service->localize('Classes'));
        $this->assertSame('Grade', $service->localize('Class'));
        $this->assertSame('Learning Areas', $service->localize('Subjects'));
    }

    public function test_localize_handles_several_nouns_in_one_phrase(): void
    {
        $this->enableFlag();
        Config::set('app.current_school', $this->schoolWith(['preset' => 'cbc']));

        $this->assertSame(
            'Grade and Stream wise Learning Area Report',
            app(TerminologyService::class)->localize('Class and Section wise Subject Report')
        );
    }

    // =========================================================================
    // Preset catalogue integrity
    // =========================================================================

    public function test_every_preset_is_complete_and_pluralizes_cleanly(): void
    {
        foreach (TerminologyService::PRESETS as $name => $preset) {
            $this->assertArrayHasKey('label', $preset, "Preset {$name} needs a label for the settings dropdown.");

            foreach (TerminologyService::KEYS as $key) {
                $this->assertArrayHasKey($key, $preset, "Preset {$name} is missing '{$key}'.");

                $word = $preset[$key];
                $this->assertNotEmpty($word);
                $this->assertLessThanOrEqual(30, mb_strlen($word), "Preset {$name}.{$key} exceeds the term length cap.");

                $plural = Str::plural($word);
                $this->assertNotEmpty($plural);
                $this->assertNotSame(
                    $word,
                    $plural,
                    "Preset {$name}.{$key} ('{$word}') does not pluralize — it needs an explicit *_plural."
                );
            }
        }
    }

    public function test_default_preset_exists_and_equals_hard_defaults(): void
    {
        $this->assertArrayHasKey(TerminologyService::DEFAULT_PRESET, TerminologyService::PRESETS);

        $default = TerminologyService::PRESETS[TerminologyService::DEFAULT_PRESET];
        $hard    = $this->service->hardDefaults();

        foreach (TerminologyService::KEYS as $key) {
            $this->assertSame(
                $hard[$key],
                $default[$key],
                "The default preset must match hardDefaults(), or the flag-off/flag-on boundary would shift wording."
            );
        }
    }

    // =========================================================================
    // The term() helper
    // =========================================================================

    public function test_term_helper_reads_the_current_school(): void
    {
        $this->enableFlag();
        Config::set('app.current_school', $this->schoolWith(['preset' => 'british']));

        $this->assertSame('Year', term('class'));
        $this->assertSame('Years', term('class', plural: true));
        $this->assertSame('years', term('class', plural: true, lower: true));
        $this->assertSame('year', term('class', lower: true));
        $this->assertSame('Years', terms('class'));
        $this->assertSame('forms', terms('section', lower: true));
    }

    public function test_term_helper_without_school_context_is_english(): void
    {
        $this->enableFlag();
        Config::set('app.current_school', null);

        // This is the superadmin case: no single school, so no vocabulary.
        $this->assertSame('Class', term('class'));
        $this->assertSame('Classes', terms('class'));
    }

    public function test_term_helper_ignores_a_non_school_context_value(): void
    {
        $this->enableFlag();
        Config::set('app.current_school', 'not-a-model');

        $this->assertSame('Class', term('class'));
    }

    public function test_term_helper_unknown_key_is_visible_not_empty(): void
    {
        $this->enableFlag();
        Config::set('app.current_school', null);

        // A typo should surface in the UI, never render as an empty string.
        $this->assertSame('Housepoint', term('housepoint'));
        $this->assertSame('Housepoints', terms('housepoint'));
    }

    public function test_term_helper_memoizes_within_a_request(): void
    {
        $this->enableFlag();
        Config::set('app.current_school', $this->schoolWith(['preset' => 'british']));

        $service = app(TerminologyService::class);

        $first = $service->forCurrentRequest();
        // Drop the settings table: a second call that re-read the DB would now
        // throw internally and degrade to English. Memoized, it must not.
        Schema::drop('settings');

        $this->assertSame($first, $service->forCurrentRequest());
        $this->assertSame('Year', $service->forCurrentRequest()['class']['singular']);

        // Restore for tearDown.
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function test_reset_context_re_reads_the_school(): void
    {
        $this->enableFlag();
        $service = app(TerminologyService::class);

        Config::set('app.current_school', $this->schoolWith(['preset' => 'british']));
        $this->assertSame('Year', term('class'));

        // Without a reset the memo legitimately holds the first school — this is
        // the documented hazard for a job that walks several schools in one
        // process.
        Config::set('app.current_school', $this->schoolWith(['preset' => 'higher_ed'], id: 8));
        $this->assertSame('Year', term('class'), 'Memo is intentionally sticky within a request.');

        $service->resetContext();
        $this->assertSame('Course', term('class'), 'resetContext() must re-read app.current_school.');
    }

    public function test_flush_school_also_resets_the_context(): void
    {
        $this->enableFlag();
        $service = app(TerminologyService::class);

        Config::set('app.current_school', $this->schoolWith(['preset' => 'british']));
        $this->assertSame('Year', term('class'));

        // A settings-screen save calls flushSchool(); the very next render in the
        // same request must not still show the old vocabulary.
        Config::set('app.current_school', $this->schoolWith(['preset' => 'cbc'], id: 9));
        $service->flushSchool(7);

        $this->assertSame('Grade', term('class'));
    }

    public function test_service_is_scoped_not_singleton(): void
    {
        // A singleton would let a queue worker serve school A's vocabulary to
        // school B's job. Scoped bindings are forgotten between requests/jobs.
        $a = app(TerminologyService::class);
        $b = app(TerminologyService::class);
        $this->assertSame($a, $b, 'Within one request the instance (and its memo) must be shared.');

        app()->forgetScopedInstances();

        $this->assertNotSame($a, app(TerminologyService::class), 'Across requests/jobs the memo must NOT survive.');
    }
}
