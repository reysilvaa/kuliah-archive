<?php

namespace Tests\Unit\Models;

use App\Models\MstAnggota;
use App\Models\TrsPelunasan;
use App\Models\TrsPinjaman;
use App\Models\TrsCicilan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrsPelunasanTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test model uses correct table and primary key
     */
    public function test_uses_correct_table_and_primary_key(): void
    {
        $model = new TrsPelunasan;

        $this->assertEquals('trs_pelunasan', $model->getTable());
        $this->assertEquals('id_transaksi', $model->getKeyName());
        $this->assertEquals('string', $model->getKeyType());
        $this->assertFalse($model->getIncrementing());
    }

    /**
     * Test model casts
     */
    public function test_model_casts(): void
    {
        $model = new TrsPelunasan;
        $casts = $model->getCasts();

        $this->assertEquals('decimal:2', $casts['nominal']);
        $this->assertEquals('datetime', $casts['created_at']);
        $this->assertEquals('datetime', $casts['updated_at']);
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
        
        // Buat cicilan terlebih dahulu karena pelunasan memiliki foreign key ke cicilan
        $cicilan = TrsCicilan::factory()->create([
            'nomor_pinjaman' => $pinjaman->nomor_pinjaman,
            'nik' => $anggota->nik,
            'periode' => '012025',
        ]);

        $pelunasan = TrsPelunasan::factory()->create([
            'nomor_pinjaman' => $pinjaman->nomor_pinjaman,
            'nik' => $anggota->nik,
            'periode' => '012025', // Harus sama dengan periode cicilan
        ]);

        $this->assertInstanceOf(MstAnggota::class, $pelunasan->anggota);
        $this->assertEquals($anggota->nik, $pelunasan->anggota->nik);
    }

    /**
     * Test model fillable attributes
     */
    public function test_fillable_attributes(): void
    {
        $model = new TrsPelunasan;
        $fillable = $model->getFillable();

        $this->assertContains('id_transaksi', $fillable);
        $this->assertContains('nomor_pinjaman', $fillable);
        $this->assertContains('nik', $fillable);
        $this->assertContains('periode', $fillable);
        $this->assertContains('nominal', $fillable);
        $this->assertContains('sts', $fillable);
    }

    /**
     * Test can create pelunasan
     */
    public function test_can_create_pelunasan(): void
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

        $pelunasan = TrsPelunasan::create([
            'id_transaksi' => 'LNS001',
            'nomor_pinjaman' => $pinjaman->nomor_pinjaman,
            'nik' => $anggota->nik,
            'periode' => '012025', // Harus sama dengan periode cicilan
            'nominal' => 5000000,
            'sts' => 'pending',
            'isactive' => '1',
        ]);

        $this->assertDatabaseHas('trs_pelunasan', [
            'id_transaksi' => 'LNS001',
            'nomor_pinjaman' => $pinjaman->nomor_pinjaman,
            'sts' => 'pending',
        ]);
    }
}

