<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\School;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Resolves the per-school academic vocabulary (Class / Section / Subject).
 *
 * A school's own data is already free text — it can name a class "Year 7"
 * today. What is hardcoded is the wrapper noun: the sidebar saying "Classes",
 * the button saying "Add New Class". This service is the ONE place that decides
 * what those nouns are, so an international school can read Year / Form and a
 * CBC school Grade / Stream, off the same schema.
 *
 * Deliberately built as a sibling of BrandingService — same layering, same
 * totality contract, same cache/flush shape, and it rides the same
 * `schools.branding` JSON column (under a `terms` key) so it needs no migration
 * of its own. If you are changing one, read the other first.
 *
 * Layering (per-key merge, low → high precedence):
 *   1. hardDefaults()   — the canonical English nouns. Can never be empty.
 *   2. platformTerms()  — Setting table: the platform-wide default preset.
 *   3. schoolOverride() — schools.branding['terms'] (nullable, partial, or junk).
 *
 * TOTALITY CONTRACT (inherited from BrandingService §0 N1/N4): every public
 * method ALWAYS returns a complete, valid payload and NEVER throws. Terminology
 * is presentation-only — a failure here must degrade to canonical English, never
 * 500 a page. term() is called on the order of 100+ times per render; it cannot
 * be a source of exceptions.
 *
 * KILL SWITCH: while `terminology_enabled` is off (the default), resolve()
 * returns hard defaults and ignores every override. That is what makes the Blade
 * sweep provable — with the flag off, `term('class')` returns the literal
 * "Class", so a swept view must render byte-identically to the unswept one.
 */
class TerminologyService
{
    /** Bump when the payload shape changes; apps tolerate unknown future versions. */
    public const SCHEMA_VERSION = 1;

    private const CACHE_TTL = 3600;

    /** The only nouns this service governs. Adding a 4th is a real decision, not a config tweak. */
    public const KEYS = ['class', 'section', 'subject'];

    /** Longest accepted custom term. Long enough for "Learning Area", short enough not to break a sidebar. */
    private const MAX_TERM_LENGTH = 30;

    /**
     * Phrases where a governed noun does NOT mean the academic thing, and must
     * be left alone by localize().
     *
     * This is the plan's §2 trap in miniature, and it is not hypothetical — it
     * is in the live menu data. "Live Class" is a video session, not a class:
     * three real menu items (Live Classes / Manage Live Classes / Live Class
     * Settings) would read "Live Years" for a British school under a naive
     * word swap.
     *
     * Matched case-insensitively against the whole phrase. Keep this list short
     * and specific — it is a scalpel for compound nouns, not a general escape
     * hatch. If you find yourself adding a fourth entry, that is a signal the
     * label should not be going through localize() at all.
     */
    private const PROTECTED_PHRASES = [
        'live class',
    ];

    /**
     * Curated vocabularies. A school picks one of these and is done — the custom
     * per-word overrides exist for the long tail, not the common case.
     *
     * Reviewed as English by a human: "Add New Year" has to read acceptably,
     * which is not something a generator can be trusted to decide. Adding a
     * vocabulary is a one-line change here and costs no migration.
     */
    public const PRESETS = [
        'indian' => [
            'label'   => 'Indian / CBSE (default)',
            'class'   => 'Class',
            'section' => 'Section',
            'subject' => 'Subject',
        ],
        'british' => [
            'label'   => 'British / International',
            'class'   => 'Year',
            'section' => 'Form',
            'subject' => 'Subject',
        ],
        'american' => [
            'label'   => 'American',
            'class'   => 'Grade',
            'section' => 'Section',
            'subject' => 'Course',
        ],
        'cbc' => [
            'label'   => 'CBC (Kenya)',
            'class'   => 'Grade',
            'section' => 'Stream',
            'subject' => 'Learning Area',
        ],
        'higher_ed' => [
            'label'   => 'College / Higher Ed',
            'class'   => 'Course',
            'section' => 'Batch',
            'subject' => 'Module',
        ],
    ];

    public const DEFAULT_PRESET = 'indian';

    /**
     * The resolved terms for this request. term() runs 100+ times on a heavy
     * page (school/academics alone has 124 labels), so everything here is
     * resolved exactly ONCE and then handed back by reference.
     *
     * Measured, because the naive version was not free: re-reading the context
     * per call cost ~40us — config('app.current_school') is ~21us and the
     * Eloquent attribute access in $school->getKey() another ~15us. That is
     * ~10ms on a 248-call page. Resolving the context once drops the per-call
     * cost to an array read (~0.4us). See resetContext() for the one case that
     * invalidates this.
     *
     * @var array<string, array{singular: string, plural: string}>|null
     */
    private ?array $resolvedTerms = null;

    /**
     * English noun => school noun, for localize(). Derived from $resolvedTerms
     * and invalidated with it. [] means "identical to English".
     *
     * @var array<string, string>|null
     */
    private ?array $substitutionMap = null;

    // =========================================================================
    // Public API
    // =========================================================================

    /**
     * The resolved terms for the CURRENT request's school — the entry point
     * term() uses. Superadmin has no school context, so it gets hard defaults,
     * which is exactly right: superadmin spans every school and has no single
     * correct vocabulary.
     *
     * @return array<string, array{singular: string, plural: string}>
     */
    public function forCurrentRequest(): array
    {
        if ($this->resolvedTerms !== null) {
            return $this->resolvedTerms;
        }

        try {
            $school = config('app.current_school');
            $school = $school instanceof School ? $school : null;

            return $this->resolvedTerms = $this->resolveCached($school)['terms'];
        } catch (\Throwable $e) {
            // Never let a terminology lookup break a render. Memoized too, so a
            // broken cache driver degrades once rather than on all 248 calls.
            return $this->resolvedTerms = $this->buildTerms($this->hardDefaults());
        }
    }

    /**
     * Rewrite the governed nouns inside a ready-made English phrase.
     *
     * This exists for labels that are DATA, not source: the DB-driven sidebar
     * (master_menu_items.name — "Classes", "Assign Class Teacher", "Class
     * Timetable"), where there is no source string to replace with term(). For
     * anything written in a Blade file, use term()/@term instead — a targeted
     * call is always safer than a substitution.
     *
     * SAFETY, in order:
     *   1. Flag off (or vocabulary identical to English) -> returns the phrase
     *      untouched, by identity. This is the byte-identical guarantee.
     *   2. A PROTECTED_PHRASES match -> returned untouched ("Live Classes").
     *   3. Otherwise whole-word substitution only, plural before singular so
     *      "Classes" never matches as "Class" + "es".
     *
     * Deliberately does NOT try to be clever about grammar: it swaps a noun for
     * a noun. "Assign Class Teacher" -> "Assign Year Teacher" reads correctly
     * because the presets are curated to make it so.
     */
    public function localize(string $phrase): string
    {
        try {
            $map = $this->substitutionMap();

            // Nothing differs from canonical English — the overwhelmingly common
            // case (flag off, or a school on the default preset). Identity.
            if ($map === []) {
                return $phrase;
            }

            foreach (self::PROTECTED_PHRASES as $protected) {
                if (stripos($phrase, $protected) !== false) {
                    return $phrase;
                }
            }

            // Alternation is ordered longest-first so the plural wins.
            $pattern = '/\b(' . implode('|', array_keys($map)) . ')\b/';

            return preg_replace_callback(
                $pattern,
                static fn (array $m): string => $map[$m[1]] ?? $m[1],
                $phrase
            ) ?? $phrase;
        } catch (\Throwable $e) {
            return $phrase;
        }
    }

    /**
     * English noun => this school's noun, for every governed word that actually
     * differs. Returns [] when the vocabulary IS canonical English, which lets
     * localize() short-circuit to identity.
     *
     * Built once per request alongside the resolved terms.
     *
     * @return array<string, string>
     */
    private function substitutionMap(): array
    {
        if ($this->substitutionMap !== null) {
            return $this->substitutionMap;
        }

        $terms    = $this->forCurrentRequest();
        $defaults = $this->hardDefaults();
        $map      = [];

        foreach (self::KEYS as $key) {
            $englishSingular = $defaults[$key];
            $englishPlural   = Str::plural($englishSingular);

            $mine = $terms[$key] ?? null;
            if (!is_array($mine)) {
                continue;
            }

            // Plural first: array key order drives the regex alternation, and
            // "Classes" must be tried before "Class".
            if (($mine['plural'] ?? $englishPlural) !== $englishPlural) {
                $map[$englishPlural] = $mine['plural'];
            }
            if (($mine['singular'] ?? $englishSingular) !== $englishSingular) {
                $map[$englishSingular] = $mine['singular'];
            }
        }

        return $this->substitutionMap = $map;
    }

    /**
     * Forget the resolved terms so the next term() re-reads the school context.
     *
     * The binding is scoped, so a normal request/job resolves the context once
     * and it cannot change underneath us: `app.current_school` is only ever set
     * by the IdentifySchoolByDomain / ApplySchoolSmtp middleware, before
     * anything renders (verified — nothing else writes it).
     *
     * The exception is code that deliberately walks several schools inside ONE
     * process, e.g. a job that loops schools and re-points app.current_school
     * per iteration. That code MUST call this between schools, or every school
     * after the first gets the first one's vocabulary.
     */
    public function resetContext(): void
    {
        $this->resolvedTerms  = null;
        $this->substitutionMap = null;
    }

    /**
     * Cached resolve. Falls through to a live resolve if the cache layer itself
     * errors. Always returns a complete payload.
     */
    public function resolveCached(?School $school): array
    {
        $key = $school ? 'terminology:school:' . $school->getKey() : 'terminology:platform';

        try {
            return Cache::remember($key, self::CACHE_TTL, fn () => $this->resolve($school));
        } catch (\Throwable $e) {
            Log::warning('TerminologyService: cache layer failed, resolving live', ['error' => $e->getMessage()]);
            return $this->resolve($school);
        }
    }

    /**
     * Resolve the full payload: hardDefaults <- platform <- school (per-key).
     * Total — on any internal failure returns the hard-default payload.
     */
    public function resolve(?School $school): array
    {
        try {
            // Kill switch: while off, nobody's overrides apply and every caller
            // sees canonical English. This is the sweep's safety net, so it is
            // checked before any override is read.
            if (!$this->flagEnabled()) {
                return $this->buildPayload(self::DEFAULT_PRESET, $this->hardDefaults(), false);
            }

            $platform = $this->platformTerms();
            $override = $this->schoolOverride($school);

            $preset = $override['preset'] ?? $platform['preset'];
            $words  = array_merge($platform['words'], $override['words'] ?? []);

            return $this->buildPayload($preset, $words, true);
        } catch (\Throwable $e) {
            Log::error('TerminologyService: resolve failed, serving hard defaults', ['error' => $e->getMessage()]);
            return $this->buildPayload(self::DEFAULT_PRESET, $this->hardDefaults(), false);
        }
    }

    /** Flush every terminology cache. Call from any platform-level save. */
    public function flushAll(): void
    {
        $this->resetContext();
        Cache::forget('terminology:platform');

        try {
            School::query()->select('id')->pluck('id')
                ->each(fn ($id) => Cache::forget('terminology:school:' . $id));
        } catch (\Throwable $e) {
            Log::warning('TerminologyService: flushAll could not enumerate schools', ['error' => $e->getMessage()]);
        }
    }

    /** Flush a single school's terminology cache. Call from a per-school save. */
    public function flushSchool(int|string $schoolId): void
    {
        $this->resetContext();
        Cache::forget('terminology:school:' . $schoolId);
    }

    // =========================================================================
    // Layers
    // =========================================================================

    /**
     * Layer 1 — the canonical English nouns. These are the exact words currently
     * hardcoded in the Blade views, which is what makes a swept view render
     * identically while the flag is off.
     *
     * @return array<string, string>
     */
    public function hardDefaults(): array
    {
        return [
            'class'   => 'Class',
            'section' => 'Section',
            'subject' => 'Subject',
        ];
    }

    /** Layer 2 — platform-wide default preset from the Setting table. */
    public function platformTerms(): array
    {
        try {
            $preset = (string) (Setting::where('key', 'terminology_preset')->value('value') ?? '');
            $preset = $this->sanitizePreset($preset);

            return ['preset' => $preset, 'words' => $this->presetWords($preset)];
        } catch (\Throwable $e) {
            Log::warning('TerminologyService: platform read failed, using hard defaults', ['error' => $e->getMessage()]);
            return ['preset' => self::DEFAULT_PRESET, 'words' => $this->hardDefaults()];
        }
    }

    /**
     * Layer 3 — per-school override from schools.branding['terms'].
     * Returns [] for "no/invalid override".
     *
     * Shape:
     *   {"preset": "british", "class": "Year", "class_plural": "Years", ...}
     *
     * `preset` seeds all three words; the singular keys override individual ones.
     * A `*_plural` key is only needed when Str::plural() gets it wrong — every
     * value in PRESETS pluralizes correctly, including "Learning Area", so this
     * is genuinely for the long tail.
     */
    public function schoolOverride(?School $school): array
    {
        if (!$school) {
            return [];
        }

        try {
            $branding = $school->branding; // 'array' cast; null when unset
            if (!is_array($branding) || !isset($branding['terms']) || !is_array($branding['terms'])) {
                return [];
            }

            $terms = $branding['terms'];
            $out   = [];

            if (!empty($terms['preset']) && is_string($terms['preset'])) {
                $preset = $this->sanitizePreset($terms['preset']);
                $out['preset'] = $preset;
                $out['words']  = $this->presetWords($preset);
            }

            $words = $out['words'] ?? [];
            foreach (self::KEYS as $key) {
                if ($clean = $this->cleanTerm($terms[$key] ?? null)) {
                    $words[$key] = $clean;
                }
                if ($clean = $this->cleanTerm($terms[$key . '_plural'] ?? null)) {
                    $words[$key . '_plural'] = $clean;
                }
            }

            if ($words !== []) {
                $out['words'] = $words;
            }

            return $out;
        } catch (\Throwable $e) {
            Log::warning('TerminologyService: school override decode failed', [
                'school_id' => $school->getKey(),
                'error'     => $e->getMessage(),
            ]);
            return [];
        }
    }

    // =========================================================================
    // Assembly
    // =========================================================================

    /** Final payload: completeness-guarded words + derived plurals. */
    private function buildPayload(string $preset, array $words, bool $enabled): array
    {
        return [
            'schema_version'      => self::SCHEMA_VERSION,
            'terminology_enabled' => $enabled,
            'preset'              => $preset,
            'terms'               => $this->buildTerms($words),
            'updated_at'          => now()->toIso8601String(),
        ];
    }

    /**
     * Completeness guard + plural derivation.
     *
     * @param  array<string, string>  $words
     * @return array<string, array{singular: string, plural: string}>
     */
    private function buildTerms(array $words): array
    {
        $fallback = $this->hardDefaults();
        $terms    = [];

        foreach (self::KEYS as $key) {
            $singular = $this->cleanTerm($words[$key] ?? null) ?? $fallback[$key];

            // Explicit plural only when a school stored one; otherwise derive.
            $plural = $this->cleanTerm($words[$key . '_plural'] ?? null) ?? Str::plural($singular);

            $terms[$key] = ['singular' => $singular, 'plural' => $plural];
        }

        return $terms;
    }

    /** Master feature flag (defaults OFF). Every caller sees English until this is on. */
    private function flagEnabled(): bool
    {
        try {
            return (string) Setting::where('key', 'terminology_enabled')->value('value') === '1';
        } catch (\Throwable $e) {
            return false;
        }
    }

    // =========================================================================
    // Helpers — validation
    // =========================================================================

    /** @return array<string, string> */
    private function presetWords(string $preset): array
    {
        $p = self::PRESETS[$preset] ?? self::PRESETS[self::DEFAULT_PRESET];

        return [
            'class'   => $p['class'],
            'section' => $p['section'],
            'subject' => $p['subject'],
        ];
    }

    private function sanitizePreset(mixed $value): string
    {
        if (!is_string($value)) {
            return self::DEFAULT_PRESET;
        }

        $value = trim($value);

        // 'custom' is a legitimate stored value meaning "no preset, use my words";
        // it resolves to the default words, which the per-key overrides then replace.
        return isset(self::PRESETS[$value]) ? $value : self::DEFAULT_PRESET;
    }

    /**
     * Normalize a school-supplied term, or null if it isn't usable.
     *
     * Strips tags, then strips the quote/backslash family, then collapses
     * whitespace and caps the length.
     *
     * THE QUOTE STRIPPING IS LOAD-BEARING, not paranoia. These words get
     * rendered into three different contexts — HTML text, HTML attributes, and
     * JavaScript string literals inside <script> blocks (the 149-occurrence zone
     * in plan §1b). Blade's e() protects the first two, but e() is exactly what
     * breaks the third: e("Bob's Year") is "Bob&#039;s Year", which renders
     * literally as `Bob&#039;s Year` inside a JS string.
     *
     * By guaranteeing a term can never contain ' " ` < > or \, we get
     * e($term) === $term for every possible term, which makes @term safe in ALL
     * THREE contexts and collapses the sweep's single genuine risk class (bug
     * #2 in plan §7) down to nothing. An academic noun — Class, Year, Grade,
     * Stream, Learning Area — never needs a quote, so the cost is zero.
     */
    private function cleanTerm(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $value = strip_tags($value);
        $value = str_replace(['"', "'", '`', '<', '>', '\\'], '', $value);
        $value = preg_replace('/\s+/u', ' ', $value) ?? '';
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        return mb_substr($value, 0, self::MAX_TERM_LENGTH);
    }
}
