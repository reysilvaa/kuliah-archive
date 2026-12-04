<?php

namespace Tests\Unit\Models;

use App\Models\MstAnggota;
use App\Models\TrsCicilan;
use App\Models\TrsPelunasan;
use App\Models\TrsPinjaman;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrsPinjamanTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test model uses correct table and primary key
     */
    public function test_uses_correct_table_and_primary_key(): void
    {
        $model = new TrsPinjaman;

        $this->assertEquals('trs_pinjaman', $model->getTable());
        $this->assertEquals('nomor_pinjaman', $model->getKeyName());
        $this->assertFalse($model->getIncrementing());
    }

    /**
     * Test model casts
     */
    public function test_model_casts(): void
    {
        $model = new TrsPinjaman;
        $casts = $model->getCasts();

        $this->assertEquals('int', $casts['jumlah_paket_dipilih']);
        $this->assertEquals('decimal:2', $casts['nominal_pinjaman']);
        $this->assertEquals('decimal:2', $casts['bunga_pinjaman']);
        $this->assertEquals('decimal:2', $casts['total_pinjaman']);
        $this->assertEquals('datetime', $casts['tanggal_pengajuan']);
        $this->assertEquals('datetime', $casts['tanggal_approval']);
        $this->assertEquals('datetime', $casts['tanggal_transfer']);
    }

    /**
     * Test anggota relationship
     */
    public function test_anggota_relationship(): void
    {
        $anggota = MstAnggota::factory()->create();
        $pinjaman = TrsPinjaman::factory()->create([
            'nik' => $anggota->nik,
        ]);

        $this->assertInstanceOf(MstAnggota::class, $pinjaman->anggota);
        $this->assertEquals($anggota->nik, $pinjaman->anggota->nik);
    }

    /**
     * Test trs_cicilans relationship
     */
    public function test_trs_cicilans_relationship(): void
    {
        $pinjaman = TrsPinjaman::factory()->create();
        $cicilan = TrsCicilan::factory()->create([
            'nomor_pinjaman' => $pinjaman->nomor_pinjaman,
            'nik' => $pinjaman->nik,
        ]);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $pinjaman->trs_cicilans);
        $this->assertCount(1, $pinjaman->trs_cicilans);
    }

    /**
     * Test trs_pelunasans relationship
     */
    public function test_trs_pelunasans_relationship(): void
    {
        $anggota = MstAnggota::factory()->create();
        $pinjaman = TrsPinjaman::factory()->create([
            'nik' => $anggota->nik,
        ]);
        
        // Buat cicilan terlebih dahulu karena pelunasan memiliki foreign key ke cicilan
        $cicilan = TrsCicilan::factory()->create([
            'nomor_pinjaman' => $pinjaman->nomor_pinjaman,
            'nik' => $anggota->nik,
            'periode' => '012025',
        ]);
        
        $pelunasan = TrsPelunasan::factory()->create([
            'nomor_pinjaman' => $pinjaman->nomor_pinjaman,
            'nik' => $pinjaman->nik,
            'periode' => '012025', // Harus sama dengan periode cicilan
        ]);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $pinjaman->trs_pelunasans);
        $this->assertCount(1, $pinjaman->trs_pelunasans);
    }

    /**
     * Test model fillable attributes
     */
    public function test_fillable_attributes(): void
    {
        $model = new TrsPinjaman;
        $fillable = $model->getFillable();

        $this->assertContains('nomor_pinjaman', $fillable);
        $this->assertContains('nik', $fillable);
        $this->assertContains('nominal_pinjaman', $fillable);
        $this->assertContains('tenor_pinjaman', $fillable);
        $this->assertContains('jenis_pengajuan', $fillable);
        $this->assertContains('status_approval', $fillable);
    }

    /**
     * Test can create pinjaman
     */
    public function test_can_create_pinjaman(): void
    {
        $anggota = MstAnggota::factory()->create();

        $pinjaman = TrsPinjaman::create([
            'nomor_pinjaman' => 'PJM001',
            'nik' => $anggota->nik,
            'nominal_pinjaman' => 10000000,
            'bunga_pinjaman' => 500000,
            'total_pinjaman' => 10500000,
            'tenor_pinjaman' => '10 Bulan',
            'jumlah_paket_dipilih' => 10,
            'tujuan_pinjaman' => 'Modal usaha', // Field yang wajib diisi
            'jenis_pengajuan' => 'baru', // Valid enum value
            'status_approval' => 'pending',
            'level_approval' => '0',
            'tanggal_pengajuan' => now(),
            'isactive' => '1',
        ]);

        $this->assertDatabaseHas('trs_pinjaman', [
            'nomor_pinjaman' => 'PJM001',
            'nik' => $anggota->nik,
        ]);
    }
}
