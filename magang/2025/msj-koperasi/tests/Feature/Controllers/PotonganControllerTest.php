<?php

namespace Tests\Feature\Controllers;

use App\Http\Controllers\PotonganController;
use App\Models\MstAnggota;
use App\Models\TrsPotongan;
use Tests\TestCase;

class PotonganControllerTest extends TestCase
{
    protected $controller;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Instantiate the actual controller for testing
        $this->controller = app(PotonganController::class);
    }

    /**
     * Test controller can be instantiated
     */
    public function test_controller_can_be_instantiated(): void
    {
        $this->assertInstanceOf(PotonganController::class, $this->controller);
    }

    /**
     * Test TrsPotongan model can be instantiated
     */
    public function test_trs_potongan_model_can_be_instantiated(): void
    {
        $potongan = new TrsPotongan();
        $this->assertInstanceOf(TrsPotongan::class, $potongan);
    }

    /**
     * Test potongan has composite primary key
     */
    public function test_potongan_has_composite_primary_key(): void
    {
        $anggota = MstAnggota::factory()->create();
        $potongan = TrsPotongan::factory()->create([
            'nik' => $anggota->nik,
            'periode' => '012025',
        ]);

        $key = $potongan->getKey();
        $this->assertIsArray($key);
        $this->assertArrayHasKey('periode', $key);
        $this->assertArrayHasKey('nik', $key);
    }

    /**
     * Test potongan belongs to anggota
     */
    public function test_potongan_belongs_to_anggota(): void
    {
        $potongan = new TrsPotongan();
        $this->assertTrue(method_exists($potongan, 'anggota'));
    }

    /**
     * Test potongan factory creates valid data
     */
    public function test_potongan_factory_creates_valid_data(): void
    {
        $anggota = MstAnggota::factory()->create();
        $potongan = TrsPotongan::factory()->create([
            'nik' => $anggota->nik,
        ]);
        
        $this->assertNotNull($potongan->periode);
        $this->assertNotNull($potongan->nik);
        $this->assertEquals($anggota->nik, $potongan->nik);
    }
}