<?php

namespace Tests\Unit\Models;

use App\Models\MstAnggota;
use App\Models\TrsCicilan;
use App\Models\TrsPinjaman;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrsCicilanTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test model uses correct table and composite primary key
     */
    public function test_uses_correct_table_and_composite_key(): void
    {
        $model = new TrsCicilan;

        $this->assertEquals('trs_cicilan', $model->getTable());
        $this->assertFalse($model->getIncrementing());
    }

    /**
     * Test model casts
     */
    public function test_model_casts(): void
    {
        $model = new TrsCicilan;
        $casts = $model->getCasts();

        $this->assertEquals('float', $casts['nominal_pokok']);
        $this->assertEquals('float', $casts['bunga_rp']);
        $this->assertEquals('float', $casts['total_angsuran']);
        $this->assertEquals('int', $casts['angsuran_ke']);
        // Model TrsCicilan tidak memiliki cast untuk created_at dan updated_at karena menggunakan composite key
        // Kita hanya test cast yang ada di model
        $this->assertEquals('date', $casts['tanggal_jatuh_tempo']);
        $this->assertEquals('datetime', $casts['tanggal_bayar']);
        $this->assertEquals('float', $casts['total_bayar']);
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

        $cicilan = TrsCicilan::factory()->create([
            'nomor_pinjaman' => $pinjaman->nomor_pinjaman,
            'nik' => $anggota->nik,
        ]);

        $this->assertInstanceOf(MstAnggota::class, $cicilan->mst_anggota);
        $this->assertEquals($anggota->nik, $cicilan->mst_anggota->nik);
    }

    /**
     * Test pinjaman relationship
     */
    public function test_pinjaman_relationship(): void
    {
        $anggota = MstAnggota::factory()->create();
        $pinjaman = TrsPinjaman::factory()->create([
            'nik' => $anggota->nik,
        ]);

        $cicilan = TrsCicilan::factory()->create([
            'nomor_pinjaman' => $pinjaman->nomor_pinjaman,
            'nik' => $anggota->nik,
        ]);

        $this->assertInstanceOf(TrsPinjaman::class, $cicilan->trs_pinjaman);
        $this->assertEquals($pinjaman->nomor_pinjaman, $cicilan->trs_pinjaman->nomor_pinjaman);
    }

    /**
     * Test model fillable attributes
     */
    public function test_fillable_attributes(): void
    {
        $model = new TrsCicilan;
        $fillable = $model->getFillable();

        $this->assertContains('nomor_pinjaman', $fillable);
        $this->assertContains('nik', $fillable);
        $this->assertContains('periode', $fillable);
        $this->assertContains('nominal_pokok', $fillable);
        $this->assertContains('bunga_rp', $fillable);
        $this->assertContains('total_angsuran', $fillable);
        $this->assertContains('angsuran_ke', $fillable);
    }

    /**
     * Test can create cicilan
     */
    public function test_can_create_cicilan(): void
    {
        $anggota = MstAnggota::factory()->create();
        $pinjaman = TrsPinjaman::factory()->create([
            'nik' => $anggota->nik,
        ]);

        $cicilan = TrsCicilan::create([
            'nomor_pinjaman' => $pinjaman->nomor_pinjaman,
            'nik' => $anggota->nik,
            'periode' => '012025',
            'nominal_pokok' => 1000000,
            'bunga_rp' => 50000,
            'total_angsuran' => 1050000,
            'angsuran_ke' => 1,
            'tanggal_jatuh_tempo' => now(),
            'isbayar' => '0',
            'total_bayar' => 0,
            'isactive' => '1',
        ]);

        $this->assertDatabaseHas('trs_cicilan', [
            'nomor_pinjaman' => $pinjaman->nomor_pinjaman,
            'nik' => $anggota->nik,
            'periode' => '012025',
        ]);
    }
}
