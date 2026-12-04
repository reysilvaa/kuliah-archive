<?php

namespace Tests\Unit\Helpers\Koperasi\Pengajuan;

use App\Helpers\Koperasi\Constants\EnumValues;
use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Helpers\Koperasi\Pengajuan\ApprovalHelper;
use App\Helpers\Koperasi\Pengajuan\ValidationHelper;
use App\Models\MstAnggota;
use App\Models\TrsPinjaman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PengajuanPinjamanApprovalHelperTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test approve sets status to approved with correct signature
     */
    public function test_approve_sets_status_to_approved(): void
    {
        DB::table('sys_enum')->insert([
            ['idenum' => 'KOP_paket', 'name' => '100', 'value' => '100', 'isactive' => '1'],
            ['idenum' => 'KOP_final_approval_level', 'name' => '3', 'value' => '3', 'isactive' => '1'],
        ]);

        // Clear cache to ensure fresh data
        EnumValues::clearCache();

        $user = User::factory()->create(['username' => 'kadmin']);
        $anggota = MstAnggota::factory()->create();
        $pinjaman = TrsPinjaman::factory()->create([
            'nik' => $anggota->nik,
            'status_approval' => KoperasiConstants::STATUS_PENDING,
            'level_approval' => '0',
            'jumlah_paket_dipilih' => 10, // Set specific amount within available stock
        ]);

        // Correct signature: approve($pinjaman, $userRole, $username, $catatan)
        $result = ApprovalHelper::approve(
            $pinjaman,
            'kadmin',
            'kadmin',
            'Disetujui'
        );

        $this->assertTrue($result['success']);
        $pinjaman->refresh();
        $this->assertEquals('1', $pinjaman->level_approval);
    }

    /**
     * Test reject sets status to rejected with correct signature
     */
    public function test_reject_sets_status_to_rejected(): void
    {
        DB::table('sys_enum')->insert([
            ['idenum' => 'KOP_paket', 'name' => '100', 'value' => '100', 'isactive' => '1'],
        ]);

        // Clear cache to ensure fresh data
        EnumValues::clearCache();

        $user = User::factory()->create(['username' => 'kadmin']);
        $anggota = MstAnggota::factory()->create();
        $pinjaman = TrsPinjaman::factory()->create([
            'nik' => $anggota->nik,
            'status_approval' => KoperasiConstants::STATUS_PENDING,
            'level_approval' => '0',
        ]);

        // Correct signature: reject($pinjaman, $userRole, $username, $catatan)
        $result = ApprovalHelper::reject(
            $pinjaman,
            'kadmin',
            'kadmin',
            'Ditolak'
        );

        $this->assertTrue($result['success']);
        $pinjaman->refresh();
        $this->assertEquals(KoperasiConstants::STATUS_REJECTED, $pinjaman->status_approval);
    }

    /**
     * Test canApprove checks if pinjaman can be approved
     */
    public function test_can_approve_checks_if_pinjaman_can_be_approved(): void
    {
        $anggota = MstAnggota::factory()->create();
        $pinjaman = TrsPinjaman::factory()->create([
            'nik' => $anggota->nik,
            'status_approval' => KoperasiConstants::STATUS_PENDING,
            'level_approval' => '0',
        ]);

        // Use ValidationHelper since canApprove was removed
        $result = ValidationHelper::canBeApproved($pinjaman, 1);

        $this->assertTrue($result);
    }

    /**
     * Test canApprove returns false for already approved
     */
    public function test_can_approve_returns_false_for_already_approved(): void
    {
        $anggota = MstAnggota::factory()->create();
        $pinjaman = TrsPinjaman::factory()->create([
            'nik' => $anggota->nik,
            'status_approval' => KoperasiConstants::STATUS_APPROVED,
            'level_approval' => '3',
        ]);

        // Should return false because status is not pending
        $result = ValidationHelper::canBeApproved($pinjaman, 1);

        $this->assertFalse($result);
    }
}
