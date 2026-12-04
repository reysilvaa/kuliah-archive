<?php

namespace Tests\Unit\Helpers\Koperasi\Pengajuan;

use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Helpers\Koperasi\Pengajuan\CalculationHelper;
use App\Helpers\Koperasi\Pengajuan\PinjamanRepositories;
use App\Models\MstAnggota;
use App\Models\TrsCicilan;
use App\Models\TrsPinjaman;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengajuanPinjamanHelperTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test getActiveLoan retrieves active loan
     */
    public function test_get_active_loan_retrieves_active_loan(): void
    {
        $anggota = MstAnggota::factory()->create();
        $pinjaman = TrsPinjaman::factory()->create([
            'nik' => $anggota->nik,
            'status_approval' => KoperasiConstants::STATUS_APPROVED,
            'isactive' => KoperasiConstants::VALUE_ACTIVE,
        ]);

        $result = PinjamanRepositories::getActiveLoan($anggota->nik);

        $this->assertNotNull($result);
        $this->assertEquals($pinjaman->nomor_pinjaman, $result->nomor_pinjaman);
    }

    /**
     * Test getActiveLoan returns null for no active loan
     */
    public function test_get_active_loan_returns_null_for_no_active(): void
    {
        $anggota = MstAnggota::factory()->create();

        $result = PinjamanRepositories::getActiveLoan($anggota->nik);

        $this->assertNull($result);
    }

    /**
     * Test getUnpaidCicilan retrieves unpaid installments
     */
    public function test_get_unpaid_installments_retrieves_unpaid(): void
    {
        $anggota = MstAnggota::factory()->create();
        $pinjaman = TrsPinjaman::factory()->create(['nik' => $anggota->nik]);

        TrsCicilan::create([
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

        $result = PinjamanRepositories::getUnpaidCicilan($pinjaman->nomor_pinjaman, $anggota->nik);

        $this->assertCount(1, $result);
    }

    /**
     * Test getRemainingAmount calculates total remaining
     */
    public function test_get_remaining_amount_calculates_total(): void
    {
        $anggota = MstAnggota::factory()->create();
        $pinjaman = TrsPinjaman::factory()->create(['nik' => $anggota->nik]);

        TrsCicilan::create([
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

        $result = PinjamanRepositories::getRemainingAmount($pinjaman->nomor_pinjaman, $anggota->nik);

        $this->assertEquals(1010000, $result);
    }

    /**
     * Test determineApplicationType returns correct type
     */
    public function test_determine_application_type_returns_correct_type(): void
    {
        $anggota = MstAnggota::factory()->create();

        $result = CalculationHelper::determineApplicationType($anggota->nik);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('jenis_pengajuan', $result);
        $this->assertEquals(KoperasiConstants::JENIS_PENGAJUAN_BARU, $result['jenis_pengajuan']);
    }
}
