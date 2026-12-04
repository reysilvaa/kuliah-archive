<?php

namespace Tests\Unit\Helpers\Koperasi\Report;

use App\Helpers\Koperasi\Report\PotonganReport;
use App\Models\MstAnggota;
use App\Models\TrsPotongan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class PotonganReportTest extends TestCase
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
        TrsPotongan::factory()->create([
            'nik' => $anggota1->nik,
            'periode' => '012025',
        ]);
        TrsPotongan::factory()->create([
            'nik' => $anggota2->nik,
            'periode' => '012025',
        ]);
        TrsPotongan::factory()->create([
            'nik' => $anggota3->nik,
            'periode' => '012025',
        ]);

        $request = new Request;
        $result = PotonganReport::generate($request);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('data', $result);
        $this->assertArrayHasKey('summary', $result);
        $this->assertArrayHasKey('filters', $result);
    }

    /**
     * Test generate report with bulan and tahun filter
     */
    public function test_generate_report_with_periode_filter(): void
    {
        $anggota = MstAnggota::factory()->create();
        TrsPotongan::factory()->create([
            'nik' => $anggota->nik,
            'periode' => '012025',
        ]);

        $request = new Request([
            'bulan' => '01',
            'tahun' => '2025',
        ]);

        $result = PotonganReport::generate($request);

        $this->assertIsArray($result);
        $this->assertEquals('01', $result['filters']['bulan']);
        $this->assertEquals('2025', $result['filters']['tahun']);
    }

    /**
     * Test generate report with jenis filter
     */
    public function test_generate_report_with_jenis_filter(): void
    {
        $anggota = MstAnggota::factory()->create();
        TrsPotongan::factory()->create([
            'nik' => $anggota->nik,
            'simpanan' => 50000,
            'cicilan_pinjaman' => 0,
        ]);

        $request = new Request([
            'jenis_potongan' => 'simpanan',
        ]);

        $result = PotonganReport::generate($request);

        $this->assertIsArray($result);
        $this->assertEquals('simpanan', $result['filters']['jenis_potongan']);
    }

    /**
     * Test report includes summary
     */
    public function test_report_includes_summary(): void
    {
        $anggota1 = MstAnggota::factory()->create();
        $anggota2 = MstAnggota::factory()->create();
        
        // Buat dengan NIK yang berbeda untuk menghindari unique constraint violation
        TrsPotongan::factory()->create([
            'nik' => $anggota1->nik,
            'periode' => '012025',
            'simpanan' => 50000,
            'cicilan_pinjaman' => 1000000,
            'total_potongan' => 1050000,
        ]);
        TrsPotongan::factory()->create([
            'nik' => $anggota2->nik,
            'periode' => '012025',
            'simpanan' => 50000,
            'cicilan_pinjaman' => 1000000,
            'total_potongan' => 1050000,
        ]);

        $request = new Request;
        $result = PotonganReport::generate($request);

        $this->assertArrayHasKey('summary', $result);
        $this->assertArrayHasKey('total_records', $result['summary']);
        $this->assertArrayHasKey('total_potongan', $result['summary']);
    }
}
