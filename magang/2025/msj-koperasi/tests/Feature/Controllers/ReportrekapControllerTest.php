<?php

namespace Tests\Feature\Controllers;

use App\Http\Controllers\ReportrekapController;
use App\Models\MstAnggota;
use App\Models\TrsDebitKredit;
use App\Models\TrsPinjaman;
use App\Models\TrsPotongan;
use App\Models\TrsShu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReportrekapControllerTest extends TestCase
{

    /**
     * Test controller can be instantiated
     */
    public function test_controller_can_be_instantiated(): void
    {
        $controller = new ReportrekapController();
        $this->assertInstanceOf(ReportrekapController::class, $controller);
    }

    /**
     * Test report config structure is valid
     */
    public function test_report_config_structure_is_valid(): void
    {
        $controller = new ReportrekapController();
        
        // Use reflection to access private property
        $reflection = new \ReflectionClass($controller);
        $property = $reflection->getProperty('reportConfig');
        $property->setAccessible(true);
        $reportConfig = $property->getValue($controller);
        
        // Test each report type has required keys
        foreach ($reportConfig as $type => $config) {
            $this->assertArrayHasKey('title', $config);
            $this->assertArrayHasKey('class', $config);
            $this->assertArrayHasKey('icon', $config);
            $this->assertIsString($config['title']);
            $this->assertIsString($config['class']);
            $this->assertIsString($config['icon']);
        }
    }

    /**
     * Test report types are correctly defined
     */
    public function test_report_types_are_correctly_defined(): void
    {
        $controller = new ReportrekapController();
        
        // Use reflection to access private property
        $reflection = new \ReflectionClass($controller);
        $property = $reflection->getProperty('reportConfig');
        $property->setAccessible(true);
        $reportConfig = $property->getValue($controller);
        
        // Test specific report types exist
        $expectedTypes = ['pinjaman', 'shu', 'potongan', 'debitkredit'];
        
        foreach ($expectedTypes as $type) {
            $this->assertArrayHasKey($type, $reportConfig);
        }
        
        // Test specific report classes
        $this->assertEquals('App\Helpers\Koperasi\Report\PinjamanReport', $reportConfig['pinjaman']['class']);
        $this->assertEquals('App\Helpers\Koperasi\Report\ShuReport', $reportConfig['shu']['class']);
        $this->assertEquals('App\Helpers\Koperasi\Report\PotonganReport', $reportConfig['potongan']['class']);
        $this->assertEquals('App\Helpers\Koperasi\Report\DebitKreditReport', $reportConfig['debitkredit']['class']);
    }

    /**
     * Test controller extends MSJBaseController
     */
    public function test_controller_extends_msj_base_controller(): void
    {
        $controller = new ReportrekapController();
        $this->assertInstanceOf('App\Http\Controllers\MSJBaseController', $controller);
    }

    /**
     * Test report titles are user-friendly
     */
    public function test_report_titles_are_user_friendly(): void
    {
        $controller = new ReportrekapController();
        
        // Use reflection to access private property
        $reflection = new \ReflectionClass($controller);
        $property = $reflection->getProperty('reportConfig');
        $property->setAccessible(true);
        $reportConfig = $property->getValue($controller);
        
        // Test titles are descriptive
        $this->assertEquals('Laporan Pinjaman', $reportConfig['pinjaman']['title']);
        $this->assertEquals('Laporan SHU', $reportConfig['shu']['title']);
        $this->assertEquals('Laporan Potongan', $reportConfig['potongan']['title']);
        $this->assertEquals('Laporan Debit & Kredit', $reportConfig['debitkredit']['title']);
    }

    /**
     * Test report config contains expected report types
     */
    public function test_report_config_contains_expected_types(): void
    {
        $controller = new ReportrekapController();
        
        // Use reflection to access private property
        $reflection = new \ReflectionClass($controller);
        $property = $reflection->getProperty('reportConfig');
        $property->setAccessible(true);
        $reportConfig = $property->getValue($controller);
        
        $this->assertArrayHasKey('pinjaman', $reportConfig);
        $this->assertArrayHasKey('shu', $reportConfig);
        $this->assertArrayHasKey('potongan', $reportConfig);
        $this->assertArrayHasKey('debitkredit', $reportConfig);
    }

    /**
     * Test report icons are valid FontAwesome classes
     */
    public function test_report_icons_are_valid(): void
    {
        $controller = new ReportrekapController();
        
        // Use reflection to access private property
        $reflection = new \ReflectionClass($controller);
        $property = $reflection->getProperty('reportConfig');
        $property->setAccessible(true);
        $reportConfig = $property->getValue($controller);
        
        // Test icons start with 'fas fa-' (FontAwesome)
        foreach ($reportConfig as $type => $config) {
            $this->assertStringStartsWith('fas fa-', $config['icon']);
        }
        
        // Test specific icons
        $this->assertEquals('fas fa-money-bill-wave', $reportConfig['pinjaman']['icon']);
        $this->assertEquals('fas fa-trophy', $reportConfig['shu']['icon']);
        $this->assertEquals('fas fa-cut', $reportConfig['potongan']['icon']);
        $this->assertEquals('fas fa-exchange-alt', $reportConfig['debitkredit']['icon']);
    }
}

