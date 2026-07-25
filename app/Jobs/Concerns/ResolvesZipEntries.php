<?php

declare(strict_types=1);

namespace App\Jobs\Concerns;

use RuntimeException;
use ZipArchive;

/**
 * Shared ZIP entry lookup for the four bulk imports — staff photos, staff
 * documents, student photos and student documents.
 *
 * All of them let the admin lay the archive out as one folder per person,
 * which is the layout the sample README recommends:
 *
 *     document_mapping.csv
 *     STF-001/aadhaar.pdf
 *     STF-002/aadhaar.pdf
 *
 * The original index was keyed on the BASENAME alone and kept the first entry
 * it saw, so every `aadhaar.pdf` row resolved to STF-001's file — silently
 * attaching one person's ID document to everyone else, with no error and a
 * full success count. Lookup is therefore path-aware: an exact path from the
 * CSV always wins, and a bare filename is only accepted when exactly one file
 * in the archive carries it. An ambiguous name is a hard error telling the
 * admin to qualify it, never a silent guess at the wrong person's file.
 */
trait ResolvesZipEntries
{
    /**
     * Index every real file in the archive by full path and by basename.
     *
     * A basename shared by several entries maps to `false` — recorded as
     * ambiguous rather than resolved to an arbitrary one.
     *
     * @return array{paths: array<string, int>, basenames: array<string, int|false>}
     */
    private function buildZipFileIndex(ZipArchive $zip): array
    {
        $paths = [];
        $basenames = [];

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);

            if ($name === false || $this->isIgnoredZipEntry($name)) {
                continue;
            }

            $paths[$this->normalizeZipPath($name)] = $i;

            $basename = strtolower(basename($name));
            $basenames[$basename] = array_key_exists($basename, $basenames)
                ? false          // seen more than once → ambiguous
                : $i;
        }

        return ['paths' => $paths, 'basenames' => $basenames];
    }

    /**
     * Resolve a CSV `file_name` to a ZIP entry index.
     *
     * @param  array{paths: array<string, int>, basenames: array<string, int|false>}  $index
     *
     * @throws RuntimeException when the file is missing or the name is ambiguous.
     */
    private function locateZipEntry(array $index, string $fileName, string $label = 'File'): int
    {
        // 1. Exact path as written in the CSV (e.g. "STF-001/aadhaar.pdf").
        $normalized = $this->normalizeZipPath($fileName);
        if (isset($index['paths'][$normalized])) {
            return $index['paths'][$normalized];
        }

        // 2. Path match ignoring a wrapper folder, so a ZIP that unpacks into
        //    "staff_docs/STF-001/aadhaar.pdf" still matches "STF-001/aadhaar.pdf".
        if (str_contains($normalized, '/')) {
            $suffixMatches = [];
            foreach ($index['paths'] as $path => $entryIndex) {
                if (str_ends_with($path, '/' . $normalized)) {
                    $suffixMatches[] = $entryIndex;
                }
            }
            if (count($suffixMatches) === 1) {
                return $suffixMatches[0];
            }
            if (count($suffixMatches) > 1) {
                throw new RuntimeException(
                    "{$label} '{$fileName}' matches more than one file in the ZIP archive. "
                    . 'Use the full path as it appears inside the ZIP.'
                );
            }
        }

        // 3. Bare filename — only safe when exactly one file carries it.
        $basename = strtolower(basename($fileName));

        if (!array_key_exists($basename, $index['basenames'])) {
            throw new RuntimeException("{$label} '{$fileName}' not found inside the ZIP archive.");
        }

        if ($index['basenames'][$basename] === false) {
            throw new RuntimeException(
                "{$label} '{$fileName}' is ambiguous — several files in the ZIP are named "
                . "'{$basename}'. Qualify it with its folder (e.g. \"STF-001/{$basename}\") "
                . 'so the correct file is attached.'
            );
        }

        return $index['basenames'][$basename];
    }

    /**
     * Directories, macOS resource-fork junk (`__MACOSX/`, `._name`) and other
     * dotfiles that zip tools add but that no mapping row ever refers to.
     */
    private function isIgnoredZipEntry(string $name): bool
    {
        if (str_ends_with($name, '/')) {
            return true;
        }

        $normalized = str_replace('\\', '/', $name);

        if (str_starts_with($normalized, '__MACOSX/') || str_contains($normalized, '/__MACOSX/')) {
            return true;
        }

        return str_starts_with(basename($normalized), '.');
    }

    /** Lower-cased, forward-slashed, un-anchored path for case-insensitive comparison. */
    private function normalizeZipPath(string $path): string
    {
        $path = str_replace('\\', '/', trim($path));
        $path = preg_replace('#^\./#', '', $path) ?? $path;

        return strtolower(trim($path, '/'));
    }
}
