<?php

namespace Tests\Unit\Helpers\Koperasi\Export;

use App\Helpers\Koperasi\Export\TableExporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TableExporterTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test exportToPDF creates PDF
     */
    public function test_export_to_pdf_creates_pdf(): void
    {
        $exporter = new TableExporter;

        $data = [
            (object) ['name' => 'Item 1', 'value' => 100],
            (object) ['name' => 'Item 2', 'value' => 200],
        ];

        $headers = [
            (object) ['field' => 'name', 'alias' => 'Name', 'type' => 'string'],
            (object) ['field' => 'value', 'alias' => 'Value', 'type' => 'number'],
        ];
        $title = 'Test Report';

        $pdf = $exporter->exportToPDF($headers, $data, $title);

        $this->assertNotNull($pdf);
        $this->assertInstanceOf(\Illuminate\Http\Response::class, $pdf);
    }

    /**
     * Test exportToExcel creates Excel
     */
    public function test_export_to_excel_creates_excel(): void
    {
        $exporter = new TableExporter;

        $data = [
            (object) ['name' => 'Item 1', 'value' => 100],
            (object) ['name' => 'Item 2', 'value' => 200],
        ];

        $headers = [
            (object) ['field' => 'name', 'alias' => 'Name', 'type' => 'string'],
            (object) ['field' => 'value', 'alias' => 'Value', 'type' => 'number'],
        ];
        $title = 'Test Report';

        $excel = $exporter->exportToExcel($headers, $data, $title);

        $this->assertNotNull($excel);
        $this->assertInstanceOf(\Symfony\Component\HttpFoundation\StreamedResponse::class, $excel);
    }

    /**
     * Test generatePrintView creates HTML
     */
    public function test_generate_print_view_creates_html(): void
    {
        $exporter = new TableExporter;

        $data = [
            (object) ['name' => 'Item 1', 'value' => 100],
            (object) ['name' => 'Item 2', 'value' => 200],
        ];

        $headers = [
            (object) ['field' => 'name', 'alias' => 'Name', 'type' => 'string'],
            (object) ['field' => 'value', 'alias' => 'Value', 'type' => 'number'],
        ];
        $title = 'Test Report';

        $html = $exporter->generatePrintView($headers, $data, $title);

        $this->assertStringContainsString($title, $html);
        $this->assertStringContainsString('Item 1', $html);
        $this->assertStringContainsString('<table', $html);
    }

    /**
     * Test export handles empty data
     */
    public function test_export_handles_empty_data(): void
    {
        $exporter = new TableExporter;

        $data = [];
        $headers = [
            (object) ['field' => 'name', 'alias' => 'Name', 'type' => 'string'],
            (object) ['field' => 'value', 'alias' => 'Value', 'type' => 'number'],
        ];
        $title = 'Empty Report';

        $html = $exporter->generatePrintView($headers, $data, $title);

        $this->assertStringContainsString($title, $html);
        $this->assertStringContainsString('Name', $html);
    }
}
