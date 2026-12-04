<?php

namespace Tests\Feature\Controllers;

use App\Http\Controllers\AnggotaController;
use App\Models\MstAnggota;
use App\Models\MstKaryawan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnggotaControllerTest extends TestCase
{
    use RefreshDatabase;
    
    protected $controller;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Instantiate the actual controller for testing
        $this->controller = new AnggotaController();
    }

    /**
     * Test controller can be instantiated
     */
    public function test_controller_can_be_instantiated(): void
    {
        $this->assertInstanceOf(AnggotaController::class, $this->controller);
    }

    /**
     * Test getKaryawanData method exists
     */
    public function test_get_karyawan_data_method_exists(): void
    {
        $this->assertTrue(method_exists($this->controller, 'getKaryawanData'));
    }

    /**
     * Test getKaryawanData returns proper response for existing karyawan
     */
    public function test_get_karyawan_data_returns_data(): void
    {
        // Create test data
        $karyawan = MstKaryawan::factory()->create([
            'nik' => 'TEST001',
            'nama_lengkap' => 'Test Karyawan',
        ]);

        // Test the actual method
        $response = $this->controller->getKaryawanData('TEST001');
        
        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);
        
        $data = $response->getData(true);
        $this->assertTrue($data['success']);
        $this->assertEquals('Test Karyawan', $data['data']['nama_lengkap']);
    }

    /**
     * Test getKaryawanData returns 404 for non-existent karyawan
     */
    public function test_get_karyawan_data_not_found(): void
    {
        $response = $this->controller->getKaryawanData('NONEXISTENT');
        
        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);
        $this->assertEquals(404, $response->getStatusCode());
        
        $data = $response->getData(true);
        $this->assertEquals('Data karyawan tidak ditemukan', $data['error']);
    }

    /**
     * Test MstAnggota model can be instantiated
     */
    public function test_mst_anggota_model_can_be_instantiated(): void
    {
        $anggota = new MstAnggota();
        $this->assertInstanceOf(MstAnggota::class, $anggota);
    }

    /**
     * Test MstKaryawan model can be instantiated
     */
    public function test_mst_karyawan_model_can_be_instantiated(): void
    {
        $karyawan = new MstKaryawan();
        $this->assertInstanceOf(MstKaryawan::class, $karyawan);
    }

    /**
     * Test models have required constants and methods
     */
    public function test_models_have_required_constants(): void
    {
        // Test MstAnggota constants
        $this->assertTrue(defined('App\Models\MstAnggota::FIELD_USER_ID'));
        
        // Test model relationships exist
        $anggota = new MstAnggota();
        $this->assertTrue(method_exists($anggota, 'user'));
        $this->assertTrue(method_exists($anggota, 'trs_cicilans'));
    }
}