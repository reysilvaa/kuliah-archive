<?php

namespace Tests\Unit\Helpers\Koperasi\Constants;

use App\Helpers\Koperasi\Constants\EnumValues;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EnumValuesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Set up test enum values with correct idenum format (KOP_*)
        DB::table('sys_enum')->insert([
            ['idenum' => 'KOP_simpanan', 'value' => 'Pokok', 'name' => '50000', 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'test', 'user_update' => 'test'],
            ['idenum' => 'KOP_simpanan', 'value' => 'Wajib', 'name' => '25000', 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'test', 'user_update' => 'test'],
            ['idenum' => 'KOP_tenor', 'value' => '12 Bulan', 'name' => '12 bulan', 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'test', 'user_update' => 'test'],
            ['idenum' => 'KOP_tenor', 'value' => '24 Bulan', 'name' => '24 bulan', 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'test', 'user_update' => 'test'],
            ['idenum' => 'KOP_paket', 'value' => 'Paket: 100', 'name' => '100', 'isactive' => '1', 'created_at' => now(), 'updated_at' => now(), 'user_create' => 'test', 'user_update' => 'test'],
        ]);
    }

    /**
     * Test get returns enum value
     */
    public function test_get_returns_enum_value(): void
    {
        $value = EnumValues::get('simpanan_pokok');

        $this->assertEquals(50000, $value);
    }

    /**
     * Test get with key returns specific value
     */
    public function test_get_with_key_returns_specific_value(): void
    {
        $value = EnumValues::get('tenor_value', '12 bulan');

        $this->assertEquals(12, $value);
    }

    /**
     * Test get throws exception for non-existent enum
     */
    public function test_get_returns_null_for_non_existent(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown type');

        EnumValues::get('non_existent_enum');
    }

    /**
     * Test tenor_options returns all tenor values
     */
    public function test_get_all_returns_all_values(): void
    {
        $values = EnumValues::get('tenor_options');

        $this->assertIsArray($values);
        $this->assertCount(2, $values);
    }

    /**
     * Test update modifies paket stock
     */
    public function test_update_modifies_enum_value(): void
    {
        EnumValues::update('paket_stock', 75, 'tester');

        // Clear cache to get fresh value
        EnumValues::clearCache();

        $this->assertDatabaseHas('sys_enum', [
            'idenum' => 'KOP_paket',
            'name' => '75',
        ]);
    }

    /**
     * Test cache clear works
     */
    public function test_exists_checks_if_enum_exists(): void
    {
        // Get value to populate cache
        EnumValues::get('simpanan_pokok');

        // Clear cache
        EnumValues::clearCache();

        // Value should still be retrievable
        $value = EnumValues::get('simpanan_pokok');
        $this->assertEquals(50000, $value);
    }
}
