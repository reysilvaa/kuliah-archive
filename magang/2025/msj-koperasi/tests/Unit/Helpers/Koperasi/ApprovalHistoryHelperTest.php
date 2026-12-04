<?php

namespace Tests\Unit\Helpers\Koperasi;

use App\Helpers\Koperasi\ApprovalHistoryHelper;
use Illuminate\Support\Collection;
use Tests\TestCase;

class ApprovalHistoryHelperTest extends TestCase
{
    /**
     * Test format method formats logs with approved action
     */
    public function test_format_logs_with_approved_action(): void
    {
        $logs = collect([
            (object) [
                'username' => 'admin',
                'firstname' => 'Admin',
                'lastname' => 'User',
                'description' => 'Approved PNJ202501010 - Catatan: Approved by admin',
                'tipe' => 'C',
                'created_at' => '2025-01-20 10:00:00',
                'updated_at' => '2025-01-20 10:00:00',
            ],
        ]);

        $formatted = ApprovalHistoryHelper::format($logs);

        $this->assertCount(1, $formatted);
        $log = $formatted->first();
        $this->assertEquals('Admin User', $log->user_display_name);
        $this->assertEquals('success', $log->approval_color);
        $this->assertEquals('Menyetujui Pengajuan', $log->clean_action);
        $this->assertEquals('PNJ202501010', $log->nomor_pinjaman);
        $this->assertEquals('Approved by admin', $log->catatan_approval);
        $this->assertStringContainsString('20 Jan 2025', $log->formatted_created_at);
    }

    /**
     * Test format method formats logs with rejected action
     */
    public function test_format_logs_with_rejected_action(): void
    {
        $logs = collect([
            (object) [
                'username' => 'kadmin',
                'firstname' => 'Kepala',
                'lastname' => 'Admin',
                'description' => 'Rejected PNJ20250101002 - Catatan: Data tidak lengkap',
                'tipe' => 'C',
                'created_at' => '2025-01-20 11:00:00',
                'updated_at' => '2025-01-20 11:00:00',
            ],
        ]);

        $formatted = ApprovalHistoryHelper::format($logs);

        $log = $formatted->first();
        $this->assertEquals('Kepala Admin', $log->user_display_name);
        $this->assertEquals('danger', $log->approval_color);
        $this->assertEquals('Menolak Pengajuan', $log->clean_action);
        $this->assertEquals('Data tidak lengkap', $log->catatan_approval);
    }

    /**
     * Test format method formats logs with transfer action
     */
    public function test_format_logs_with_transfer_action(): void
    {
        $logs = collect([
            (object) [
                'username' => 'atrans',
                'firstname' => 'Admin',
                'lastname' => 'Transfer',
                'description' => 'Transfer dana untuk PNJ20250101003',
                'tipe' => 'U',
                'created_at' => '2025-01-20 12:00:00',
                'updated_at' => '2025-01-20 12:00:00',
            ],
        ]);

        $formatted = ApprovalHistoryHelper::format($logs);

        $log = $formatted->first();
        $this->assertEquals('info', $log->approval_color);
        $this->assertEquals('Transfer Dana', $log->clean_action);
    }

    /**
     * Test format method formats logs with created action
     */
    public function test_format_logs_with_created_action(): void
    {
        $logs = collect([
            (object) [
                'username' => 'anggota01',
                'firstname' => null,
                'lastname' => null,
                'description' => 'Created new pengajuan PNJ20250101004',
                'tipe' => 'C',
                'created_at' => '2025-01-20 09:00:00',
                'updated_at' => '2025-01-20 09:00:00',
            ],
        ]);

        $formatted = ApprovalHistoryHelper::format($logs);

        $log = $formatted->first();
        $this->assertEquals('anggota01', $log->user_display_name);
        $this->assertEquals('Membuat Pengajuan', $log->clean_action);
    }

    /**
     * Test format method handles missing firstname and lastname
     */
    public function test_format_handles_missing_user_names(): void
    {
        $logs = collect([
            (object) [
                'username' => 'testuser',
                'firstname' => null,
                'lastname' => null,
                'description' => 'Some action',
                'tipe' => 'C',
                'created_at' => '2025-01-20 10:00:00',
                'updated_at' => '2025-01-20 10:00:00',
            ],
        ]);

        $formatted = ApprovalHistoryHelper::format($logs);

        $log = $formatted->first();
        $this->assertEquals('testuser', $log->user_display_name);
    }

    /**
     * Test format method handles logs without catatan
     */
    public function test_format_handles_logs_without_catatan(): void
    {
        $logs = collect([
            (object) [
                'username' => 'admin',
                'firstname' => 'Admin',
                'lastname' => 'User',
                'description' => 'Approved PNJ20250101005',
                'tipe' => 'C',
                'created_at' => '2025-01-20 10:00:00',
                'updated_at' => '2025-01-20 10:00:00',
            ],
        ]);

        $formatted = ApprovalHistoryHelper::format($logs);

        $log = $formatted->first();
        $this->assertNull($log->catatan_approval);
    }

    /**
     * Test format method handles multiple logs
     */
    public function test_format_handles_multiple_logs(): void
    {
        $logs = collect([
            (object) [
                'username' => 'user1',
                'firstname' => 'User',
                'lastname' => 'One',
                'description' => 'Created new pengajuan PNJ20250101001',
                'tipe' => 'C',
                'created_at' => '2025-01-20 09:00:00',
                'updated_at' => '2025-01-20 09:00:00',
            ],
            (object) [
                'username' => 'user2',
                'firstname' => 'User',
                'lastname' => 'Two',
                'description' => 'Approved PNJ20250101001',
                'tipe' => 'C',
                'created_at' => '2025-01-20 10:00:00',
                'updated_at' => '2025-01-20 10:00:00',
            ],
        ]);

        $formatted = ApprovalHistoryHelper::format($logs);

        $this->assertCount(2, $formatted);
        $this->assertEquals('Membuat Pengajuan', $formatted->first()->clean_action);
        $this->assertEquals('Menyetujui Pengajuan', $formatted->last()->clean_action);
    }

    /**
     * Test format method handles empty collection
     */
    public function test_format_handles_empty_collection(): void
    {
        $logs = collect([]);

        $formatted = ApprovalHistoryHelper::format($logs);

        $this->assertInstanceOf(Collection::class, $formatted);
        $this->assertCount(0, $formatted);
    }
}
