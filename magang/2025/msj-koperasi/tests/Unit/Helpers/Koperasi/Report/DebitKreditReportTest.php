<?php

namespace Tests\Unit\Helpers\Koperasi\Report;

use App\Helpers\Koperasi\Report\DebitKreditReport;
use App\Models\TrsDebitKredit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class DebitKreditReportTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test generate report with no filters
     */
    public function test_generate_report_no_filters(): void
    {
        TrsDebitKredit::factory()->count(3)->create([
            'type' => 'debit',
        ]);
        TrsDebitKredit::factory()->count(2)->create([
            'type' => 'kredit',
        ]);

        $request = new Request;
        $result = DebitKreditReport::generate($request);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('data', $result);
        $this->assertArrayHasKey('summary', $result);
        $this->assertArrayHasKey('filters', $result);
        $this->assertGreaterThanOrEqual(5, count($result['data']));
    }

    /**
     * Test generate report with type filter
     */
    public function test_generate_report_with_type_filter(): void
    {
        TrsDebitKredit::factory()->create([
            'type' => 'debit',
            'nominal' => 1000000,
        ]);
        TrsDebitKredit::factory()->create([
            'type' => 'kredit',
            'nominal' => 500000,
        ]);

        $request = new Request([
            'type' => 'debit',
        ]);

        $result = DebitKreditReport::generate($request);

        $this->assertIsArray($result);
        $this->assertEquals('debit', $result['filters']['type']);
        foreach ($result['data'] as $item) {
            $this->assertEquals('debit', $item['type']);
        }
    }

    /**
     * Test generate report with bulan and tahun filter
     */
    public function test_generate_report_with_periode_filter(): void
    {
        TrsDebitKredit::factory()->create([
            'tanggal' => '2025-01-15',
            'type' => 'debit',
        ]);

        $request = new Request([
            'bulan' => '01',
            'tahun' => '2025',
        ]);

        $result = DebitKreditReport::generate($request);

        $this->assertIsArray($result);
        $this->assertEquals('01', $result['filters']['bulan']);
        $this->assertEquals('2025', $result['filters']['tahun']);
    }

    /**
     * Test report includes summary with totals
     */
    public function test_report_includes_summary_with_totals(): void
    {
        TrsDebitKredit::factory()->count(2)->create([
            'type' => 'debit',
            'nominal' => 1000000,
        ]);
        TrsDebitKredit::factory()->count(2)->create([
            'type' => 'kredit',
            'nominal' => 500000,
        ]);

        $request = new Request;
        $result = DebitKreditReport::generate($request);

        $this->assertArrayHasKey('summary', $result);
        $this->assertArrayHasKey('total_records', $result['summary']);
        $this->assertArrayHasKey('total_debit', $result['summary']);
        $this->assertArrayHasKey('total_kredit', $result['summary']);
        $this->assertEquals(2000000, $result['summary']['total_debit']);
        $this->assertEquals(1000000, $result['summary']['total_kredit']);
    }
}

