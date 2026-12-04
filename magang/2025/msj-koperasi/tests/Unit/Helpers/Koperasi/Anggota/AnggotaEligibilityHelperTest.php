<?php

namespace Tests\Unit\Helpers\Koperasi\Anggota;

use App\Helpers\Koperasi\Anggota\AnggotaEligibilityHelper;
use App\Models\MstAnggota;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnggotaEligibilityHelperTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test checkEligibility with empty NIK
     */
    public function test_check_eligibility_with_empty_nik(): void
    {
        $result = AnggotaEligibilityHelper::checkEligibility('');

        $this->assertFalse($result['eligible']);
        $this->assertStringContainsString('NIK', $result['message']);
    }

    /**
     * Test checkEligibility with eligible member
     */
    public function test_check_eligibility_with_eligible_member(): void
    {
        $anggota = MstAnggota::factory()->create([
            'tanggal_bergabung' => Carbon::now()->subMonths(3)->startOfMonth(),
            'isactive' => '1',
        ]);

        $periode = Carbon::now()->format('Ym');
        $result = AnggotaEligibilityHelper::checkEligibility($anggota->nik, $periode);

        $this->assertTrue($result['eligible']);
        $this->assertStringContainsString('memenuhi syarat', $result['message']);
    }

    /**
     * Test checkEligibility with non-existent member
     */
    public function test_check_eligibility_with_non_existent_member(): void
    {
        $result = AnggotaEligibilityHelper::checkEligibility('NONEXISTENT', Carbon::now()->format('Ym'));

        $this->assertFalse($result['eligible']);
        $this->assertStringContainsString('tidak ditemukan', $result['message']);
    }

    /**
     * Test checkEligibility for join month
     */
    public function test_check_eligibility_for_join_month(): void
    {
        $anggota = MstAnggota::factory()->create([
            'tanggal_bergabung' => Carbon::now()->startOfMonth(),
            'isactive' => '1',
        ]);

        $periode = Carbon::now()->format('Ym');
        $result = AnggotaEligibilityHelper::checkEligibility($anggota->nik, $periode);

        $this->assertFalse($result['eligible']);
        $this->assertStringContainsString('Bulan bergabung', $result['message']);
    }

    /**
     * Test checkEligibility without periode parameter
     */
    public function test_check_eligibility_without_periode(): void
    {
        $anggota = MstAnggota::factory()->create([
            'tanggal_bergabung' => Carbon::now()->subMonths(2)->startOfMonth(),
            'isactive' => '1',
        ]);

        $result = AnggotaEligibilityHelper::checkEligibility($anggota->nik);

        $this->assertTrue($result['eligible']);
    }

    /**
     * Test checkEligibility with inactive member
     */
    public function test_check_eligibility_with_inactive_member(): void
    {
        $anggota = MstAnggota::factory()->create([
            'tanggal_bergabung' => Carbon::now()->subMonths(3)->startOfMonth(),
            'isactive' => '0',
        ]);

        $periode = Carbon::now()->format('Ym');
        $result = AnggotaEligibilityHelper::checkEligibility($anggota->nik, $periode);

        $this->assertFalse($result['eligible']);
    }

    /**
     * Test checkEligibility with member joining in the future
     */
    public function test_check_eligibility_with_future_join_date(): void
    {
        $anggota = MstAnggota::factory()->create([
            'tanggal_bergabung' => Carbon::now()->addMonths(2)->startOfMonth(),
            'isactive' => '1',
        ]);

        $periode = Carbon::now()->format('Ym');
        $result = AnggotaEligibilityHelper::checkEligibility($anggota->nik, $periode);

        $this->assertFalse($result['eligible']);
        $this->assertStringContainsString('belum bergabung', $result['message']);
    }
}

