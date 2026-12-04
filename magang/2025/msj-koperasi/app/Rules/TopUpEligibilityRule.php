<?php

namespace App\Rules;

use App\Helpers\Koperasi\Constants\EnumValues;
use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Helpers\Koperasi\Pengajuan\PinjamanRepositories;
use App\Models\TrsCicilan;
use App\Models\TrsPinjaman;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class TopUpEligibilityRule extends BaseRule implements ValidationRule
{
    private $nik;

    private $jenisPengajuan;

    public function __construct($nik = null, $jenisPengajuan = null)
    {
        $this->nik = $nik;
        $this->jenisPengajuan = $jenisPengajuan;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->jenisPengajuan !== KoperasiConstants::JENIS_PENGAJUAN_TOP_UP) {
            return;
        }

        $nik = $this->nik ?: $value;

        if (empty($nik)) {
            return;
        }

        $isAdmin = self::isCurrentUserAdmin();
        $maxRemaining = $isAdmin
            ? EnumValues::get('max_topup_cicilan_admin')
            : EnumValues::get('max_topup_cicilan');

        $pinjamanAktif = TrsPinjaman::where(TrsPinjaman::FIELD_NIK, $nik)
            ->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_TRANSFERRED)
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->first();

        if (! $pinjamanAktif) {
            $fail('Anggota tidak memiliki pinjaman aktif untuk top-up');

            return;
        }

        $sisaCicilan = TrsCicilan::where(TrsCicilan::FIELD_NOMOR_PINJAMAN, $pinjamanAktif->{TrsPinjaman::FIELD_NOMOR_PINJAMAN})
            ->where(TrsCicilan::FIELD_NIK, $nik)
            ->where(TrsCicilan::FIELD_ISBAYAR, KoperasiConstants::VALUE_UNPAID)
            ->where(TrsCicilan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->count();

        if ($sisaCicilan > $maxRemaining) {
            $fail("Masih ada {$sisaCicilan} cicilan yang belum dibayar. Maksimal {$maxRemaining} cicilan untuk top-up.");

            return;
        }

        if ($sisaCicilan == 0) {
            $fail('Semua cicilan sudah lunas. Jenis pengajuan harus "Pinjaman Baru".');

            return;
        }
    }

    public static function checkEligibility(string $nik, ?float $nominalPinjaman = null): array
    {
        // Auto-detect isAdmin dari auth user
        $isAdmin = self::isCurrentUserAdmin();

        // Untuk penentuan jenis pengajuan (tampilan), gunakan batas admin (3)
        // agar top-up tetap ditampilkan jika sisa cicilan <= 3
        $maxRemainingForDisplay = EnumValues::get('max_topup_cicilan_admin');

        // Untuk validasi eligibility, gunakan batas sesuai role
        $maxRemaining = $isAdmin
            ? EnumValues::get('max_topup_cicilan_admin')
            : EnumValues::get('max_topup_cicilan');

        // 1. Cek pending application
        $pendingApplication = TrsPinjaman::where(TrsPinjaman::FIELD_NIK, $nik)
            ->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_PENDING)
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->first();

        if ($pendingApplication) {
            return [
                'eligible' => false,
                'jenis_pengajuan' => KoperasiConstants::JENIS_PENGAJUAN_BARU,
                'message' => 'Ada pengajuan pinjaman yang sedang menunggu persetujuan (Nomor: '.$pendingApplication->{TrsPinjaman::FIELD_NOMOR_PINJAMAN}.')',
                'sisa_cicilan' => 0,
                'max_allowed' => $maxRemaining,
            ];
        }

        // 2. Cek approved waiting transfer (status 1, 2, 3)
        $approvedWaitingTransfer = TrsPinjaman::where(TrsPinjaman::FIELD_NIK, $nik)
            ->whereIn(TrsPinjaman::FIELD_STATUS, [
                KoperasiConstants::STATUS_APPROVED_ADMIN_1,
                KoperasiConstants::STATUS_APPROVED_ADMIN_2,
                KoperasiConstants::STATUS_APPROVED_KETUA_UMUM,
            ])
            ->whereNull(TrsPinjaman::FIELD_TANGGAL_TRANSFER)
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->first();

        if ($approvedWaitingTransfer) {
            return [
                'eligible' => false,
                'jenis_pengajuan' => KoperasiConstants::JENIS_PENGAJUAN_BARU,
                'message' => 'Ada pengajuan pinjaman yang sudah disetujui dan menunggu transfer dana (Nomor: '.$approvedWaitingTransfer->{TrsPinjaman::FIELD_NOMOR_PINJAMAN}.')',
                'sisa_cicilan' => 0,
                'max_allowed' => $maxRemaining,
            ];
        }

        // 3. Cek transferred loan untuk top-up eligibility
        $pinjamanAktif = TrsPinjaman::where(TrsPinjaman::FIELD_NIK, $nik)
            ->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_TRANSFERRED)
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->first();

        if (! $pinjamanAktif) {
            return [
                'eligible' => true,
                'jenis_pengajuan' => KoperasiConstants::JENIS_PENGAJUAN_BARU,
                'message' => 'Belum ada pinjaman aktif. Silakan ajukan Pinjaman Baru.',
                'sisa_cicilan' => 0,
                'max_allowed' => $maxRemaining,
            ];
        }

        $sisaCicilanCount = TrsCicilan::where(TrsCicilan::FIELD_NOMOR_PINJAMAN, $pinjamanAktif->{TrsPinjaman::FIELD_NOMOR_PINJAMAN})
            ->where(TrsCicilan::FIELD_NIK, $nik)
            ->where(TrsCicilan::FIELD_ISBAYAR, KoperasiConstants::VALUE_UNPAID)
            ->where(TrsCicilan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->count();

        $sisaCicilanAmount = PinjamanRepositories::getRemainingAmount(
            $pinjamanAktif->{TrsPinjaman::FIELD_NOMOR_PINJAMAN},
            $nik
        );

        // 1. PRIORITAS PERTAMA: Cek jika semua cicilan sudah lunas (0 cicilan) = PINJAMAN BARU
        if ($sisaCicilanCount == 0) {
            return [
                'eligible' => true,
                'jenis_pengajuan' => KoperasiConstants::JENIS_PENGAJUAN_BARU,
                'message' => 'Semua cicilan sudah lunas. Otomatis menjadi Pinjaman Baru.',
                'sisa_cicilan' => $sisaCicilanCount,
                'sisa_cicilan_amount' => $sisaCicilanAmount,
                'max_allowed' => $maxRemaining,
                'max_allowed_display' => $maxRemainingForDisplay,
                'pinjaman_aktif' => $pinjamanAktif,
            ];
        }

        // 2. Validasi nominal pinjaman vs sisa cicilan (jika nominal diberikan)
        if ($nominalPinjaman !== null && $nominalPinjaman <= $sisaCicilanAmount) {
            return [
                'eligible' => false,
                'jenis_pengajuan' => KoperasiConstants::JENIS_PENGAJUAN_TOP_UP, // Tetap TOP_UP karena ada cicilan belum bayar
                'message' => 'Nominal pinjaman baru (Rp '.number_format($nominalPinjaman, 0, ',', '.').
                    ') harus lebih besar dari sisa cicilan yang belum dibayar (Rp '.
                    number_format($sisaCicilanAmount, 0, ',', '.').
                    '). Silakan tambah jumlah paket atau lunasi cicilan terlebih dahulu.',
                'sisa_cicilan' => $sisaCicilanCount,
                'sisa_cicilan_amount' => $sisaCicilanAmount,
                'max_allowed' => $maxRemaining,
                'pinjaman_aktif' => $pinjamanAktif,
            ];
        }

        // 3. Cek jika sisa cicilan melebihi batas maksimal untuk tampilan = PINJAMAN BARU (tidak eligible untuk top-up)
        if ($sisaCicilanCount > $maxRemainingForDisplay) {
            return [
                'eligible' => false,
                'jenis_pengajuan' => KoperasiConstants::JENIS_PENGAJUAN_BARU,
                'message' => "Masih ada {$sisaCicilanCount} cicilan yang belum dibayar. Maksimal {$maxRemainingForDisplay} cicilan untuk top-up. Silakan lunasi beberapa cicilan terlebih dahulu atau ajukan sebagai Pinjaman Baru.",
                'sisa_cicilan' => $sisaCicilanCount,
                'sisa_cicilan_amount' => $sisaCicilanAmount,
                'max_allowed' => $maxRemaining,
                'max_allowed_display' => $maxRemainingForDisplay,
                'pinjaman_aktif' => $pinjamanAktif,
            ];
        }

        // 4. Sisa cicilan <= batas tampilan, tampilkan sebagai TOP-UP
        // Cek eligibility berdasarkan role (untuk validasi submit)
        $eligible = $sisaCicilanCount <= $maxRemaining;
        $message = $eligible
            ? "Sisa {$sisaCicilanCount} cicilan. Memenuhi syarat untuk top-up."
            : "Sisa {$sisaCicilanCount} cicilan. Sebagai non-admin, maksimal {$maxRemaining} cicilan untuk top-up. Hubungi admin untuk persetujuan khusus.";

        return [
            'eligible' => $eligible,
            'jenis_pengajuan' => KoperasiConstants::JENIS_PENGAJUAN_TOP_UP,
            'message' => $message,
            'sisa_cicilan' => $sisaCicilanCount,
            'sisa_cicilan_amount' => $sisaCicilanAmount,
            'max_allowed' => $maxRemaining,
            'max_allowed_display' => $maxRemainingForDisplay,
            'pinjaman_aktif' => $pinjamanAktif,
        ];
    }
}
