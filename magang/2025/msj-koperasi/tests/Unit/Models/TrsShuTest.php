<?php

namespace Tests\Unit\Models;

use App\Models\MstAnggota;
use App\Models\TrsShu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrsShuTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test model uses correct table
     */
    public function test_uses_correct_table(): void
    {
        $model = new TrsShu;

        $this->assertEquals('trs_shu', $model->getTable());
    }

    /**
     * Test model casts
     */
    public function test_model_casts(): void
    {
        $model = new TrsShu;
        $casts = $model->getCasts();

        $this->assertEquals('float', $casts['simpanan_total']);
        $this->assertEquals('float', $casts['bunga_total']);
        $this->assertEquals('float', $casts['hasil_persen_simpanan']);
        $this->assertEquals('float', $casts['hasil_persen_bunga']);
        $this->assertEquals('float', $casts['total_shu']);
        $this->assertEquals('datetime', $casts['created_at']);
        $this->assertEquals('datetime', $casts['updated_at']);
    }

    /**
     * Test mst_anggota relationship
     */
    public function test_mst_anggota_relationship(): void
    {
        $anggota = MstAnggota::factory()->create();
        $shu = TrsShu::factory()->create([
            'nik' => $anggota->nik,
        ]);

        $this->assertInstanceOf(MstAnggota::class, $shu->mst_anggota);
        $this->assertEquals($anggota->nik, $shu->mst_anggota->nik);
    }

    /**
     * Test model fillable attributes
     */
    public function test_fillable_attributes(): void
    {
        $model = new TrsShu;
        $fillable = $model->getFillable();

        $this->assertContains('periode', $fillable);
        $this->assertContains('nik', $fillable);
        $this->assertContains('simpanan_total', $fillable);
        $this->assertContains('bunga_total', $fillable);
        $this->assertContains('hasil_persen_simpanan', $fillable);
        $this->assertContains('hasil_persen_bunga', $fillable);
        $this->assertContains('total_shu', $fillable);
    }

    /**
     * Test can create shu
     */
    public function test_can_create_shu(): void
    {
        $anggota = MstAnggota::factory()->create();

        $shu = TrsShu::create([
            'periode' => '2025',
            'nik' => $anggota->nik,
            'simpanan_total' => 1000000,
            'bunga_total' => 500000,
            'hasil_persen_simpanan' => 50000,
            'hasil_persen_bunga' => 25000,
            'total_shu' => 75000,
            'isactive' => '1',
        ]);

        $this->assertDatabaseHas('trs_shu', [
            'periode' => '2025',
            'nik' => $anggota->nik,
            'total_shu' => 75000,
        ]);
    }
}

