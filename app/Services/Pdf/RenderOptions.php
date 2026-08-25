<?php

namespace App\Services\Pdf;

/**
 * Engine-neutral render options.
 *
 * Every knob any of the 10 former Browsershot call sites actually used, in units
 * the CALLERS think in (millimetres, degrees of "A4"), not the units Chrome wants
 * (inches). The conversion lives here so no driver and no controller has to
 * remember it — CDP Page.printToPDF takes inches and performs no conversion of
 * its own.
 */
final class RenderOptions
{
    /**
     * Paper sizes as [width_mm, height_mm] in PORTRAIT orientation.
     *
     * Superset of CardImpositionService::PAPERS — the four names shared with it
     * (a3, a4, letter, legal) MUST keep identical dimensions, or an imposed sheet
     * would be laid out on one paper size and printed on another.
     */
    public const PAPERS_MM = [
        'a3'      => [297.0, 420.0],
        'a4'      => [210.0, 297.0],
        'a5'      => [148.0, 210.0],
        'a6'      => [105.0, 148.0],
        'letter'  => [215.9, 279.4],
        'legal'   => [215.9, 355.6],
        'tabloid' => [279.4, 431.8],
    ];

    private const MM_PER_INCH = 25.4;

    public string $format = 'a4';

    public bool $landscape = false;

    /** [top, right, bottom, left] in MILLIMETRES. */
    public array $margins = [5.0, 5.0, 5.0, 5.0];

    public float $scale = 1.0;

    public bool $showBackground = true;

    /** Seconds. */
    public int $timeout = 60;

    /** When true the $html argument is a path to an .html file, not markup. */
    public bool $htmlIsFilePath = false;

    /** Wait until this selector exists before capturing. Preferred over waitForFunction. */
    public ?string $waitForSelector = null;

    /** Wait until this JS expression is truthy. Polled — see ChromeDriver. */
    public ?string $waitForFunction = null;

    // ── Screenshot-only ──────────────────────────────────────────────────────

    /** Clip the screenshot to this element (Browsershot's select()). */
    public ?string $selector = null;

    /** Screenshot resolution multiplier (Browsershot's deviceScaleFactor()). */
    public float $deviceScaleFactor = 1.0;

    /** [width, height] CSS px. */
    public ?array $viewport = null;

    public string $imageType = 'png';

    public static function fromArray(array $o): self
    {
        $r = new self();

        if (isset($o['format'])) {
            $r->format = strtolower((string) $o['format']);
        }
        if (isset($o['landscape'])) {
            $r->landscape = (bool) $o['landscape'];
        }
        if (isset($o['margins'])) {
            $r->margins = self::normaliseMargins($o['margins']);
        }
        if (isset($o['scale'])) {
            $r->scale = (float) $o['scale'];
        }
        if (isset($o['showBackground'])) {
            $r->showBackground = (bool) $o['showBackground'];
        }
        if (isset($o['timeout'])) {
            $r->timeout = max(1, (int) $o['timeout']);
        }
        if (isset($o['htmlIsFilePath'])) {
            $r->htmlIsFilePath = (bool) $o['htmlIsFilePath'];
        }
        if (isset($o['waitForSelector'])) {
            $r->waitForSelector = (string) $o['waitForSelector'];
        }
        if (isset($o['waitForFunction'])) {
            $r->waitForFunction = (string) $o['waitForFunction'];
        }
        if (isset($o['selector'])) {
            $r->selector = (string) $o['selector'];
        }
        if (isset($o['deviceScaleFactor'])) {
            $r->deviceScaleFactor = (float) $o['deviceScaleFactor'];
        }
        if (isset($o['viewport'])) {
            $r->viewport = [(int) $o['viewport'][0], (int) $o['viewport'][1]];
        }
        if (isset($o['imageType'])) {
            $r->imageType = strtolower((string) $o['imageType']);
        }

        return $r;
    }

    /** Accepts 8, [8, 8], or [top, right, bottom, left] — all in mm. */
    private static function normaliseMargins($m): array
    {
        if (is_numeric($m)) {
            return array_fill(0, 4, (float) $m);
        }

        $m = array_values((array) $m);

        return match (count($m)) {
            0       => [0.0, 0.0, 0.0, 0.0],
            1       => array_fill(0, 4, (float) $m[0]),
            2       => [(float) $m[0], (float) $m[1], (float) $m[0], (float) $m[1]],
            3       => [(float) $m[0], (float) $m[1], (float) $m[2], (float) $m[1]],
            default => [(float) $m[0], (float) $m[1], (float) $m[2], (float) $m[3]],
        };
    }

    /**
     * Paper size in INCHES, always portrait — Chrome applies `landscape` itself
     * rather than expecting pre-swapped dimensions.
     *
     * @return array{0: float, 1: float} [width, height]
     */
    public function paperInches(): array
    {
        [$w, $h] = self::PAPERS_MM[$this->format] ?? self::PAPERS_MM['a4'];

        return [$w / self::MM_PER_INCH, $h / self::MM_PER_INCH];
    }

    /**
     * @return array{0: float, 1: float, 2: float, 3: float} [top, right, bottom, left] in inches
     */
    public function marginsInches(): array
    {
        return array_map(fn ($mm) => $mm / self::MM_PER_INCH, $this->margins);
    }

    public function timeoutMs(): int
    {
        return $this->timeout * 1000;
    }
}
