<?php

namespace Tests\Feature\Controllers;

use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Http\Controllers\PengajuanPinjamanController;
use App\Models\MstAnggota;
use App\Models\TrsPinjaman;
use App\Models\User;
use Tests\TestCase;

class PengajuanPinjamanControllerTest extends TestCase
{
    // Removed RefreshDatabase trait to avoid database issues

    /**
     * Test controller can be instantiated
     */
    public function test_controller_can_be_instantiated(): void
    {
        $controller = new PengajuanPinjamanController();
        $this->assertInstanceOf(PengajuanPinjamanController::class, $controller);
    }

    /**
     * Test controller extends MSJBaseController
     */
    public function test_controller_extends_msj_base_controller(): void
    {
        $controller = new PengajuanPinjamanController();
        $this->assertInstanceOf('App\Http\Controllers\MSJBaseController', $controller);
    }

    /**
     * Test KoperasiConstants has required values
     */
    public function test_koperasi_constants_has_required_values(): void
    {
        $this->assertNotEmpty(KoperasiConstants::STATUS_PENDING);
        $this->assertNotEmpty(KoperasiConstants::STATUS_APPROVED);
        $this->assertNotEmpty(KoperasiConstants::STATUS_REJECTED);
        $this->assertNotEmpty(KoperasiConstants::ROLE_KETUA_ADMIN);
    }

    /**
     * Test TrsPinjaman model can be instantiated
     */
    public function test_trs_pinjaman_model_can_be_instantiated(): void
    {
        $pinjaman = new TrsPinjaman();
        $this->assertInstanceOf(TrsPinjaman::class, $pinjaman);
        $this->assertTrue(method_exists($pinjaman, 'anggota'));
    }

    /**
     * Test MstAnggota model can be instantiated
     */
    public function test_mst_anggota_model_can_be_instantiated(): void
    {
        $anggota = new MstAnggota();
        $this->assertInstanceOf(MstAnggota::class, $anggota);
        $this->assertTrue(method_exists($anggota, 'user'));
    }

    /**
     * Test User model can be instantiated
     */
    public function test_user_model_can_be_instantiated(): void
    {
        $user = new User();
        $this->assertInstanceOf(User::class, $user);
        $this->assertTrue(method_exists($user, 'mst_anggota'));
    }

    /**
     * Test models have required constants
     */
    public function test_models_have_required_constants(): void
    {
        $this->assertTrue(defined('App\Models\TrsPinjaman::FIELD_NOMOR_PINJAMAN'));
        $this->assertTrue(defined('App\Models\TrsPinjaman::FIELD_NIK'));
        $this->assertTrue(defined('App\Models\MstAnggota::FIELD_NIK'));
        $this->assertTrue(defined('App\Models\MstAnggota::FIELD_ISACTIVE'));
    }
}