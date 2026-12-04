<?php

namespace Tests\Unit\Models;

use App\Models\TrsDebitKredit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrsDebitKreditTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test model uses correct table and primary key
     */
    public function test_uses_correct_table_and_primary_key(): void
    {
        $model = new TrsDebitKredit;

        $this->assertEquals('trs_debitkredit', $model->getTable());
        $this->assertEquals('id_transaksi', $model->getKeyName());
        $this->assertFalse($model->getIncrementing());
    }

    /**
     * Test model casts
     */
    public function test_model_casts(): void
    {
        $model = new TrsDebitKredit;
        $casts = $model->getCasts();

        $this->assertEquals('float', $casts['nominal']);
        $this->assertEquals('date', $casts['tanggal']);
        $this->assertEquals('datetime', $casts['created_at']);
        $this->assertEquals('datetime', $casts['updated_at']);
    }

    /**
     * Test model fillable attributes
     */
    public function test_fillable_attributes(): void
    {
        $model = new TrsDebitKredit;
        $fillable = $model->getFillable();

        $this->assertContains('id_transaksi', $fillable);
        $this->assertContains('tanggal', $fillable);
        $this->assertContains('type', $fillable);
        $this->assertContains('nominal', $fillable);
        $this->assertContains('keterangan', $fillable);
    }

    /**
     * Test can create debit kredit
     */
    public function test_can_create_debit_kredit(): void
    {
        $debitKredit = TrsDebitKredit::create([
            'id_transaksi' => 'DBT001',
            'tanggal' => now(),
            'type' => 'debit',
            'nominal' => 1000000,
            'keterangan' => 'Test Debit',
            'isactive' => '1',
        ]);

        $this->assertDatabaseHas('trs_debitkredit', [
            'id_transaksi' => 'DBT001',
            'type' => 'debit',
            'nominal' => 1000000,
        ]);
    }
}

