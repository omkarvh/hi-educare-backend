<?php

namespace Tests\Feature\Asset;

use App\Http\Controllers\School\Asset\AssetReportsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class AssetReportsTest extends AssetTestCase
{
    private const REPORTS = ['register', 'depreciation', 'custody', 'maintenance', 'warranty', 'disposals', 'movements'];

    private function controller(): AssetReportsController
    {
        return app(AssetReportsController::class);
    }

    public function test_every_report_renders_a_table_view(): void
    {
        $this->makeAsset(['warranty_expiry_date' => now()->addDays(10)->toDateString()]);

        foreach (self::REPORTS as $key) {
            $view = $this->controller()->show($key);
            $this->assertSame('school.asset.reports.table', $view->name(), "view for {$key}");
            $data = $view->getData();
            $this->assertArrayHasKey('rows', $data);
            $this->assertArrayHasKey('headings', $data);
            $this->assertNotEmpty($data['headings'], "headings for {$key}");
        }
    }

    public function test_register_report_contains_created_asset(): void
    {
        $asset = $this->makeAsset(['name' => 'ReportMe ' . uniqid()]);

        $rows = $this->controller()->show('register')->getData()['rows'];
        $tags = collect($rows)->map(fn ($r) => $r[0])->all();

        $this->assertContains($asset->asset_tag, $tags);
    }

    public function test_csv_export_streams_with_bom_and_headings(): void
    {
        $this->makeAsset();

        $response = $this->controller()->excel('register');
        ob_start();
        $response->sendContent();
        $csv = ob_get_clean();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);     // UTF-8 BOM
        $this->assertStringContainsString('Tag', $csv);          // heading row
        $this->assertSame('text/csv; charset=UTF-8', $response->headers->get('Content-Type'));
    }

    public function test_pdf_export_returns_pdf_bytes(): void
    {
        $this->makeAsset();

        $content = $this->controller()->pdf('register')->getContent();
        $this->assertStringStartsWith('%PDF', $content);
    }

    public function test_unknown_report_404s(): void
    {
        $this->expectException(NotFoundHttpException::class);
        $this->controller()->show('does-not-exist');
    }
}
