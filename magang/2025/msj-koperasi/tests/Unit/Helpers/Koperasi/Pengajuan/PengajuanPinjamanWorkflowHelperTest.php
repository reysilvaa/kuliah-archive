<?php

namespace Tests\Unit\Helpers\Koperasi\Pengajuan;

use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Helpers\Koperasi\Pengajuan\TransferHelper;
use App\Helpers\Koperasi\Pengajuan\ValidationHelper;
use App\Models\MstAnggota;
use App\Models\TrsPinjaman;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PengajuanPinjamanWorkflowHelperTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Set up enum values for testing
        DB::table('sys_enum')->insert([
            ['idenum' => 'final_approval_level', 'value' => '3', 'name' => 'Final Approval Level'],
        ]);

        Storage::fake('public');
    }

    /**
     * Test processTransfer with correct signature
     */
    public function test_process_transfer_changes_status_to_transferred(): void
    {
        $anggota = MstAnggota::factory()->create();
        $pinjaman = TrsPinjaman::factory()->create([
            'nik' => $anggota->nik,
            'status_approval' => KoperasiConstants::STATUS_APPROVED,
            'level_approval' => '3',
            'bukti_transfer' => null,
            'tanggal_transfer' => null,
        ]);

        $file = UploadedFile::fake()->image('transfer.jpg');

        // Correct signature: confirmTransfer($pinjaman, $data, $username)
        $result = TransferHelper::confirmTransfer(
            $pinjaman,
            [
                'nominal_transfer' => 1000000,
                'bukti_transfer' => $file,
            ],
            'admin'
        );

        $this->assertTrue($result['success']);
        $pinjaman->refresh();
        $this->assertNotNull($pinjaman->bukti_transfer);
        $this->assertNotNull($pinjaman->tanggal_transfer);
    }

    /**
     * Test canTransfer checks if transfer allowed
     */
    public function test_can_transfer_checks_if_transfer_allowed(): void
    {
        $anggota = MstAnggota::factory()->create();
        $pinjaman = TrsPinjaman::factory()->create([
            'nik' => $anggota->nik,
            'status_approval' => KoperasiConstants::STATUS_APPROVED,
            'level_approval' => '3',
            'bukti_transfer' => null,
            'tanggal_transfer' => null,
        ]);

        $result = ValidationHelper::canBeTransferred($pinjaman);

        $this->assertTrue($result);
    }

    /**
     * Test canTransfer returns false for non-approved status
     */
    public function test_can_transfer_returns_false_for_non_approved(): void
    {
        $anggota = MstAnggota::factory()->create();
        $pinjaman = TrsPinjaman::factory()->create([
            'nik' => $anggota->nik,
            'status_approval' => KoperasiConstants::STATUS_PENDING,
            'level_approval' => '0',
        ]);

        $result = ValidationHelper::canBeTransferred($pinjaman);

        $this->assertFalse($result);
    }

    /**
     * Test canTransfer returns false when already transferred
     */
    public function test_can_transfer_returns_false_when_already_transferred(): void
    {
        $anggota = MstAnggota::factory()->create();
        $pinjaman = TrsPinjaman::factory()->create([
            'nik' => $anggota->nik,
            'status_approval' => KoperasiConstants::STATUS_APPROVED,
            'level_approval' => '3',
            'bukti_transfer' => 'path/to/file.jpg',
            'tanggal_transfer' => now(),
        ]);

        $result = ValidationHelper::canBeTransferred($pinjaman);

        $this->assertFalse($result);
    }
}
