<?php

namespace App\Http\Controllers\School\Asset;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Services\Asset\AssetTagService;
use Illuminate\Http\Request;

class AssetTagController extends Controller
{
    public function __construct(private readonly AssetTagService $tags)
    {
    }

    /** Single printable asset tag (QR + barcode). */
    public function show(Asset $asset)
    {
        $labels = [$this->buildLabel($asset)];

        return view('school.asset.assets.tags-print', [
            'labels' => $labels,
            'single' => true,
        ]);
    }

    /** A4 sheet of tags for a selection of assets (?ids=1,2 or ?category=ID). */
    public function printSheet(Request $request)
    {
        $query = Asset::query();

        if ($request->filled('ids')) {
            $ids = array_filter(array_map('intval', explode(',', (string) $request->ids)));
            $query->whereIn('id', $ids);
        } elseif ($request->filled('category')) {
            $query->where('asset_category_id', (int) $request->category);
        }

        // Cap to a sane number of labels per sheet request.
        $assets = $query->orderBy('asset_tag')->limit(200)->get();

        $labels = $assets->map(fn (Asset $a) => $this->buildLabel($a))->all();

        return view('school.asset.assets.tags-print', [
            'labels' => $labels,
            'single' => false,
        ]);
    }

    private function buildLabel(Asset $asset): array
    {
        return [
            'name'    => $asset->name,
            'tag'     => $asset->asset_tag,
            'qr'      => $this->tags->qrSvg($asset->asset_tag, 120),
            'barcode' => $this->tags->barcodePng($asset->asset_tag),
        ];
    }
}
