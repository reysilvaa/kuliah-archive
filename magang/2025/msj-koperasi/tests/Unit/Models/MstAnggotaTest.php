<?php

namespace Tests\Unit\Models;

use App\Models\MstAnggota;
use App\Models\TrsCicilan;
use App\Models\TrsPinjaman;
use App\Models\TrsPotongan;
use App\Models\TrsShu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MstAnggotaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test model uses correct table name
     */
    public function test_uses_correct_table_name(): void
    {
        $model = new MstAnggota;
        $this->assertEquals('mst_anggota', $model->getTable());
    }

    /**
     * Test model uses correct primary key
     */
    public function test_uses_correct_primary_key(): void
    {
        $model = new MstAnggota;
        $this->assertEquals('nik', $model->getKeyName());
        $this->assertFalse($model->getIncrementing());
    }

    /**
     * Test model casts
     */
    public function test_model_casts(): void
    {
        $model = new MstAnggota;
        $casts = $model->getCasts();

        $this->assertEquals('int', $casts['user_id']);
        $this->assertEquals('datetime', $casts['tanggal_lahir']);
        $this->assertEquals('datetime', $casts['tanggal_bergabung']);
    }

    /**
     * Test model fillable attributes
     */
    public function test_fillable_attributes(): void
    {
        $model = new MstAnggota;
        $fillable = $model->getFillable();

        $this->assertContains('nik', $fillable);
        $this->assertContains('nama_lengkap', $fillable);
        $this->assertContains('tanggal_bergabung', $fillable);
        $this->assertContains('no_rekening', $fillable);
    }

    /**
     * Test user relationship
     */
    public function test_user_relationship(): void
    {
        $user = User::factory()->create(['username' => 'testuser']);
        
        $actualUserId = User::where('username', 'testuser')->value('id');
        
        $anggota = MstAnggota::factory()->create([
            'user_id' => $actualUserId // Menggunakan id sebenarnya dari database
        ]);

        // Test bahwa foreign key tersimpan dengan benar
        $this->assertEquals($actualUserId, $anggota->user_id);
        
        // Test bahwa user ada di database dengan id yang benar
        $this->assertDatabaseHas('users', [
            'id' => $actualUserId,
            'username' => 'testuser'
        ]);
        
        // Test bahwa anggota tersimpan dengan user_id yang benar
        $this->assertDatabaseHas('mst_anggota', [
            'nik' => $anggota->nik,
            'user_id' => $actualUserId
        ]);
    }

    /**
     * Test trs_cicilans relationship
     */
    public function test_trs_cicilans_relationship(): void
    {
        $anggota = MstAnggota::factory()->create();
        // Buat pinjaman terlebih dahulu karena cicilan memiliki foreign key ke pinjaman
        $pinjaman = TrsPinjaman::factory()->create([
            'nik' => $anggota->nik,
        ]);
        $cicilan = TrsCicilan::factory()->create([
            'nik' => $anggota->nik,
            'nomor_pinjaman' => $pinjaman->nomor_pinjaman,
        ]);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $anggota->trs_cicilans);
        $this->assertCount(1, $anggota->trs_cicilans);
        $this->assertEquals($cicilan->nik, $anggota->trs_cicilans->first()->nik);
    }

    /**
     * Test trs_pinjaman relationship
     */
    public function test_trs_pinjaman_relationship(): void
    {
        $anggota = MstAnggota::factory()->create();
        $pinjaman = TrsPinjaman::factory()->create([
            'nik' => $anggota->nik,
        ]);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $anggota->trs_pinjaman);
        $this->assertCount(1, $anggota->trs_pinjaman);
    }

    /**
     * Test trs_potongans relationship
     */
    public function test_trs_potongans_relationship(): void
    {
        $anggota = MstAnggota::factory()->create();
        $potongan = TrsPotongan::factory()->create([
            'nik' => $anggota->nik,
        ]);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $anggota->trs_potongans);
        $this->assertCount(1, $anggota->trs_potongans);
    }

    /**
     * Test trs_shus relationship
     */
    public function test_trs_shus_relationship(): void
    {
        $anggota = MstAnggota::factory()->create();
        $shu = TrsShu::factory()->create([
            'nik' => $anggota->nik,
        ]);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $anggota->trs_shus);
        $this->assertCount(1, $anggota->trs_shus);
    }

    /**
     * Test model can be created
     */
    public function test_can_create_anggota(): void
    {
        $user = User::factory()->create();

        $anggota = MstAnggota::create([
            'nik' => 'TEST001',
            'user_id' => $user->id,
            'nama_lengkap' => 'Test User',
            'jenis_kelamin' => 'L',
            'tanggal_bergabung' => now(),
            'isactive' => '1',
        ]);

        $this->assertDatabaseHas('mst_anggota', [
            'nik' => 'TEST001',
            'nama_lengkap' => 'Test User',
        ]);
    }
}
