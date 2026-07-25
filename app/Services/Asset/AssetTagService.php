<?php

namespace App\Services\Asset;

use App\Models\Asset;
use Milon\Barcode\DNS1D;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

/**
 * Generates asset tags and renders their QR / barcode representations.
 *
 * Wraps milon/barcode (Code128) + simple-qrcode so the rest of the module never
 * touches those libraries directly.
 */
class AssetTagService
{
    /**
     * Build a unique, tenant-safe tag for an asset that has no manual tag.
     * Format: {PREFIX}-{zero-padded id}, e.g. AST-00001. Falls back to an
     * id+suffix variant in the (extremely unlikely) event of a collision.
     */
    public function generate(Asset $asset): string
    {
        $prefix  = strtoupper((string) config('asset.tag_prefix', 'AST'));
        $padding = (int) config('asset.tag_padding', 5);

        $base = $prefix . '-' . str_pad((string) $asset->id, $padding, '0', STR_PAD_LEFT);

        $tag     = $base;
        $attempt = 0;
        // Uniqueness is per school (the global SchoolScope already filters here).
        while (Asset::where('asset_tag', $tag)->where('id', '!=', $asset->id)->exists()) {
            $tag = $base . '-' . (++$attempt);
        }

        return $tag;
    }

    /** Inline SVG QR code for the given payload (defaults to the asset tag). */
    public function qrSvg(string $payload, int $size = 150): string
    {
        return (string) QrCode::format('svg')->size($size)->margin(0)->generate($payload);
    }

    /** Base64 PNG data-URI Code128 barcode for the given payload. */
    public function barcodePng(string $payload, int $width = 2, int $height = 40): string
    {
        $generator = new DNS1D();

        return 'data:image/png;base64,' . $generator->getBarcodePNG($payload, 'C128', $width, $height);
    }
}
