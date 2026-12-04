<?php

namespace Tests\Feature\Controllers;

use App\Http\Controllers\PeriodeController;
use App\Models\MstPeriode;
use Tests\TestCase;

class PeriodeControllerTest extends TestCase
{
    protected $controller;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Instantiate the actual controller for testing
        $this->controller = app(PeriodeController::class);
    }

    /**
     * Test controller can be instantiated
     */
    public function test_controller_can_be_instantiated(): void
    {
        $this->assertInstanceOf(PeriodeController::class, $this->controller);
    }

    /**
     * Test MstPeriode model can be instantiated
     */
    public function test_mst_periode_model_can_be_instantiated(): void
    {
        $periode = new MstPeriode();
        $this->assertInstanceOf(MstPeriode::class, $periode);
    }

    /**
     * Test periode can be created with factory
     */
    public function test_periode_can_be_created_with_factory(): void
    {
        $periode = MstPeriode::factory()->make([
            'periode_pencairan' => '012025',
            'isactive' => '1',
        ]);

        $this->assertInstanceOf(MstPeriode::class, $periode);
        $this->assertEquals('012025', $periode->periode_pencairan);
        $this->assertEquals('1', $periode->isactive);
    }

    /**
     * Test periode has required fillable fields
     */
    public function test_periode_has_required_fillable_fields(): void
    {
        $periode = new MstPeriode();
        $fillable = $periode->getFillable();
        
        $this->assertContains('periode_pencairan', $fillable);
        $this->assertContains('isactive', $fillable);
    }

    /**
     * Test periode factory creates valid data
     */
    public function test_periode_factory_creates_valid_data(): void
    {
        $periode = MstPeriode::factory()->create();
        
        $this->assertNotNull($periode->id);
        $this->assertNotNull($periode->periode_pencairan);
        $this->assertNotNull($periode->isactive);
    }
}