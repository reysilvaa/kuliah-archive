<?php

namespace Tests\Unit\Models;

use App\Models\MstPeriode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MstPeriodeTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test model uses correct table and primary key
     */
    public function test_uses_correct_table_and_primary_key(): void
    {
        $model = new MstPeriode;

        $this->assertEquals('mst_periode', $model->getTable());
        $this->assertEquals('id', $model->getKeyName());
        $this->assertFalse($model->getIncrementing());
        $this->assertEquals('string', $model->getKeyType());
    }

    /**
     * Test formatted periode attribute
     */
    public function test_formatted_periode_attribute(): void
    {
        $periode = MstPeriode::factory()->create([
            'periode_pencairan' => '012025',
        ]);

        $this->assertEquals('Januari 2025', $periode->formatted_periode);
    }

    /**
     * Test tahun attribute
     */
    public function test_tahun_attribute(): void
    {
        $periode = MstPeriode::factory()->create([
            'periode_pencairan' => '012025',
        ]);

        $this->assertEquals('2025', $periode->tahun);
    }

    /**
     * Test bulan attribute
     */
    public function test_bulan_attribute(): void
    {
        $periode = MstPeriode::factory()->create([
            'periode_pencairan' => '012025',
        ]);

        $this->assertEquals('01', $periode->bulan);
    }

    /**
     * Test formatted periode for all months
     */
    public function test_formatted_periode_for_all_months(): void
    {
        $expectedMonths = [
            '01' => 'Januari',
            '02' => 'Februari',
            '03' => 'Maret',
            '04' => 'April',
            '05' => 'Mei',
            '06' => 'Juni',
            '07' => 'Juli',
            '08' => 'Agustus',
            '09' => 'September',
            '10' => 'Oktober',
            '11' => 'November',
            '12' => 'Desember',
        ];

        foreach ($expectedMonths as $monthCode => $monthName) {
            $periode = MstPeriode::factory()->create([
                'periode_pencairan' => $monthCode.'2025',
            ]);

            $this->assertEquals($monthName.' 2025', $periode->formatted_periode);
        }
    }

    /**
     * Test model fillable attributes
     */
    public function test_fillable_attributes(): void
    {
        $model = new MstPeriode;
        $fillable = $model->getFillable();

        $this->assertContains('id', $fillable);
        $this->assertContains('periode_pencairan', $fillable);
        $this->assertContains('isactive', $fillable);
        $this->assertContains('user_create', $fillable);
        $this->assertContains('user_update', $fillable);
    }

    /**
     * Test model casts
     */
    public function test_model_casts(): void
    {
        $model = new MstPeriode;
        $casts = $model->getCasts();

        $this->assertEquals('string', $casts['periode_pencairan']);
        $this->assertEquals('datetime', $casts['created_at']);
        $this->assertEquals('datetime', $casts['updated_at']);
    }
}

