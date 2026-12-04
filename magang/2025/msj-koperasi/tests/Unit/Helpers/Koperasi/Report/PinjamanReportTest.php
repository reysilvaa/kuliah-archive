<?php

namespace Tests\Unit\Helpers\Koperasi\Report;

use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Helpers\Koperasi\Report\PinjamanReport;
use App\Models\MstAnggota;
use App\Models\TrsPinjaman;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class PinjamanReportTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test generate report with no filters
     */
    public function test_generate_report_no_filters(): void
    {
        // Create test data
        $anggota = MstAnggota::factory()->create();
        TrsPinjaman::factory()->count(3)->create([
            'nik' => $anggota->nik,
            'status_approval' => KoperasiConstants::STATUS_APPROVED,
        ]);

        $request = new Request;
        $result = PinjamanReport::generate($request);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('data', $result);
        $this->assertArrayHasKey('summary', $result);
        $this->assertArrayHasKey('filters', $result);
        $this->assertGreaterThanOrEqual(3, count($result['data']));
    }

    /**
     * Test generate report with bulan filter
     */
    public function test_generate_report_with_bulan_filter(): void
    {
        $anggota = MstAnggota::factory()->create();
        TrsPinjaman::factory()->create([
            'nik' => $anggota->nik,
            'periode_pencairan' => '012025',
            'status_approval' => KoperasiConstants::STATUS_APPROVED,
        ]);

        $request = new Request([
            'bulan' => '01',
            'tahun' => '2025',
        ]);

        $result = PinjamanReport::generate($request);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('filters', $result);
        $this->assertEquals('01', $result['filters']['bulan']);
        $this->assertEquals('2025', $result['filters']['tahun']);
    }

    /**
     * Test generate report with status filter
     */
    public function test_generate_report_with_status_filter(): void
    {
        $anggota = MstAnggota::factory()->create();
        TrsPinjaman::factory()->create([
            'nik' => $anggota->nik,
            'status_approval' => KoperasiConstants::STATUS_APPROVED,
        ]);
        TrsPinjaman::factory()->create([
            'nik' => $anggota->nik,
            'status_approval' => KoperasiConstants::STATUS_REJECTED,
        ]);

        $request = new Request([
            'status_approval' => KoperasiConstants::STATUS_APPROVED,
        ]);

        $result = PinjamanReport::generate($request);

        $this->assertIsArray($result);
        foreach ($result['data'] as $item) {
            $this->assertEquals(KoperasiConstants::STATUS_APPROVED, $item['status_approval']);
        }
    }

    /**
     * Test report includes summary data
     */
    public function test_report_includes_summary(): void
    {
        $anggota = MstAnggota::factory()->create();
        TrsPinjaman::factory()->count(2)->create([
            'nik' => $anggota->nik,
            'nominal_pinjaman' => 10000000,
            'bunga_pinjaman' => 500000,
            'total_pinjaman' => 10500000,
            'status_approval' => KoperasiConstants::STATUS_APPROVED,
        ]);

        $request = new Request;
        $result = PinjamanReport::generate($request);

        $this->assertArrayHasKey('summary', $result);
        $this->assertArrayHasKey('total_records', $result['summary']);
        $this->assertArrayHasKey('total_nominal', $result['summary']);
        $this->assertArrayHasKey('approved_count', $result['summary']);
        $this->assertArrayHasKey('rejected_count', $result['summary']);
    }
}

