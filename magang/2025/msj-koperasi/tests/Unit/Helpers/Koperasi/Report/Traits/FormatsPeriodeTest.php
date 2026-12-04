<?php

namespace Tests\Unit\Helpers\Koperasi\Report\Traits;

use App\Helpers\Koperasi\Report\Traits\FormatsPeriode;
use Tests\TestCase;

class FormatsPeriodeTest extends TestCase
{
    use FormatsPeriode;

    /**
     * Test formatPeriode with valid MMYYYY format
     */
    public function test_format_periode_mmyyyy(): void
    {
        $result = self::formatPeriode('012025');

        $this->assertEquals('Jan 2025', $result);
    }

    /**
     * Test formatPeriode with all months
     */
    public function test_format_periode_all_months(): void
    {
        $expected = [
            '012025' => 'Jan 2025',
            '022025' => 'Feb 2025',
            '032025' => 'Mar 2025',
            '042025' => 'Apr 2025',
            '052025' => 'Mei 2025',
            '062025' => 'Jun 2025',
            '072025' => 'Jul 2025',
            '082025' => 'Agt 2025',
            '092025' => 'Sep 2025',
            '102025' => 'Okt 2025',
            '112025' => 'Nov 2025',
            '122025' => 'Des 2025',
        ];

        foreach ($expected as $periode => $expectedFormat) {
            $result = self::formatPeriode($periode);
            $this->assertEquals($expectedFormat, $result);
        }
    }

    /**
     * Test formatPeriode with invalid length returns original
     */
    public function test_format_periode_invalid_length(): void
    {
        $result = self::formatPeriode('12345');

        $this->assertEquals('12345', $result);
    }

    /**
     * Test formatPeriode with invalid month returns Unknown
     */
    public function test_format_periode_invalid_month(): void
    {
        $result = self::formatPeriode('132025'); // Invalid month 13

        // Invalid month will return the original string
        $this->assertEquals('132025', $result);
    }

    /**
     * Test formatPeriode with empty string
     */
    public function test_format_periode_empty_string(): void
    {
        $result = self::formatPeriode('');

        $this->assertEquals('-', $result);
    }

    /**
     * Test formatPeriode with different years
     */
    public function test_format_periode_different_years(): void
    {
        $this->assertEquals('Jan 2024', self::formatPeriode('012024'));
        $this->assertEquals('Jan 2025', self::formatPeriode('012025'));
        $this->assertEquals('Jan 2026', self::formatPeriode('012026'));
    }
}
