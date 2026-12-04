<?php

namespace Tests\Unit\Helpers\Koperasi\Generator;

use App\Helpers\Koperasi\Generator\CicilanGenerator;
use App\Models\TrsPinjaman;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CicilanGeneratorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Set up test data in sys_enum table with correct format
        DB::table('sys_enum')->insert([
            ['idenum' => 'KOP_bunga_per_bulan', 'value' => '1%', 'name' => '1.0', 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'test', 'user_update' => 'test'],
            ['idenum' => 'KOP_nominal_per_paket', 'value' => '1000K', 'name' => '1000000', 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'test', 'user_update' => 'test'],
            ['idenum' => 'KOP_tenor', 'value' => '10 Bulan', 'name' => '10 bulan', 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'test', 'user_update' => 'test'],
            ['idenum' => 'KOP_tenor', 'value' => '12 Bulan', 'name' => '12 bulan', 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'test', 'user_update' => 'test'],
        ]);
    }

    /**
     * Test calculate method with nominal pinjaman
     */
    public function test_calculate_with_nominal_pinjaman(): void
    {
        $result = CicilanGenerator::calculate(
            nominalPinjaman: 10000000,
            tenorPinjaman: '10 bulan'
        );

        $this->assertIsArray($result);
        $this->assertArrayHasKey('tenor_bulan', $result);
        $this->assertArrayHasKey('pokok_per_bulan', $result);
        $this->assertArrayHasKey('bunga_per_bulan', $result);
        $this->assertArrayHasKey('total_angsuran', $result);
        $this->assertArrayHasKey('total_bunga', $result);
        $this->assertArrayHasKey('grand_total', $result);

        $this->assertEquals(10, $result['tenor_bulan']);
        $this->assertEquals(10000000, $result['total_pokok']);
    }

    /**
     * Test calculate method with jumlah paket
     */
    public function test_calculate_with_jumlah_paket(): void
    {
        $result = CicilanGenerator::calculate(
            jumlahPaket: 10,
            tenorPinjaman: '10 bulan'
        );

        $this->assertIsArray($result);
        $this->assertEquals(10, $result['tenor_bulan']);
        $this->assertEquals(10000000, $result['total_pokok']); // 10 * 1,000,000
    }

    /**
     * Test calculate method with schedule generation
     */
    public function test_calculate_with_schedule(): void
    {
        $result = CicilanGenerator::calculate(
            nominalPinjaman: 10000000,
            tenorPinjaman: '10 bulan',
            withSchedule: true
        );

        $this->assertArrayHasKey('jadwal_cicilan', $result);
        $this->assertIsArray($result['jadwal_cicilan']);
        $this->assertCount(10, $result['jadwal_cicilan']);

        // Check first installment
        $firstInstallment = $result['jadwal_cicilan'][0];
        $this->assertIsArray($firstInstallment);
        $this->assertArrayHasKey('bulan_ke', $firstInstallment);
        $this->assertArrayHasKey('nominal_pokok', $firstInstallment);
        $this->assertArrayHasKey('nominal_bunga', $firstInstallment);
        $this->assertArrayHasKey('total_angsuran', $firstInstallment);
    }

    /**
     * Test calculate correctly calculates interest
     */
    public function test_calculate_interest_calculation(): void
    {
        $result = CicilanGenerator::calculate(
            nominalPinjaman: 10000000,
            tenorPinjaman: '10 bulan'
        );

        $expectedInterestPerMonth = 10000000 * 0.01; // 1% per month
        $expectedTotalInterest = $expectedInterestPerMonth * 10;

        $this->assertEquals($expectedInterestPerMonth, $result['bunga_per_bulan']);
        $this->assertEquals($expectedTotalInterest, $result['total_bunga']);
    }

    /**
     * Test calculate with different tenor formats
     */
    public function test_calculate_with_different_tenor_formats(): void
    {
        $formats = [
            '10 bulan' => 10,
            '12 bulan' => 12,
        ];

        foreach ($formats as $format => $expected) {
            $result = CicilanGenerator::calculate(
                nominalPinjaman: 10000000,
                tenorPinjaman: $format
            );

            $this->assertEquals($expected, $result['tenor_bulan']);
        }
    }

    /**
     * Test generate method creates cicilan records
     */
    public function test_generate_creates_cicilan_records(): void
    {
        $pinjaman = TrsPinjaman::factory()->create([
            'nominal_pinjaman' => 10000000,
            'tenor_pinjaman' => '10 bulan',
            'bunga_pinjaman' => 1000000,
            'total_pinjaman' => 11000000,
            'periode_pencairan' => now()->format('mY'),
        ]);

        $result = CicilanGenerator::generate(
            $pinjaman->nomor_pinjaman,
            $pinjaman->nik,
            'testuser'
        );

        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('data', $result);
        $this->assertEquals(10, $result['data']['total_cicilan']);

        // Check database
        $this->assertDatabaseCount('trs_cicilan', 10);
    }

    /**
     * Test generate fails for non-existent pinjaman
     */
    public function test_generate_fails_for_non_existent_pinjaman(): void
    {
        $result = CicilanGenerator::generate(
            'NONEXISTENT',
            'NONEXISTENT',
            'testuser'
        );

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('tidak ditemukan', $result['message']);
    }

    /**
     * Test calculate grand total is correct
     */
    public function test_calculate_grand_total(): void
    {
        $result = CicilanGenerator::calculate(
            nominalPinjaman: 10000000,
            tenorPinjaman: '10 bulan'
        );

        $expectedGrandTotal = $result['total_pokok'] + $result['total_bunga'];

        $this->assertEquals($expectedGrandTotal, $result['grand_total']);
    }

    /**
     * Test calculate includes rumus info
     */
    public function test_calculate_includes_rumus_info(): void
    {
        $result = CicilanGenerator::calculate(
            nominalPinjaman: 10000000,
            tenorPinjaman: '10 bulan'
        );

        $this->assertArrayHasKey('rumus_info', $result);
        $this->assertIsArray($result['rumus_info']);
    }
}
