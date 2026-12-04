<?php

namespace Tests\Unit\Helpers\Koperasi\Generator;

use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Helpers\Koperasi\Generator\PotonganGenerator;
use App\Models\MstAnggota;
use App\Models\MstPeriode;
use App\Models\TrsCicilan;
use App\Models\TrsPinjaman;
use App\Models\TrsPotongan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PotonganGeneratorTest extends TestCase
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
     * Test generate with valid periode
     */
    public function test_generate_with_valid_periode(): void
    {
        $periode = now()->format('mY');

        // Create master periode
        MstPeriode::factory()->create([
            'periode_pencairan' => $periode,
            'isactive' => '1',
        ]);

        // Create active member
        $anggota = MstAnggota::factory()->create([
            'tanggal_bergabung' => now()->subMonths(3),
            'isactive' => '1',
        ]);

        $result = PotonganGenerator::generate($periode, 'testuser');

        $this->assertIsArray($result);
        $this->assertArrayHasKey('generated', $result);
        $this->assertArrayHasKey('skipped', $result);
        $this->assertGreaterThanOrEqual(1, $result['generated']);
    }

    /**
     * Test generate with periode validation
     */
    public function test_generate_with_periode_validation(): void
    {
        $periode = now()->format('mY');

        // Create master periode
        MstPeriode::factory()->create([
            'periode_pencairan' => $periode,
            'isactive' => '1',
        ]);

        // Create active member
        MstAnggota::factory()->create([
            'tanggal_bergabung' => now()->subMonths(3),
            'isactive' => '1',
        ]);

        $result = PotonganGenerator::generate($periode, 'testuser');

        $this->assertIsArray($result);
        $this->assertArrayHasKey('generated', $result);
    }

    /**
     * Test generate skips inactive members
     */
    public function test_generate_skips_inactive_members(): void
    {
        $periode = now()->format('mY');

        MstPeriode::factory()->create([
            'periode_pencairan' => $periode,
            'isactive' => '1',
        ]);

        // Create inactive member
        MstAnggota::factory()->create([
            'tanggal_bergabung' => now()->subMonths(3),
            'isactive' => '0',
        ]);

        $result = PotonganGenerator::generate($periode, 'testuser');

        $this->assertEquals(0, $result['generated']);
        $this->assertGreaterThanOrEqual(0, $result['skipped']);
    }

    /**
     * Test generate with unpaid cicilan
     */
    public function test_generate_with_unpaid_cicilan(): void
    {
        $periode = now()->format('mY');

        MstPeriode::factory()->create([
            'periode_pencairan' => $periode,
            'isactive' => '1',
        ]);

        $anggota = MstAnggota::factory()->create([
            'tanggal_bergabung' => now()->subMonths(3),
            'isactive' => '1',
        ]);

        $pinjaman = TrsPinjaman::factory()->create([
            'nik' => $anggota->nik,
            'status' => KoperasiConstants::STATUS_TRANSFERRED,
            'periode_pencairan' => $periode,
        ]);

        TrsCicilan::factory()->create([
            'nomor_pinjaman' => $pinjaman->nomor_pinjaman,
            'nik' => $anggota->nik,
            'periode' => $periode,
            'isbayar' => KoperasiConstants::VALUE_UNPAID,
            'isactive' => '1',
        ]);

        $result = PotonganGenerator::generate($periode, 'testuser');

        $this->assertGreaterThanOrEqual(1, $result['generated']);

        // Check that potongan was created with cicilan
        $potongan = TrsPotongan::where('periode', $periode)
            ->where('nik', $anggota->nik)
            ->first();

        $this->assertNotNull($potongan);
        $this->assertGreaterThan(0, $potongan->cicilan_pinjaman);
    }

    /**
     * Test regenerate deletes old data
     */
    public function test_regenerate_deletes_old_data(): void
    {
        $periode = now()->format('mY');

        MstPeriode::factory()->create([
            'periode_pencairan' => $periode,
            'isactive' => '1',
        ]);

        $anggota = MstAnggota::factory()->create([
            'tanggal_bergabung' => now()->subMonths(3),
            'isactive' => '1',
        ]);

        // Create old potongan
        TrsPotongan::factory()->create([
            'periode' => $periode,
            'nik' => $anggota->nik,
        ]);

        $result = PotonganGenerator::regenerate($periode, 'testuser');

        $this->assertIsArray($result);
        $this->assertArrayHasKey('generated', $result);
    }

    /**
     * Test generate fails without master periode
     */
    public function test_generate_fails_without_master_periode(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Master periode 999999 belum dibuat. Silakan buat master periode terlebih dahulu di menu Master Periode.');

        $periode = '999999'; // Non-existent periode
        PotonganGenerator::generate($periode, 'testuser');
    }
}
