<?php

namespace Tests\Unit\Helpers\Koperasi\Potongan;

use App\Helpers\Koperasi\Potongan\PotonganHelper;
use App\Models\MstAnggota;
use App\Models\TrsCicilan;
use App\Models\TrsPinjaman;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PotonganHelperTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test create method creates potongan record
     */
    public function test_create_creates_potongan_record(): void
    {
        $anggota = MstAnggota::factory()->create();

        $data = [
            'periode' => '012025',
            'nik' => $anggota->nik,
            'simpanan' => 25000,
            'cicilan_pinjaman' => 100000,
            'angsuran_ke' => 1,
            'total_potongan' => 125000,
            'keterangan' => 'Potongan bulanan',
        ];

        $potongan = PotonganHelper::create($data);

        $this->assertDatabaseHas('trs_potongan', [
            'periode' => '012025',
            'nik' => $anggota->nik,
            'simpanan' => 25000,
            'cicilan_pinjaman' => 100000,
            'total_potongan' => 125000,
        ]);
    }

    /**
     * Test create method auto-calculates total if not provided
     */
    public function test_create_auto_calculates_total(): void
    {
        $anggota = MstAnggota::factory()->create();

        $data = [
            'periode' => '012025',
            'nik' => $anggota->nik,
            'simpanan' => 25000,
            'cicilan_pinjaman' => 100000,
        ];

        $potongan = PotonganHelper::create($data);

        $this->assertEquals(125000, $potongan->total_potongan);
    }

    /**
     * Test create throws exception for missing required fields
     */
    public function test_create_throws_exception_for_missing_fields(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        PotonganHelper::create([
            'simpanan' => 25000,
        ]);
    }

    /**
     * Test markCicilanAsPaid marks cicilan as paid
     */
    public function test_mark_cicilan_as_paid(): void
    {
        $anggota = MstAnggota::factory()->create();
        $pinjaman = TrsPinjaman::factory()->create(['nik' => $anggota->nik]);

        $cicilan = TrsCicilan::create([
            'nomor_pinjaman' => $pinjaman->nomor_pinjaman,
            'nik' => $anggota->nik,
            'periode' => '012025',
            'angsuran_ke' => 1,
            'tanggal_jatuh_tempo' => now(),
            'nominal_pokok' => 1000000,
            'bunga_rp' => 10000,
            'total_angsuran' => 1010000,
            'isbayar' => '0',
            'total_bayar' => 0,
            'isactive' => '1',
        ]);

        $result = PotonganHelper::markCicilanAsPaid($cicilan, 'system');

        $this->assertTrue($result);
        $this->assertDatabaseHas('trs_cicilan', [
            'nomor_pinjaman' => $pinjaman->nomor_pinjaman,
            'nik' => $anggota->nik,
            'periode' => '012025',
            'isbayar' => '1',
        ]);
    }
}
