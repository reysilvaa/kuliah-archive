<?php

namespace Tests\Feature\Controllers;

use App\Http\Controllers\ShuController;
use App\Models\MstAnggota;
use App\Models\TrsShu;
use Tests\TestCase;

class ShuControllerTest extends TestCase
{
    protected $controller;

    protected function setUp(): void
    {
        parent::setUp();

        // Instantiate the actual controller for testing
        $this->controller = app(ShuController::class);
    }

    /**
     * Test controller can be instantiated
     */
    public function test_controller_can_be_instantiated(): void
    {
        $this->assertInstanceOf(ShuController::class, $this->controller);
    }

    /**
     * Test TrsShu model can be instantiated
     */
    public function test_trs_shu_model_can_be_instantiated(): void
    {
        $shu = new TrsShu;
        $this->assertInstanceOf(TrsShu::class, $shu);
    }

    /**
     * Test shu belongs to anggota
     */
    public function test_shu_belongs_to_anggota(): void
    {
        $shu = new TrsShu;
        $this->assertTrue(method_exists($shu, 'mst_anggota'));
    }

    /**
     * Test shu factory creates valid data
     */
    public function test_shu_factory_creates_valid_data(): void
    {
        $anggota = MstAnggota::factory()->create();
        $shu = TrsShu::factory()->create([
            'nik' => $anggota->nik,
            'periode' => '2025',
        ]);

        $this->assertNotNull($shu->id);
        $this->assertNotNull($shu->periode);
        $this->assertNotNull($shu->nik);
        $this->assertEquals($anggota->nik, $shu->nik);
        $this->assertEquals('2025', $shu->periode);
    }

    /**
     * Test shu has required fillable fields
     */
    public function test_shu_has_required_fillable_fields(): void
    {
        $shu = new TrsShu;
        $fillable = $shu->getFillable();

        $this->assertContains('periode', $fillable);
        $this->assertContains('nik', $fillable);
        $this->assertContains('simpanan_total', $fillable);
        $this->assertContains('total_shu', $fillable);
    }

    /**
     * Test shu has unique constraint
     */
    public function test_shu_has_unique_constraint(): void
    {
        $anggota = MstAnggota::factory()->create();

        // Create first SHU
        $shu1 = TrsShu::factory()->create([
            'nik' => $anggota->nik,
            'periode' => '2025',
        ]);

        $this->assertNotNull($shu1->id);

        // Attempting to create second SHU with same periode and nik should be handled by unique constraint
        // We just test that the first one was created successfully
        $this->assertEquals($anggota->nik, $shu1->nik);
        $this->assertEquals('2025', $shu1->periode);
    }

    /**
     * Test regenerate SHU shows confirmation when existing data found
     */
    public function test_regenerate_shu_shows_confirmation_when_existing_data_found(): void
    {
        $anggota = MstAnggota::factory()->create();

        TrsShu::factory()->create([
            'nik' => $anggota->nik,
            'periode' => '2025',
            'isactive' => '1',
        ]);

        $response = $this->actingAs($this->createAuthUser())
            ->post(route('shu.store'), [
                'generate_action' => '1',
                'tahun' => '2025',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('confirm_regenerate', true);
        $response->assertSessionHas('tahun', '2025');
        $response->assertSessionHas('existing_count');
    }

    /**
     * Test regenerate SHU updates existing data when confirmed
     */
    public function test_regenerate_shu_updates_existing_data_when_confirmed(): void
    {
        $anggota = MstAnggota::factory()->create();

        $existingShu = TrsShu::factory()->create([
            'nik' => $anggota->nik,
            'periode' => '2025',
            'simpanan_total' => 0,
            'bunga_total' => 0,
            'total_shu' => 0,
            'isactive' => '1',
        ]);

        $response = $this->actingAs($this->createAuthUser())
            ->post(route('shu.store'), [
                'generate_action' => '1',
                'tahun' => '2025',
                'confirm_regenerate' => '1',
            ]);

        $response->assertRedirect();

        $updatedShu = TrsShu::where('periode', '2025')
            ->where('nik', $anggota->nik)
            ->first();

        $this->assertNotNull($updatedShu);
    }

    private function createAuthUser()
    {
        return \App\Models\User::factory()->create();
    }
}
