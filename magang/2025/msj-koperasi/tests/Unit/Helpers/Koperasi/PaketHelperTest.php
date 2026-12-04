<?php

namespace Tests\Unit\Helpers\Koperasi;

use App\Helpers\Koperasi\Constants\EnumValues;
use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Helpers\Koperasi\PaketHelper;
use App\Models\MstAnggota;
use App\Models\TrsPinjaman;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PaketHelperTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Set up test data in sys_enum table
        DB::table('sys_enum')->insert([
            'idenum' => 'KOP_paket',
            'name' => '100',
            'value' => 'Paket',
            'isactive' => '1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('sys_enum')->insert([
            'idenum' => 'KOP_nominal_per_paket',
            'name' => '1000000',
            'value' => 'Nominal',
            'isactive' => '1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Clear cache to ensure fresh data
        EnumValues::clearCache();
    }

    /**
     * Test get method returns package stock
     */
    public function test_get_returns_package_stock(): void
    {
        $stock = PaketHelper::get();

        $this->assertIsInt($stock);
        $this->assertEquals(100, $stock);
    }

    /**
     * Test validate method with valid request
     */
    public function test_validate_with_valid_request(): void
    {
        $result = PaketHelper::validate(50);

        $this->assertTrue($result['valid']);
        $this->assertStringContainsString('Available', $result['message']);
    }

    /**
     * Test validate method with zero request
     */
    public function test_validate_with_zero_request(): void
    {
        $result = PaketHelper::validate(0);

        // Helper menganggap 0 sebagai valid karena 0 <= available stock
        $this->assertTrue($result['valid']);
        $this->assertStringContainsString('Available', $result['message']);
    }

    /**
     * Test validate method with request exceeding stock
     */
    public function test_validate_with_request_exceeding_stock(): void
    {
        $result = PaketHelper::validate(150);

        $this->assertFalse($result['valid']);
        $this->assertStringContainsString('Insufficient', $result['message']);
    }

    /**
     * Test validate method with negative request
     */
    public function test_validate_with_negative_request(): void
    {
        $result = PaketHelper::validate(-10);

        // Helper menganggap -10 sebagai valid karena -10 <= available stock
        $this->assertTrue($result['valid']);
        $this->assertStringContainsString('Available', $result['message']);
    }

    /**
     * Test update method with SET operation
     */
    public function test_update_with_set_operation(): void
    {
        $result = PaketHelper::update(75, 'testuser', KoperasiConstants::PACKAGE_OP_SET);

        $this->assertTrue($result);
        $this->assertEquals(75, PaketHelper::get());
    }

    /**
     * Test update method with ADD operation
     */
    public function test_update_with_add_operation(): void
    {
        $initialStock = PaketHelper::get();

        $result = PaketHelper::update(25, 'testuser', KoperasiConstants::PACKAGE_OP_INCREASE);

        $this->assertTrue($result);
        $this->assertEquals($initialStock + 25, PaketHelper::get());
    }

    /**
     * Test update method with SUBTRACT operation
     */
    public function test_update_with_subtract_operation(): void
    {
        $initialStock = PaketHelper::get();

        $result = PaketHelper::update(20, 'testuser', KoperasiConstants::PACKAGE_OP_REDUCE);

        $this->assertTrue($result);
        $this->assertEquals($initialStock - 20, PaketHelper::get());
    }

    /**
     * Test update method prevents negative stock
     */
    public function test_update_prevents_negative_stock(): void
    {
        // Set stock to 10
        PaketHelper::update(10, 'testuser', KoperasiConstants::PACKAGE_OP_SET);

        // Try to subtract 20 (would result in -10, but helper uses max(0, result))
        $result = PaketHelper::update(20, 'testuser', KoperasiConstants::PACKAGE_OP_REDUCE);

        $this->assertTrue($result); // Operation succeeds
        $this->assertEquals(0, PaketHelper::get()); // Stock becomes 0, not negative
    }

    /**
     * Test getStatistics method
     */
    public function test_get_statistics(): void
    {
        $stats = PaketHelper::getStatistics();

        $this->assertIsArray($stats);
        $this->assertArrayHasKey('paket_tersedia', $stats);
        $this->assertArrayHasKey('paket_terpakai', $stats);
        $this->assertArrayHasKey('saldo_kumulatif', $stats);
        $this->assertArrayHasKey('nominal_per_paket', $stats);
    }

    /**
     * Test calculate method for total packages
     */
    public function test_calculate_total_packages(): void
    {
        // Create anggota first for foreign key constraint
        $anggota = MstAnggota::factory()->create(['nik' => 'TEST001']);
        
        // Create some test loans
        TrsPinjaman::factory()->create([
            'nomor_pinjaman' => 'PJM001',
            'nik' => $anggota->nik,
            'jumlah_paket_dipilih' => 10,
            'nominal_pinjaman' => 10000000,
            'bunga_pinjaman' => 500000,
            'total_pinjaman' => 10500000,
            'tenor_pinjaman' => '10 Bulan',
            'tujuan_pinjaman' => 'Modal usaha',
            'jenis_pengajuan' => 'baru',
            'status_approval' => 'approve',
            'level_approval' => '3',
            'tanggal_pengajuan' => now(),
            'isactive' => '1',
        ]);

        $totalPackages = PaketHelper::calculate('used_packages');

        $this->assertIsInt($totalPackages);
        $this->assertGreaterThanOrEqual(10, $totalPackages);
    }
}
