<?php

namespace Tests\Unit\Rules;

use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Models\TrsCicilan;
use App\Models\TrsPinjaman;
use App\Rules\TopUpEligibilityRule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TopUpEligibilityRuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Set default max_topup_cicilan value
        DB::table('sys_enum')->updateOrInsert(
            ['idenum' => 'max_topup_cicilan', 'value' => '3'],
            ['name' => 'Maksimal Cicilan Top Up', 'created_at' => now(), 'updated_at' => now()]
        );
    }

    /**
     * Test rule passes for non-top-up application
     */
    public function test_passes_for_non_topup_application(): void
    {
        $rule = new TopUpEligibilityRule('TEST001', KoperasiConstants::JENIS_PENGAJUAN_BARU);
        $passed = true;

        $rule->validate('nik', 'TEST001', function ($message) use (&$passed) {
            $passed = false;
        });

        $this->assertTrue($passed);
    }

    /**
     * Test rule fails when no active loan exists for top-up
     */
    public function test_fails_when_no_active_loan_for_topup(): void
    {
        $rule = new TopUpEligibilityRule('TEST001', KoperasiConstants::JENIS_PENGAJUAN_TOP_UP);
        $failMessage = null;

        $rule->validate('nik', 'TEST001', function ($message) use (&$failMessage) {
            $failMessage = $message;
        });

        $this->assertNotNull($failMessage);
        $this->assertStringContainsString('tidak memiliki pinjaman aktif', (string) $failMessage);
    }

    /**
     * Test rule fails when remaining installments exceed maximum
     */
    public function test_fails_when_remaining_exceeds_maximum(): void
    {
        $pinjaman = TrsPinjaman::factory()->create([
            'status_approval' => KoperasiConstants::STATUS_TRANSFERRED,
            'isactive' => KoperasiConstants::VALUE_ACTIVE,
        ]);

        // Create 5 unpaid installments (exceeds max of 3) with different periods and angsuran_ke
        for ($i = 1; $i <= 5; $i++) {
            TrsCicilan::factory()->create([
                'nomor_pinjaman' => $pinjaman->nomor_pinjaman,
                'nik' => $pinjaman->nik,
                'periode' => sprintf('%02d2025', $i), // Different periods: 012025, 022025, etc.
                'angsuran_ke' => $i, // Different angsuran_ke to avoid unique constraint violation
                'isbayar' => KoperasiConstants::VALUE_UNPAID,
                'isactive' => KoperasiConstants::VALUE_ACTIVE,
            ]);
        }

        $rule = new TopUpEligibilityRule($pinjaman->nik, KoperasiConstants::JENIS_PENGAJUAN_TOP_UP);
        $failMessage = null;

        $rule->validate('nik', $pinjaman->nik, function ($message) use (&$failMessage) {
            $failMessage = $message;
        });

        $this->assertNotNull($failMessage);
        $this->assertStringContainsString('Masih ada 5 cicilan', (string) $failMessage);
    }

    /**
     * Test rule passes when remaining installments within limit
     */
    public function test_passes_when_remaining_within_limit(): void
    {
        $pinjaman = TrsPinjaman::factory()->create([
            'status_approval' => KoperasiConstants::STATUS_TRANSFERRED,
            'isactive' => KoperasiConstants::VALUE_ACTIVE,
        ]);

        // Create 2 unpaid installments (within max of 3) with different periods and angsuran_ke
        for ($i = 6; $i <= 7; $i++) {
            TrsCicilan::factory()->create([
                'nomor_pinjaman' => $pinjaman->nomor_pinjaman,
                'nik' => $pinjaman->nik,
                'periode' => sprintf('%02d2025', $i), // Different periods: 062025, 072025
                'angsuran_ke' => $i, // Different angsuran_ke to avoid unique constraint violation
                'isbayar' => KoperasiConstants::VALUE_UNPAID,
                'isactive' => KoperasiConstants::VALUE_ACTIVE,
            ]);
        }

        $rule = new TopUpEligibilityRule($pinjaman->nik, KoperasiConstants::JENIS_PENGAJUAN_TOP_UP);
        $passed = true;

        $rule->validate('nik', $pinjaman->nik, function ($message) use (&$passed) {
            $passed = false;
        });

        $this->assertTrue($passed);
    }

    /**
     * Test rule fails when all installments are paid
     */
    public function test_fails_when_all_paid(): void
    {
        $pinjaman = TrsPinjaman::factory()->create([
            'status_approval' => KoperasiConstants::STATUS_TRANSFERRED,
            'isactive' => KoperasiConstants::VALUE_ACTIVE,
        ]);

        // Create paid installments with different periods and angsuran_ke
        for ($i = 8; $i <= 10; $i++) {
            TrsCicilan::factory()->create([
                'nomor_pinjaman' => $pinjaman->nomor_pinjaman,
                'nik' => $pinjaman->nik,
                'periode' => sprintf('%02d2025', $i), // Different periods: 082025, 092025, 102025
                'angsuran_ke' => $i, // Different angsuran_ke to avoid unique constraint violation
                'isbayar' => KoperasiConstants::VALUE_PAID,
                'isactive' => KoperasiConstants::VALUE_ACTIVE,
            ]);
        }

        $rule = new TopUpEligibilityRule($pinjaman->nik, KoperasiConstants::JENIS_PENGAJUAN_TOP_UP);
        $failMessage = null;

        $rule->validate('nik', $pinjaman->nik, function ($message) use (&$failMessage) {
            $failMessage = $message;
        });

        $this->assertNotNull($failMessage);
        $this->assertStringContainsString('Semua cicilan sudah lunas', (string) $failMessage);
    }

    /**
     * Test checkEligibility static method
     */
    public function test_check_eligibility_static_method(): void
    {
        $pinjaman = TrsPinjaman::factory()->create([
            'status_approval' => KoperasiConstants::STATUS_TRANSFERRED,
            'isactive' => KoperasiConstants::VALUE_ACTIVE,
        ]);

        // Create 2 unpaid installments with different periods and angsuran_ke
        for ($i = 11; $i <= 12; $i++) {
            TrsCicilan::factory()->create([
                'nomor_pinjaman' => $pinjaman->nomor_pinjaman,
                'nik' => $pinjaman->nik,
                'periode' => sprintf('%02d2025', $i), // Different periods: 112025, 122025
                'angsuran_ke' => $i, // Different angsuran_ke to avoid unique constraint violation
                'isbayar' => KoperasiConstants::VALUE_UNPAID,
                'isactive' => KoperasiConstants::VALUE_ACTIVE,
            ]);
        }

        $result = TopUpEligibilityRule::checkEligibility($pinjaman->nik);

        $this->assertTrue($result['eligible']);
        $this->assertEquals(KoperasiConstants::JENIS_PENGAJUAN_TOP_UP, $result['jenis_pengajuan']);
        $this->assertEquals(2, $result['sisa_cicilan']);
    }

    /**
     * Test checkEligibility when no active loan
     */
    public function test_check_eligibility_no_active_loan(): void
    {
        $result = TopUpEligibilityRule::checkEligibility('NO_LOAN_NIK');

        $this->assertTrue($result['eligible']);
        $this->assertEquals(KoperasiConstants::JENIS_PENGAJUAN_BARU, $result['jenis_pengajuan']);
    }

    /**
     * Test rule with empty NIK
     */
    public function test_rule_with_empty_nik(): void
    {
        $rule = new TopUpEligibilityRule(null, KoperasiConstants::JENIS_PENGAJUAN_TOP_UP);
        $passed = true;

        $rule->validate('nik', '', function ($message) use (&$passed) {
            $passed = false;
        });

        $this->assertTrue($passed);
    }
}
