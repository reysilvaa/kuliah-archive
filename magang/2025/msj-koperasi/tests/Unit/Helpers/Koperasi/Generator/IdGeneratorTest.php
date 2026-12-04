<?php

namespace Tests\Unit\Helpers\Koperasi\Generator;

use App\Helpers\Koperasi\Generator\IdGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class IdGeneratorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Set up test configuration in sys_id table (MSJ Framework structure)
        DB::table('sys_id')->insert([
            // Configuration for KOP301 (pinjaman) - PJM{YYYY}{MM}{000}
            ['dmenu' => 'KOP301', 'source' => 'ext', 'internal' => '-', 'external' => 'PJM', 'urut' => 1, 'length' => 3, 'isactive' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['dmenu' => 'KOP301', 'source' => 'th4', 'internal' => '-', 'external' => '0', 'urut' => 2, 'length' => 4, 'isactive' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['dmenu' => 'KOP301', 'source' => 'bln', 'internal' => '-', 'external' => '0', 'urut' => 3, 'length' => 2, 'isactive' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['dmenu' => 'KOP301', 'source' => 'cnt', 'internal' => '-', 'external' => '0', 'urut' => 4, 'length' => 3, 'isactive' => '1', 'created_at' => now(), 'updated_at' => now()],
            
            // Configuration for KOP202 (pelunasan) - LNS{YYYY}{MM}{000}
            ['dmenu' => 'KOP202', 'source' => 'ext', 'internal' => '-', 'external' => 'LNS', 'urut' => 1, 'length' => 3, 'isactive' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['dmenu' => 'KOP202', 'source' => 'th4', 'internal' => '-', 'external' => '0', 'urut' => 2, 'length' => 4, 'isactive' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['dmenu' => 'KOP202', 'source' => 'bln', 'internal' => '-', 'external' => '0', 'urut' => 3, 'length' => 2, 'isactive' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['dmenu' => 'KOP202', 'source' => 'cnt', 'internal' => '-', 'external' => '0', 'urut' => 4, 'length' => 3, 'isactive' => '1', 'created_at' => now(), 'updated_at' => now()],
            
            // Configuration for KOP103 (periode) - PER{MM}{YYYY}{00}
            ['dmenu' => 'KOP103', 'source' => 'ext', 'internal' => '-', 'external' => 'PER', 'urut' => 1, 'length' => 3, 'isactive' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['dmenu' => 'KOP103', 'source' => 'bln', 'internal' => '-', 'external' => '0', 'urut' => 2, 'length' => 2, 'isactive' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['dmenu' => 'KOP103', 'source' => 'th4', 'internal' => '-', 'external' => '0', 'urut' => 3, 'length' => 4, 'isactive' => '1', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    /**
     * Test generate ID for pinjaman
     */
    public function test_generate_id_for_pinjaman(): void
    {
        $id = IdGenerator::generate('pinjaman');

        $this->assertNotEmpty($id);
        $this->assertStringStartsWith('PJM', $id);
        $this->assertEquals(12, strlen($id)); // PJM + YYYY + MM + 000
    }

    /**
     * Test generate ID for pelunasan
     */
    public function test_generate_id_for_pelunasan(): void
    {
        $id = IdGenerator::generate('pelunasan');

        $this->assertNotEmpty($id);
        $this->assertStringStartsWith('LNS', $id);
    }

    /**
     * Test generate ID for periode with specific month and year
     */
    public function test_generate_id_for_periode_with_month_year(): void
    {
        $id = IdGenerator::generate('periode', bulan: 5, tahun: 2025);

        $this->assertNotEmpty($id);
        $this->assertStringStartsWith('PER', $id);
        $this->assertStringContainsString('05', $id);
        $this->assertStringContainsString('2025', $id);
    }

    /**
     * Test sequential ID generation
     */
    public function test_sequential_id_generation(): void
    {
        $id1 = IdGenerator::generate('pinjaman');
        $id2 = IdGenerator::generate('pinjaman');
        $id3 = IdGenerator::generate('pinjaman');

        $this->assertNotEquals($id1, $id2);
        $this->assertNotEquals($id2, $id3);

        // Extract numbers from IDs
        $num1 = (int) substr($id1, -3);
        $num2 = (int) substr($id2, -3);
        $num3 = (int) substr($id3, -3);

        $this->assertEquals($num1 + 1, $num2);
        $this->assertEquals($num2 + 1, $num3);
    }

    /**
     * Test ID format includes current year and month
     */
    public function test_id_format_includes_current_year_month(): void
    {
        $id = IdGenerator::generate('pinjaman');

        $currentYear = now()->format('Y');
        $currentMonth = now()->format('m');

        $this->assertStringContainsString($currentYear, $id);
        $this->assertStringContainsString($currentMonth, $id);
    }

    /**
     * Test generate ID with type parameter
     */
    public function test_generate_id_with_type_parameter(): void
    {
        // Add configuration for KOP404 (debitKredit) - DEB/KRE{YYYY}{MM}{000}
        DB::table('sys_id')->insert([
            ['dmenu' => 'KOP404', 'source' => 'th4', 'internal' => '-', 'external' => '0', 'urut' => 1, 'length' => 4, 'isactive' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['dmenu' => 'KOP404', 'source' => 'bln', 'internal' => '-', 'external' => '0', 'urut' => 2, 'length' => 2, 'isactive' => '1', 'created_at' => now(), 'updated_at' => now()],
            ['dmenu' => 'KOP404', 'source' => 'cnt', 'internal' => '-', 'external' => '0', 'urut' => 3, 'length' => 3, 'isactive' => '1', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $id = IdGenerator::generate('debitKredit', 'debit');

        $this->assertNotEmpty($id);
        $this->assertStringStartsWith('DEB', $id);
    }

    /**
     * Test ID counter persists across generations
     */
    public function test_id_counter_persists(): void
    {
        // Generate first ID
        $id1 = IdGenerator::generate('pinjaman');
        $lastNum = (int) substr($id1, -3);

        // Create a new instance and generate another ID
        $id2 = IdGenerator::generate('pinjaman');
        $newNum = (int) substr($id2, -3);

        $this->assertEquals($lastNum + 1, $newNum);
    }

    /**
     * Test ID generation for different menu codes
     */
    public function test_id_generation_for_different_menus(): void
    {
        $pinjamanId = IdGenerator::generate('pinjaman');
        $pelunasanId = IdGenerator::generate('pelunasan');

        $this->assertStringStartsWith('PJM', $pinjamanId);
        $this->assertStringStartsWith('LNS', $pelunasanId);
        $this->assertNotEquals($pinjamanId, $pelunasanId);
    }
}
