<?php

namespace Tests\Unit\Helpers\Koperasi\Report;

use App\Helpers\Koperasi\Report\ShuReport;
use App\Models\MstAnggota;
use App\Models\TrsShu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class ShuReportTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test generate report with no filters
     */
    public function test_generate_report_no_filters(): void
    {
        $anggota1 = MstAnggota::factory()->create();
        $anggota2 = MstAnggota::factory()->create();
        $anggota3 = MstAnggota::factory()->create();
        
        // Buat dengan NIK yang berbeda untuk menghindari unique constraint violation
        TrsShu::factory()->create([
            'nik' => $anggota1->nik,
            'periode' => '2025',
        ]);
        TrsShu::factory()->create([
            'nik' => $anggota2->nik,
            'periode' => '2025',
        ]);
        TrsShu::factory()->create([
            'nik' => $anggota3->nik,
            'periode' => '2025',
        ]);

        $request = new Request;
        $result = ShuReport::generate($request);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('data', $result);
        $this->assertArrayHasKey('summary', $result);
        $this->assertArrayHasKey('filters', $result);
    }

    /**
     * Test generate report with tahun filter
     */
    public function test_generate_report_with_tahun_filter(): void
    {
        $anggota = MstAnggota::factory()->create();
        TrsShu::factory()->create([
            'nik' => $anggota->nik,
            'periode' => '2025',
        ]);

        $request = new Request([
            'tahun' => '2025',
        ]);

        $result = ShuReport::generate($request);

        $this->assertIsArray($result);
        $this->assertEquals('2025', $result['filters']['tahun']);
    }

    /**
     * Test generate report with min/max SHU filter
     */
    public function test_generate_report_with_min_max_filter(): void
    {
        $anggota1 = MstAnggota::factory()->create();
        $anggota2 = MstAnggota::factory()->create();
        
        // Buat dengan NIK dan periode yang berbeda untuk menghindari unique constraint violation
        TrsShu::factory()->create([
            'nik' => $anggota1->nik,
            'periode' => '2025',
            'total_shu' => 100000,
        ]);
        TrsShu::factory()->create([
            'nik' => $anggota2->nik,
            'periode' => '2025',
            'total_shu' => 50000,
        ]);

        $request = new Request([
            'min_shu' => 75000,
            'max_shu' => 150000,
        ]);

        $result = ShuReport::generate($request);

        $this->assertIsArray($result);
        foreach ($result['data'] as $item) {
            $this->assertGreaterThanOrEqual(75000, $item['total_shu']);
            $this->assertLessThanOrEqual(150000, $item['total_shu']);
        }
    }

    /**
     * Test report includes summary
     */
    public function test_report_includes_summary(): void
    {
        $anggota1 = MstAnggota::factory()->create();
        $anggota2 = MstAnggota::factory()->create();
        
        // Buat dengan NIK yang berbeda untuk menghindari unique constraint violation
        TrsShu::factory()->create([
            'nik' => $anggota1->nik,
            'periode' => '2025',
            'simpanan_total' => 1000000,
            'bunga_total' => 500000,
            'total_shu' => 75000,
        ]);
        TrsShu::factory()->create([
            'nik' => $anggota2->nik,
            'periode' => '2025',
            'simpanan_total' => 1000000,
            'bunga_total' => 500000,
            'total_shu' => 75000,
        ]);

        $request = new Request;
        $result = ShuReport::generate($request);

        $this->assertArrayHasKey('summary', $result);
        $this->assertArrayHasKey('total_records', $result['summary']);
        $this->assertArrayHasKey('total_shu', $result['summary']);
    }
}

