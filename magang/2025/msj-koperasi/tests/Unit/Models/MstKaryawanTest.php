<?php

namespace Tests\Unit\Models;

use App\Models\MstKaryawan;
use App\Models\TrsCicilan;
use App\Models\TrsPinjaman;
use App\Models\MstAnggota;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MstKaryawanTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test model uses correct table and primary key
     */
    public function test_uses_correct_table_and_primary_key(): void
    {
        $model = new MstKaryawan;

        $this->assertEquals('mst_karyawan', $model->getTable());
        $this->assertEquals('nik', $model->getKeyName());
        $this->assertFalse($model->getIncrementing());
    }

    /**
     * Test model casts
     */
    public function test_model_casts(): void
    {
        $model = new MstKaryawan;
        $casts = $model->getCasts();

        $this->assertEquals('datetime', $casts['tanggal_lahir']);
    }

    /**
     * Test model fillable attributes
     */
    public function test_fillable_attributes(): void
    {
        $model = new MstKaryawan;
        $fillable = $model->getFillable();

        $this->assertContains('nik', $fillable);
        $this->assertContains('nama_lengkap', $fillable);
        $this->assertContains('jenis_kelamin', $fillable);
        $this->assertContains('alamat', $fillable);
        $this->assertContains('departemen', $fillable);
    }

    /**
     * Test trs_cicilans relationship
     */
    public function test_trs_cicilans_relationship(): void
    {
        $karyawan = MstKaryawan::factory()->create();
        // Buat anggota terlebih dahulu karena pinjaman memerlukan anggota
        $anggota = MstAnggota::factory()->create(['nik' => $karyawan->nik]);
        // Buat pinjaman terlebih dahulu karena cicilan memiliki foreign key ke pinjaman
        $pinjaman = TrsPinjaman::factory()->create([
            'nik' => $karyawan->nik,
        ]);
        $cicilan = TrsCicilan::factory()->create([
            'nik' => $karyawan->nik,
            'nomor_pinjaman' => $pinjaman->nomor_pinjaman,
        ]);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $karyawan->trs_cicilans);
        $this->assertCount(1, $karyawan->trs_cicilans);
    }

    /**
     * Test can create karyawan
     */
    public function test_can_create_karyawan(): void
    {
        $karyawan = MstKaryawan::create([
            'nik' => 'KRY001',
            'nama_lengkap' => 'Test Karyawan',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => now()->subYears(30),
            'isactive' => '1',
        ]);

        $this->assertDatabaseHas('mst_karyawan', [
            'nik' => 'KRY001',
            'nama_lengkap' => 'Test Karyawan',
        ]);
    }
}

