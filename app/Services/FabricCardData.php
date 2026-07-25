<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Per-student substitution into a Fabric.js template JSON (Strategy B of the
 * card-designer plan, docs/certificate-id-card-overhaul-plan.md §5).
 *
 * The designer stores objects with `data.placeholder` markers:
 *  - text objects contain the literal "[tag]" in their `text`
 *  - image placeholder objects keep the local stand-in URL in `src`
 *    (".../placeholder-avatar.svg#student_photo_url")
 *
 * substitute() clones the template JSON per student: `[tag]`s in any text are
 * replaced via strtr and placeholder images get their real src (base64 photo
 * data URI, QR/barcode URL, …). The result is rendered client-side by
 * fabric.js inside the preview page / Browsershot, so text re-fits per student.
 */
class FabricCardData
{
    /** Shown when a student has no value for an image placeholder (e.g. no photo). */
    public const TRANSPARENT_PIXEL = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    /**
     * Build one student's card JSON from the template JSON + placeholder map.
     *
     * @param  string|null           $templateJson certificates.content_json
     * @param  array<string, string> $map          '[tag]' => value (same map as the HTML str_replace pipeline)
     * @return array|null            Decoded, substituted fabric JSON — or null when the template JSON is unusable.
     */
    public static function substitute(?string $templateJson, array $map): ?array
    {
        if (!$templateJson) {
            return null;
        }

        $data = json_decode($templateJson, true);
        if (!is_array($data) || !isset($data['objects']) || !is_array($data['objects'])) {
            return null;
        }

        $data['objects'] = self::walk($data['objects'], $map);

        return $data;
    }

    /**
     * Apply a callback to every image `src` in a substituted card JSON
     * (used to inline http URLs as base64 before handing the page to Browsershot).
     */
    public static function mapSrcs(array $doc, callable $fn): array
    {
        if (isset($doc['objects']) && is_array($doc['objects'])) {
            $doc['objects'] = self::walkSrcs($doc['objects'], $fn);
        }

        return $doc;
    }

    private static function walk(array $objects, array $map): array
    {
        foreach ($objects as &$obj) {
            if (!is_array($obj)) {
                continue;
            }

            $isImage = isset($obj['type']) && strtolower((string) $obj['type']) === 'image';

            if ($isImage && !empty($obj['data']['placeholder'])) {
                $tag = '[' . $obj['data']['placeholder'] . ']';
                if (array_key_exists($tag, $map)) {
                    $obj['src'] = $map[$tag] !== '' ? $map[$tag] : self::TRANSPARENT_PIXEL;
                }
            } elseif (isset($obj['src']) && is_string($obj['src'])) {
                $obj['src'] = strtr($obj['src'], $map);
            }

            if (isset($obj['text']) && is_string($obj['text'])) {
                $obj['text'] = strtr($obj['text'], $map);
            }

            if (isset($obj['objects']) && is_array($obj['objects'])) {
                $obj['objects'] = self::walk($obj['objects'], $map);
            }
        }

        return $objects;
    }

    private static function walkSrcs(array $objects, callable $fn): array
    {
        foreach ($objects as &$obj) {
            if (!is_array($obj)) {
                continue;
            }
            if (isset($obj['src']) && is_string($obj['src'])) {
                $obj['src'] = $fn($obj['src']);
            }
            if (isset($obj['objects']) && is_array($obj['objects'])) {
                $obj['objects'] = self::walkSrcs($obj['objects'], $fn);
            }
        }

        return $objects;
    }
}
