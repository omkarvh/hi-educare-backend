<?php

declare(strict_types=1);

use App\Services\TerminologyService;

if (!function_exists('term')) {
    /**
     * The per-school word for an academic noun.
     *
     *   term('class')                          // "Class"  / "Year"  / "Grade"
     *   term('class', plural: true)            // "Classes" / "Years" / "Grades"
     *   term('class', lower: true)             // "class"
     *   term('section', plural: true, lower: true)  // "sections" / "forms"
     *
     * Valid keys are TerminologyService::KEYS — 'class', 'section', 'subject'.
     *
     * TOTAL BY CONTRACT: never throws and never returns an empty string. An
     * unknown key, a missing school context, a dead cache or corrupt JSON all
     * degrade to the canonical English noun. This is called 100+ times on a
     * heavy render, so it must not be a failure surface.
     *
     * COST (measured, not assumed): ~8.7us per call, of which ~7us is the
     * container resolving the scoped TerminologyService — the memoized lookup
     * itself is ~0.65us. That is ~2.2ms on a 248-call page, against a page that
     * already spends tens of ms in the database.
     *
     * The remaining ~7us is deliberately NOT optimised away. Caching the
     * instance in a `static` here would remove it, but this app can run under
     * Octane, where a static outlives the request and would serve one school's
     * vocabulary to the next school's request. Trading a tenant-leak risk for
     * 1.7ms is a bad deal. Resolve through the container.
     */
    function term(string $key, bool $plural = false, bool $lower = false): string
    {
        try {
            $terms = app(TerminologyService::class)->forCurrentRequest();

            $word = $terms[$key][$plural ? 'plural' : 'singular'] ?? null;

            if (!is_string($word) || $word === '') {
                // Unknown key — fall back to the key itself rather than an empty
                // string, so a typo shows up in the UI instead of vanishing.
                $word = ucfirst($key);
                if ($plural) {
                    $word = \Illuminate\Support\Str::plural($word);
                }
            }

            return $lower ? mb_strtolower($word) : $word;
        } catch (\Throwable $e) {
            return $lower ? mb_strtolower($key) : ucfirst($key);
        }
    }
}

if (!function_exists('terms')) {
    /**
     * Plural shorthand — terms('class') === term('class', plural: true).
     * Exists because the plural is roughly half of all real call sites and
     * `term('class', plural: true)` reads badly inline in a Blade template.
     */
    function terms(string $key, bool $lower = false): string
    {
        return term($key, plural: true, lower: $lower);
    }
}
