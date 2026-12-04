<?php

namespace Tests\Unit\Helpers\Koperasi\Anggota;

use App\Helpers\Koperasi\Anggota\SimpananHelper;
use App\Models\MstAnggota;
use App\Models\TrsPotongan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SimpananHelperTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Set up test enum values
        DB::table('sys_enum')->insert([
            ['idenum' => 'simpanan_pokok', 'value' => '50000', 'name' => 'Simpanan Pokok', 'created_at' => now(), 'updated_at' => now()],
            ['idenum' => 'simpanan_wajib', 'value' => '25000', 'name' => 'Simpanan Wajib', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    /**
     * Test determineSimpanan for first time potongan (should return Simpanan Pokok)
     */
    public function test_determine_simpanan_for_first_time_potongan(): void
    {
        // Create a member but no potongan history
        $member = MstAnggota::factory()->create([
            'nik' => '1234567890',
            'isactive' => '1',
        ]);

        $result = SimpananHelper::determineSimpanan($member->nik);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('amount', $result);
        $this->assertArrayHasKey('keterangan', $result);
        $this->assertEquals(50000, $result['amount']); // simpanan_pokok
        $this->assertStringContainsString('Simpanan Pokok', $result['keterangan']);
        $this->assertStringContainsString('pertama', $result['keterangan']);
        $this->assertFalse($result['should_skip']);
    }

    /**
     * Test determineSimpanan for member with potongan history (should return Simpanan Wajib)
     */
    public function test_determine_simpanan_for_member_with_history(): void
    {
        // Create a member with potongan history
        $member = MstAnggota::factory()->create([
            'nik' => '9876543210',
            'isactive' => '1',
        ]);

        // Create potongan history
        TrsPotongan::factory()->create([
            'nik' => $member->nik,
            'periode' => '092025',
        ]);

        $result = SimpananHelper::determineSimpanan($member->nik);

        $this->assertIsArray($result);
        $this->assertEquals(25000, $result['amount']); // simpanan_wajib
        $this->assertEquals('Simpanan Wajib', $result['keterangan']);
        $this->assertFalse($result['should_skip']);
    }

    /**
     * Test determineSimpanan without NIK (should return Simpanan Wajib)
     */
    public function test_determine_simpanan_without_nik(): void
    {
        $result = SimpananHelper::determineSimpanan();

        $this->assertIsArray($result);
        $this->assertEquals(25000, $result['amount']); // simpanan_wajib
        $this->assertEquals('Simpanan Wajib', $result['keterangan']);
        $this->assertFalse($result['should_skip']);
    }

    /**
     * Test generateKeterangan with cicilan
     */
    public function test_generate_keterangan_with_cicilan(): void
    {
        $keterangan = SimpananHelper::generateKeterangan(1000000, 5);

        $this->assertIsString($keterangan);
        $this->assertStringContainsString('Simpanan Wajib', $keterangan);
        $this->assertStringContainsString('Cicilan Ke-5', $keterangan);
    }

    /**
     * Test generateKeterangan without cicilan
     */
    public function test_generate_keterangan_without_cicilan(): void
    {
        $keterangan = SimpananHelper::generateKeterangan(0, 0);

        $this->assertIsString($keterangan);
        $this->assertEquals('Simpanan Wajib', $keterangan);
    }

    /**
     * Test generateKeterangan with cicilan but no angsuran
     */
    public function test_generate_keterangan_cicilan_no_angsuran(): void
    {
        $keterangan = SimpananHelper::generateKeterangan(500000, 0);

        // Current implementation only returns "Simpanan Wajib" when angsuran_ke is 0
        $this->assertStringContainsString('Simpanan Wajib', $keterangan);
        $this->assertEquals('Simpanan Wajib', $keterangan);
    }
}
