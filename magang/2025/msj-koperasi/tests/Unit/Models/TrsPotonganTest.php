<?php

namespace Tests\Unit\Models;

use App\Models\MstAnggota;
use App\Models\TrsPotongan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrsPotonganTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test model uses correct table and composite primary key
     */
    public function test_uses_correct_table_and_composite_key(): void
    {
        $model = new TrsPotongan;

        $this->assertEquals('trs_potongan', $model->getTable());
        $this->assertFalse($model->getIncrementing());
        $this->assertEquals('string', $model->getKeyType());
    }

    /**
     * Test model casts
     */
    public function test_model_casts(): void
    {
        $model = new TrsPotongan;
        $casts = $model->getCasts();

        $this->assertEquals('decimal:2', $casts['simpanan']);
        $this->assertEquals('decimal:2', $casts['cicilan_pinjaman']);
        $this->assertEquals('decimal:2', $casts['total_potongan']);
        $this->assertEquals('integer', $casts['angsuran_ke']);
        $this->assertEquals('datetime', $casts['created_at']);
        $this->assertEquals('datetime', $casts['updated_at']);
    }

    /**
     * Test anggota relationship
     */
    public function test_anggota_relationship(): void
    {
        $anggota = MstAnggota::factory()->create();
        $potongan = TrsPotongan::factory()->create([
            'nik' => $anggota->nik,
        ]);

        $this->assertInstanceOf(MstAnggota::class, $potongan->anggota);
        $this->assertEquals($anggota->nik, $potongan->anggota->nik);
    }

    /**
     * Test getKey returns composite key
     */
    public function test_get_key_returns_composite(): void
    {
        // Buat anggota terlebih dahulu karena potongan memiliki foreign key ke anggota
        $anggota = MstAnggota::factory()->create(['nik' => 'TEST001']);
        
        $potongan = TrsPotongan::factory()->create([
            'periode' => '012025',
            'nik' => $anggota->nik,
        ]);

        $key = $potongan->getKey();

        $this->assertIsArray($key);
        $this->assertArrayHasKey('periode', $key);
        $this->assertArrayHasKey('nik', $key);
    }

    /**
     * Test model fillable attributes
     */
    public function test_fillable_attributes(): void
    {
        $model = new TrsPotongan;
        $fillable = $model->getFillable();

        $this->assertContains('periode', $fillable);
        $this->assertContains('nik', $fillable);
        $this->assertContains('simpanan', $fillable);
        $this->assertContains('cicilan_pinjaman', $fillable);
        $this->assertContains('total_potongan', $fillable);
        $this->assertContains('keterangan', $fillable);
    }

    /**
     * Test can create potongan
     */
    public function test_can_create_potongan(): void
    {
        $anggota = MstAnggota::factory()->create();

        $potongan = TrsPotongan::create([
            'periode' => '012025',
            'nik' => $anggota->nik,
            'simpanan' => 50000,
            'cicilan_pinjaman' => 1000000,
            'total_potongan' => 1050000,
            'angsuran_ke' => 1,
            'keterangan' => 'Test Potongan',
            'isactive' => '1',
        ]);

        $this->assertDatabaseHas('trs_potongan', [
            'periode' => '012025',
            'nik' => $anggota->nik,
            'total_potongan' => 1050000,
        ]);
    }
}

