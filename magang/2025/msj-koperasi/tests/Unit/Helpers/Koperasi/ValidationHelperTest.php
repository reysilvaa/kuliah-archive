<?php

namespace Tests\Unit\Helpers\Koperasi;

use App\Helpers\Koperasi\ValidationHelper;
use App\Models\MstAnggota;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ValidationHelperTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Set up parent records for foreign key constraints
        DB::table('sys_gmenu')->insert([
            'gmenu' => 'KOP001',
            'name' => 'Test Group Menu',
            'urut' => 1,
            'isactive' => '1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('sys_dmenu')->insert([
            'dmenu' => 'KOP101',
            'gmenu' => 'KOP001',
            'name' => 'Test Detail Menu',
            'url' => '/test',
            'urut' => 1,
            'isactive' => '1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Set up test validation rules in sys_table
        DB::table('sys_table')->insert([
            [
                'gmenu' => 'KOP001',
                'dmenu' => 'KOP101',
                'field' => 'nik',
                'validate' => 'required|string|max:20',
                'urut' => 1,
                'isactive' => '1',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'gmenu' => 'KOP001',
                'dmenu' => 'KOP101',
                'field' => 'nama_lengkap',
                'validate' => 'required|string|max:100',
                'urut' => 2,
                'isactive' => '1',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * Test getValidationFromDatabase returns rules array
     */
    public function test_get_validation_from_database(): void
    {
        $result = ValidationHelper::getValidationFromDatabase('KOP101');

        $this->assertIsArray($result);
        $this->assertArrayHasKey('rules', $result);
        $this->assertArrayHasKey('nik', $result['rules']);
        $this->assertArrayHasKey('nama_lengkap', $result['rules']);
    }

    /**
     * Test validateAnggotaStore returns validation result
     */
    public function test_validate_anggota_store(): void
    {
        request()->merge([
            'nik' => 'TEST001',
            'nama_lengkap' => 'Test User',
            'jenis_kelamin' => 'L',
            'tanggal_bergabung' => now()->format('Y-m-d'),
            'isactive' => '1',
        ]);

        $result = ValidationHelper::validateAnggotaStore();

        $this->assertIsArray($result);
        $this->assertArrayHasKey('success', $result);
    }

    /**
     * Test validateAnggotaUpdate with current NIK
     */
    public function test_validate_anggota_update(): void
    {
        $anggota = MstAnggota::factory()->create();

        request()->merge([
            'nik' => $anggota->nik,
            'nama_lengkap' => 'Updated Name',
            'jenis_kelamin' => 'L',
            'tanggal_bergabung' => now()->format('Y-m-d'),
            'isactive' => '1',
        ]);

        $result = ValidationHelper::validateAnggotaUpdate($anggota->nik);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('success', $result);
    }

    /**
     * Test validation fails with empty required field
     */
    public function test_validation_fails_with_empty_required(): void
    {
        request()->merge([
            'nik' => '',
            'nama_lengkap' => '',
        ]);

        $result = ValidationHelper::validateAnggotaStore();

        $this->assertFalse($result['success']);
        $this->assertNotEmpty($result['errors']);
    }
}

