<?php
/**
 * Proves a Blade/PHP terminology sweep changed NOTHING but the labels.
 *
 * With the flag off, term('class') returns the literal "Class". So if you take
 * a swept file and mechanically substitute every terminology call back to its
 * flag-off value, you must recover the ORIGINAL file byte-for-byte.
 *
 * Any difference is a real defect, and the diff points straight at it:
 *   - a plural/singular slip  -> "-Classes +Class"
 *   - a swept noise token     -> the surrounding code shows up
 *   - an accidental edit      -> shows up
 *
 * Stronger than eyeballing hundreds of edits, and needs no database or browser.
 *
 * Usage: php scripts/terminology/verify_sweep.php <baseline_dir> <live_dir>
 *
 * ---------------------------------------------------------------------------
 * WHY THE SENTINELS (read before touching reverseSubstitute)
 *
 * A directive argument swept as `'Add ' . term('class')` reverses to
 * `'Add ' . 'Class'`, which PHP considers identical to the original
 * `'Add Class'` — so the reversal has to collapse adjacent literal
 * concatenation before comparing.
 *
 * The obvious way to do that — a blanket /'a' . 'b'/ -> /'ab'/ rule — is WRONG,
 * and it produced false positives on files the sweep never touched: it happily
 * chews through unrelated code like
 *     rtrim(rtrim((string) $x, '0'), '.')
 *     'Attachment ' . ($i + 1) . '.' . $ext
 * and reports them as sweep defects. A verifier that cries wolf on correct code
 * is worse than no verifier: it trains you to ignore it, or to "fix" code that
 * was already right.
 *
 * So bare-expression reversals emit a SENTINEL (\x01word\x01) instead of a
 * quoted literal, and only concatenation touching a sentinel — i.e. only
 * concatenation this script itself created — is ever collapsed. Unrelated
 * string concatenation is invisible to it.
 * ---------------------------------------------------------------------------
 */

const SENTINEL = "\x01";

$baseline = rtrim($argv[1] ?? '', '/\\');
$live     = rtrim($argv[2] ?? '', '/\\');

if (!is_dir($baseline) || !is_dir($live)) {
    fwrite(STDERR, "usage: php verify_sweep.php <baseline_dir> <live_dir>\n");
    exit(2);
}

/** Does this file call the terminology helpers at all? */
function isSwept(string $src): bool
{
    return (bool) preg_match('/@terms?\(|\bterms?\s*\(\s*[\'"](?:class|section|subject)[\'"]/', $src);
}

/** The flag-off value of every terminology call form the sweep uses. */
function reverseSubstitute(string $src): string
{
    $english = ['class' => 'Class', 'section' => 'Section', 'subject' => 'Subject'];
    $plurals = ['Class' => 'Classes', 'Section' => 'Sections', 'Subject' => 'Subjects'];
    $s = SENTINEL;

    foreach ($english as $key => $singular) {
        $plural = $plurals[$singular];
        $q = "['\"]" . $key . "['\"]";

        // ECHO FORMS — these sit in HTML/JS text, reverse to the bare word with
        // no quotes, and cannot create a concatenation.
        $echoRules = [
            "/\{\{\s*terms\(\s*{$q}\s*,\s*lower:\s*true\s*\)\s*\}\}/" => mb_strtolower($plural),
            "/\{\{\s*term\(\s*{$q}\s*,\s*plural:\s*true\s*,\s*lower:\s*true\s*\)\s*\}\}/" => mb_strtolower($plural),
            "/\{\{\s*term\(\s*{$q}\s*,\s*lower:\s*true\s*\)\s*\}\}/"  => mb_strtolower($singular),
            "/\{\{\s*terms\(\s*{$q}\s*\)\s*\}\}/" => $plural,
            "/\{\{\s*term\(\s*{$q}\s*,\s*plural:\s*true\s*\)\s*\}\}/" => $plural,
            "/@terms\(\s*{$q}\s*\)/" => $plural,
            "/\{\{\s*term\(\s*{$q}\s*\)\s*\}\}/" => $singular,
            "/@term\(\s*{$q}\s*\)/" => $singular,
        ];
        foreach ($echoRules as $pattern => $replacement) {
            $src = preg_replace($pattern, $replacement, $src);
        }

        // BARE EXPRESSION FORMS — a PHP expression in a directive argument or a
        // controller string, e.g. @section('title', terms('class')) or
        // ->with('success', term('class') . ' created.'). In the ORIGINAL these
        // were quoted literals, so they reverse to a SENTINEL that the collapse
        // pass below turns back into one.
        $exprRules = [
            "/\bterms\(\s*{$q}\s*,\s*lower:\s*true\s*\)/" => $s . mb_strtolower($plural) . $s,
            "/\bterm\(\s*{$q}\s*,\s*plural:\s*true\s*,\s*lower:\s*true\s*\)/" => $s . mb_strtolower($plural) . $s,
            "/\bterm\(\s*{$q}\s*,\s*lower:\s*true\s*\)/"  => $s . mb_strtolower($singular) . $s,
            "/\bterms\(\s*{$q}\s*\)/" => $s . $plural . $s,
            "/\bterm\(\s*{$q}\s*,\s*plural:\s*true\s*\)/" => $s . $plural . $s,
            "/\bterm\(\s*{$q}\s*\)/"  => $s . $singular . $s,
        ];
        foreach ($exprRules as $pattern => $replacement) {
            $src = preg_replace($pattern, $replacement, $src);
        }
    }

    // COLLAPSE — only concatenation involving a sentinel, i.e. only what this
    // script itself created. Unrelated concatenation never matches.
    $previous = null;
    while ($previous !== $src) {
        $previous = $src;
        // 'literal' . <sentinel>  ->  <sentinel with the literal prepended>
        $src = preg_replace(
            "/'([^'\\\\]*)'\s*\.\s*" . SENTINEL . "([^" . SENTINEL . "]*)" . SENTINEL . "/",
            SENTINEL . '$1$2' . SENTINEL,
            $src
        ) ?? $src;
        // <sentinel> . 'literal'  ->  <sentinel with the literal appended>
        $src = preg_replace(
            "/" . SENTINEL . "([^" . SENTINEL . "]*)" . SENTINEL . "\s*\.\s*'([^'\\\\]*)'/",
            SENTINEL . '$1$2' . SENTINEL,
            $src
        ) ?? $src;
        // <sentinel> . <sentinel>  ->  one sentinel.
        // Needed for a phrase with TWO governed nouns, e.g.
        //   'Assign ' . terms('subject') . ' to ' . terms('class')
        // which reduces to <sentinel>Assign Subjects to </sentinel> . <sentinel>Classes</sentinel>
        // — two sentinels meeting, with no literal between them to trigger the
        // rules above.
        $src = preg_replace(
            "/" . SENTINEL . "([^" . SENTINEL . "]*)" . SENTINEL . "\s*\.\s*" . SENTINEL . "([^" . SENTINEL . "]*)" . SENTINEL . "/",
            SENTINEL . '$1$2' . SENTINEL,
            $src
        ) ?? $src;
    }

    // Any sentinel left standing was a lone expression -> a quoted literal.
    return preg_replace(
        "/" . SENTINEL . "([^" . SENTINEL . "]*)" . SENTINEL . "/",
        "'$1'",
        $src
    ) ?? $src;
}

$rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($live));
$checked = $clean = $untouched = 0;
$problems = [];

foreach ($rii as $f) {
    if (!$f->isFile()) {
        continue;
    }
    $name = $f->getFilename();
    if (substr($name, -10) !== '.blade.php' && substr($name, -4) !== '.php') {
        continue;
    }

    $livePath = str_replace('\\', '/', $f->getPathname());
    $rel      = ltrim(substr($livePath, strlen($live)), '/');
    $basePath = $baseline . '/' . $rel;

    if (!is_file($basePath)) {
        $problems[] = [$rel, ['    NEW FILE — not in baseline']];
        continue;
    }

    $checked++;
    $original = file_get_contents($basePath);
    $current  = file_get_contents($livePath);

    // A file with no terminology call must be byte-identical, full stop.
    // Running the reversal over it would only risk a false positive.
    if (!isSwept($current)) {
        if ($current === $original) {
            $clean++;
            $untouched++;
            continue;
        }
        $problems[] = [$rel, ['    CHANGED but contains no terminology call — unintended edit?']];
        continue;
    }

    $reversed = reverseSubstitute($current);

    if ($reversed === $original) {
        $clean++;
        continue;
    }

    $a = explode("\n", $original);
    $b = explode("\n", $reversed);
    $lines = [];
    $max = max(count($a), count($b));
    for ($i = 0; $i < $max; $i++) {
        $x = $a[$i] ?? '<missing>';
        $y = $b[$i] ?? '<missing>';
        if ($x !== $y) {
            $lines[] = sprintf("    line %d\n      original: %s\n      reversed: %s", $i + 1, trim($x), trim($y));
        }
    }
    $problems[] = [$rel, $lines];
}

echo "\n=== SWEEP EQUIVALENCE PROOF ===\n";
echo "files checked  : {$checked}\n";
echo "byte-identical : {$clean}   (untouched: {$untouched}, swept: " . ($clean - $untouched) . ")\n";

if ($problems === []) {
    echo "\n*** PASS — every swept file reverse-substitutes to the original.\n";
    echo "    With the flag off, rendered output is unchanged BY CONSTRUCTION.\n";
    exit(0);
}

echo "\n*** FAIL — " . count($problems) . " file(s) differ:\n";
foreach ($problems as [$rel, $lines]) {
    echo "\n  {$rel}\n";
    foreach (array_slice($lines, 0, 8) as $l) {
        echo $l . "\n";
    }
    if (count($lines) > 8) {
        echo "    ... and " . (count($lines) - 8) . " more\n";
    }
}
exit(1);
