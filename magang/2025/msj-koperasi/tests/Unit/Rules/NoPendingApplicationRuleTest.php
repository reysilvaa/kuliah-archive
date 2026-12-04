<?php

namespace Tests\Unit\Rules;

use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Models\TrsPinjaman;
use App\Rules\NoPendingApplicationRule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NoPendingApplicationRuleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test rule passes when no pending applications exist
     */
    public function test_passes_when_no_pending_applications(): void
    {
        $nik = 'TEST001';
        $rule = new NoPendingApplicationRule($nik);
        $passed = true;

        $rule->validate('nik', $nik, function ($message) use (&$passed) {
            $passed = false;
        });

        $this->assertTrue($passed);
    }

    /**
     * Test rule fails when pending application exists
     */
    public function test_fails_when_pending_application_exists(): void
    {
        $pinjaman = TrsPinjaman::factory()->create([
            'status_approval' => KoperasiConstants::STATUS_PENDING,
            'isactive' => KoperasiConstants::VALUE_ACTIVE,
        ]);

        $rule = new NoPendingApplicationRule($pinjaman->nik);
        $failMessage = null;

        $rule->validate('nik', $pinjaman->nik, function ($message) use (&$failMessage) {
            $failMessage = $message;
        });

        $this->assertNotNull($failMessage);
        $this->assertStringContainsString('sedang diproses', $failMessage);
        $this->assertStringContainsString($pinjaman->nomor_pinjaman, $failMessage);
    }

    /**
     * Test rule fails when approved application waiting for transfer
     */
    public function test_fails_when_approved_waiting_transfer(): void
    {
        $pinjaman = TrsPinjaman::factory()->create([
            'status_approval' => KoperasiConstants::STATUS_APPROVED,
            'level_approval' => '3',
            'tanggal_transfer' => null,
            'isactive' => KoperasiConstants::VALUE_ACTIVE,
        ]);

        $rule = new NoPendingApplicationRule($pinjaman->nik);
        $failMessage = null;

        $rule->validate('nik', $pinjaman->nik, function ($message) use (&$failMessage) {
            $failMessage = $message;
        });

        $this->assertNotNull($failMessage);
        $this->assertStringContainsString('menunggu transfer', $failMessage);
    }

    /**
     * Test rule passes when application is approved and transferred
     */
    public function test_passes_when_application_transferred(): void
    {
        $pinjaman = TrsPinjaman::factory()->create([
            'status_approval' => KoperasiConstants::STATUS_APPROVED,
            'level_approval' => '3',
            'tanggal_transfer' => now(),
            'isactive' => KoperasiConstants::VALUE_ACTIVE,
        ]);

        $rule = new NoPendingApplicationRule($pinjaman->nik);
        $passed = true;

        $rule->validate('nik', $pinjaman->nik, function ($message) use (&$passed) {
            $passed = false;
        });

        $this->assertTrue($passed);
    }

    /**
     * Test rule passes when application is rejected
     */
    public function test_passes_when_application_rejected(): void
    {
        $pinjaman = TrsPinjaman::factory()->create([
            'status_approval' => KoperasiConstants::STATUS_REJECTED,
            'isactive' => KoperasiConstants::VALUE_ACTIVE,
        ]);

        $rule = new NoPendingApplicationRule($pinjaman->nik);
        $passed = true;

        $rule->validate('nik', $pinjaman->nik, function ($message) use (&$passed) {
            $passed = false;
        });

        $this->assertTrue($passed);
    }

    /**
     * Test rule with empty NIK
     */
    public function test_rule_with_empty_nik(): void
    {
        $rule = new NoPendingApplicationRule;
        $passed = true;

        $rule->validate('nik', '', function ($message) use (&$passed) {
            $passed = false;
        });

        $this->assertTrue($passed);
    }

    /**
     * Test rule uses attribute value when NIK not provided in constructor
     */
    public function test_uses_attribute_value_when_nik_not_in_constructor(): void
    {
        $pinjaman = TrsPinjaman::factory()->create([
            'status_approval' => KoperasiConstants::STATUS_PENDING,
            'isactive' => KoperasiConstants::VALUE_ACTIVE,
        ]);

        $rule = new NoPendingApplicationRule; // No NIK in constructor
        $failMessage = null;

        $rule->validate('nik', $pinjaman->nik, function ($message) use (&$failMessage) {
            $failMessage = $message;
        });

        $this->assertNotNull($failMessage);
    }
}
