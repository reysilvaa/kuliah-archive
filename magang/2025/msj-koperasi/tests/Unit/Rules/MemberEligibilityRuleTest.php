<?php

namespace Tests\Unit\Rules;

use App\Models\MstAnggota;
use App\Rules\MemberEligibilityRule;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberEligibilityRuleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test parsePeriodeToDate with YYYYMM format
     */
    public function test_parse_periode_yyyymm_format(): void
    {
        $periode = '202510'; // October 2025
        $result = MemberEligibilityRule::parsePeriodeToDate($periode);

        $this->assertInstanceOf(Carbon::class, $result);
        $this->assertEquals('2025-10-01', $result->format('Y-m-d'));
    }

    /**
     * Test parsePeriodeToDate with MMYYYY format
     */
    public function test_parse_periode_mmyyyy_format(): void
    {
        $periode = '102025'; // October 2025
        $result = MemberEligibilityRule::parsePeriodeToDate($periode);

        $this->assertInstanceOf(Carbon::class, $result);
        $this->assertEquals('2025-10-01', $result->format('Y-m-d'));
    }

    /**
     * Test parsePeriodeToDate with invalid format
     */
    public function test_parse_periode_invalid_format(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $periode = '12345'; // Invalid - not 6 digits
        MemberEligibilityRule::parsePeriodeToDate($periode);
    }

    /**
     * Test validateMemberEligibility when member is eligible
     */
    public function test_validate_member_eligible(): void
    {
        $joinDate = Carbon::now()->subMonths(3)->startOfMonth();
        $periode = Carbon::now()->format('Ym');

        $result = MemberEligibilityRule::validateMemberEligibility($joinDate, $periode);

        $this->assertTrue($result['eligible']);
        $this->assertEquals('eligible', $result['type']);
    }

    /**
     * Test validateMemberEligibility when member joins in check period
     */
    public function test_validate_member_join_month(): void
    {
        $joinDate = Carbon::now()->startOfMonth();
        $periode = Carbon::now()->format('Ym');

        $result = MemberEligibilityRule::validateMemberEligibility($joinDate, $periode);

        $this->assertFalse($result['eligible']);
        $this->assertEquals('join_month', $result['type']);
    }

    /**
     * Test validateMemberEligibility when member not joined yet
     */
    public function test_validate_member_not_joined_yet(): void
    {
        $joinDate = Carbon::now()->addMonths(2)->startOfMonth();
        $periode = Carbon::now()->format('Ym');

        $result = MemberEligibilityRule::validateMemberEligibility($joinDate, $periode);

        $this->assertFalse($result['eligible']);
        $this->assertEquals('not_joined_yet', $result['type']);
    }

    /**
     * Test validateMemberEligibility with invalid date
     */
    public function test_validate_member_invalid_date(): void
    {
        $invalidDate = 'invalid-date';
        $periode = Carbon::now()->format('Ym');

        $result = MemberEligibilityRule::validateMemberEligibility($invalidDate, $periode);

        $this->assertFalse($result['eligible']);
        $this->assertEquals('invalid_date', $result['type']);
    }

    /**
     * Test rule validation passes for eligible member
     */
    public function test_rule_passes_for_eligible_member(): void
    {
        $member = MstAnggota::factory()->create([
            'tanggal_bergabung' => Carbon::now()->subMonths(3)->startOfMonth(),
            'isactive' => '1',
        ]);

        $rule = new MemberEligibilityRule(Carbon::now()->format('Ym'));
        $passed = true;

        $rule->validate('nik', $member->nik, function ($message) use (&$passed) {
            $passed = false;
        });

        $this->assertTrue($passed);
    }

    /**
     * Test rule validation fails for join month
     */
    public function test_rule_fails_for_join_month(): void
    {
        $member = MstAnggota::factory()->create([
            'tanggal_bergabung' => Carbon::now()->startOfMonth(),
            'isactive' => '1',
        ]);

        $rule = new MemberEligibilityRule(Carbon::now()->format('Ym'));
        $failMessage = null;

        $rule->validate('nik', $member->nik, function ($message) use (&$failMessage) {
            $failMessage = $message;
        });

        $this->assertNotNull($failMessage);
        $this->assertStringContainsString('Bulan bergabung', $failMessage);
    }

    /**
     * Test rule validation with empty value
     */
    public function test_rule_with_empty_value(): void
    {
        $rule = new MemberEligibilityRule;
        $passed = true;

        $rule->validate('nik', '', function ($message) use (&$passed) {
            $passed = false;
        });

        $this->assertTrue($passed, 'Rule should pass for empty value');
    }

    /**
     * Test rule validation for non-existent member
     */
    public function test_rule_fails_for_non_existent_member(): void
    {
        $rule = new MemberEligibilityRule;
        $failMessage = null;

        $rule->validate('nik', 'NON_EXISTENT_NIK', function ($message) use (&$failMessage) {
            $failMessage = $message;
        });

        $this->assertNotNull($failMessage);
        $this->assertStringContainsString('tidak ditemukan', $failMessage);
    }
}
