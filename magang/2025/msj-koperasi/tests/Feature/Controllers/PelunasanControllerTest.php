<?php

namespace Tests\Feature\Controllers;

use App\Http\Controllers\PelunasanController;
use App\Models\MstAnggota;
use App\Models\TrsPelunasan;
use App\Models\TrsPinjaman;
use Tests\TestCase;

class PelunasanControllerTest extends TestCase
{
    protected $controller;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Instantiate the actual controller for testing
        $this->controller = app(PelunasanController::class);
    }

    /**
     * Test controller can be instantiated
     */
    public function test_controller_can_be_instantiated(): void
    {
        $this->assertInstanceOf(PelunasanController::class, $this->controller);
    }

    /**
     * Test TrsPelunasan model can be instantiated
     */
    public function test_trs_pelunasan_model_can_be_instantiated(): void
    {
        $pelunasan = new TrsPelunasan();
        $this->assertInstanceOf(TrsPelunasan::class, $pelunasan);
    }

    /**
     * Test TrsPinjaman model can be instantiated
     */
    public function test_trs_pinjaman_model_can_be_instantiated(): void
    {
        $pinjaman = new TrsPinjaman();
        $this->assertInstanceOf(TrsPinjaman::class, $pinjaman);
    }

    /**
     * Test models have required relationships
     */
    public function test_models_have_required_relationships(): void
    {
        $pelunasan = new TrsPelunasan();
        $this->assertTrue(method_exists($pelunasan, 'anggota'));
        
        $pinjaman = new TrsPinjaman();
        $this->assertTrue(method_exists($pinjaman, 'trs_pelunasans'));
    }

    /**
     * Test pelunasan can be created with proper data
     */
    public function test_pelunasan_can_be_created(): void
    {
        $anggota = MstAnggota::factory()->create();
        $pinjaman = TrsPinjaman::factory()->create([
            'nik' => $anggota->nik,
        ]);

        $pelunasan = TrsPelunasan::factory()->make([
            'nik' => $anggota->nik,
            'nomor_pinjaman' => $pinjaman->nomor_pinjaman,
        ]);

        $this->assertInstanceOf(TrsPelunasan::class, $pelunasan);
        $this->assertEquals($anggota->nik, $pelunasan->nik);
        $this->assertEquals($pinjaman->nomor_pinjaman, $pelunasan->nomor_pinjaman);
    }
}