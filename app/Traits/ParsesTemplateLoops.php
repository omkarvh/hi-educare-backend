<?php

declare(strict_types=1);

namespace App\Traits;

/**
 * The HTML-comment template mini-language shared by every document renderer
 * (report cards, admit cards, and anything that follows them).
 *
 * Two constructs, both written as HTML comments so they survive Summernote and
 * any other WYSIWYG editor without being mangled or shown to the user:
 *
 *   <!-- LOOP:SUBJECTS -->  <tr>…[subject.name]…</tr>  <!-- ENDLOOP -->
 *   <!-- IF:show_photo -->  <img …>  <!-- ELSE -->  …  <!-- ENDIF -->
 *
 * Extracted from MarkSheetService, which had the only implementation; the admit
 * card renderer is the second caller and copy-pasting it a third time is how
 * these two documents would drift apart again.
 */
trait ParsesTemplateLoops
{
    /**
     * Expand `<!-- LOOP:KEY --> … <!-- ENDLOOP -->` once per item in $dataItems.
     *
     * $callback receives ($item, $innerTemplate) and returns the rendered chunk,
     * so nesting works by calling parseLoop() again on $innerTemplate.
     *
     * A template that simply doesn't use this loop key is not an error — it just
     * comes back unchanged.
     *
     * @param  iterable<mixed>  $dataItems
     */
    protected function parseLoop(string $content, string $loopKey, $dataItems, callable $callback): string
    {
        // (i) case-insensitive, (s) dot matches newlines, (u) tolerate NBSP that
        // WYSIWYG editors like to sprinkle inside comments.
        $pattern = '/<!--\s*LOOP:\s*' . preg_quote($loopKey, '/') . '\s*-->(.*?)<!--\s*ENDLOOP\s*-->/siu';

        return preg_replace_callback($pattern, function ($matches) use ($dataItems, $callback) {
            $template = $matches[1];
            $output = '';
            foreach ($dataItems as $item) {
                $output .= $callback($item, $template);
            }
            return $output;
        }, $content) ?? $content;
    }

    /**
     * Resolve `<!-- IF:key --> … <!-- ELSE --> … <!-- ENDIF -->` blocks against a
     * flag map. `<!-- IF:!key -->` negates.
     *
     * This is what keeps the Admit Card Settings toggles (show photo, show
     * signature) meaningful once the design lives in a user-editable template:
     * the designer marks the optional region, the setting decides.
     *
     * Unknown keys are treated as false, so a typo hides the block rather than
     * leaking raw comment markup into the printed document.
     *
     * @param  array<string, bool>  $flags
     */
    protected function parseConditionals(string $content, array $flags): string
    {
        $pattern = '/<!--\s*IF:\s*(!?)\s*([a-z0-9_]+)\s*-->(.*?)<!--\s*ENDIF\s*-->/siu';

        // Loop so nested conditionals resolve from the inside out. Bounded to
        // keep a malformed template from spinning forever.
        for ($depth = 0; $depth < 5; $depth++) {
            $replaced = preg_replace_callback($pattern, function ($matches) use ($flags) {
                [, $negate, $key, $body] = $matches;

                $value = (bool) ($flags[strtolower($key)] ?? false);
                if ($negate === '!') {
                    $value = !$value;
                }

                // Split on an optional <!-- ELSE --> at this nesting level.
                $parts = preg_split('/<!--\s*ELSE\s*-->/siu', $body, 2);
                $truthy = $parts[0] ?? '';
                $falsy = $parts[1] ?? '';

                return $value ? $truthy : $falsy;
            }, $content);

            if ($replaced === null || $replaced === $content) {
                break;
            }

            $content = $replaced;
        }

        return $content;
    }
}
