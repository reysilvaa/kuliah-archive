<?php

namespace App\Helpers\Koperasi\Pengajuan;

use App\Helpers\Koperasi\Constants\EnumValues;
use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Helpers\Koperasi\PaketHelper;
use App\Helpers\Koperasi\ResponseHelper;
use App\Models\TrsPinjaman;

class ApprovalHelper
{
    public static function approve(TrsPinjaman $pengajuan, string $userRole, string $username, string $note): array
    {
        $userLevel = self::getUserLevel($userRole);

        if (! ValidationHelper::canBeApproved($pengajuan, $userLevel)) {
            throw new \Exception('Tidak dapat melakukan approval pada level ini');
        }

        if (self::isFirstLevel($userLevel)) {
            self::reducePackageStock($pengajuan, $username);
        }

        $isFinalLevel = ValidationHelper::isFinalLevel($userLevel);
        $updateData = self::prepareApprovalData($pengajuan, $userLevel, $note, $username, $isFinalLevel);

        $pengajuan->update($updateData);

        $topUpResult = null;
        if ($isFinalLevel && ValidationHelper::isTopUp($pengajuan)) {
            $topUpResult = TransferHelper::payOffInstallments(
                $pengajuan->{TrsPinjaman::FIELD_NOMOR_PINJAMAN},
                $pengajuan->{TrsPinjaman::FIELD_NIK},
                $username
            );
        }

        return self::createApprovalResponse($userLevel, $isFinalLevel, $topUpResult);
    }

    public static function reject(TrsPinjaman $pengajuan, string $userRole, string $username, string $note): array
    {
        $userLevel = self::getUserLevel($userRole);

        if (! ValidationHelper::canBeApproved($pengajuan, $userLevel)) {
            throw new \Exception('Tidak dapat melakukan approval pada level ini');
        }

        if (self::shouldReturnStock($pengajuan)) {
            self::returnPackageStock($pengajuan, $username);
        }

        $pengajuan->update([
            TrsPinjaman::FIELD_STATUS => KoperasiConstants::STATUS_REJECTED,
            TrsPinjaman::FIELD_CATATAN_APPROVAL => $note,
            TrsPinjaman::FIELD_TANGGAL_APPROVAL => now(),
            TrsPinjaman::FIELD_USER_UPDATE => $username,
            TrsPinjaman::FIELD_UPDATED_AT => now(),
        ]);

        return ResponseHelper::response(true, 'Pengajuan berhasil ditolak', [
            'is_final' => true,
        ]);
    }

    public static function getUserLevel(string $userRole): ?int
    {
        $userRoles = array_map('trim', explode(',', $userRole));

        foreach ($userRoles as $role) {
            if (isset(KoperasiConstants::ADMIN_ROLES[$role])) {
                return KoperasiConstants::ADMIN_ROLES[$role]['level'];
            }
        }

        return null;
    }

    public static function getStatusBadge(?string $status, ?int $currentLevel = null): string
    {
        if ($status === null) {
            return "<span class='badge bg-secondary'>Draft</span>";
        }

        switch ($status) {
            case KoperasiConstants::STATUS_PENDING:
                $nextLevel = $currentLevel !== null ? ($currentLevel + 1) : 1;

                return "<span class='badge bg-warning text-dark'>Menunggu Approval Level {$nextLevel}</span>";

            case KoperasiConstants::STATUS_APPROVED_ADMIN_1:
                return "<span class='badge bg-success'>Disetujui Admin 1</span>";

            case KoperasiConstants::STATUS_APPROVED_ADMIN_2:
                return "<span class='badge bg-success'>Disetujui Admin 2</span>";

            case KoperasiConstants::STATUS_APPROVED_KETUA_UMUM:
                return "<span class='badge bg-success'>Disetujui Ketua Umum</span>";

            case KoperasiConstants::STATUS_TRANSFERRED:
                return "<span class='badge bg-info'>Sudah di Transfer</span>";

            case KoperasiConstants::STATUS_FINISHED:
                return "<span class='badge bg-primary'>Pinjaman Selesai</span>";

            case KoperasiConstants::STATUS_REJECTED:
                return "<span class='badge bg-danger'>Ditolak</span>";

            default:
                return "<span class='badge bg-secondary'>Draft</span>";
        }
    }

    public static function calculateProgress(int $currentLevel): int
    {
        $finalLevel = EnumValues::get('final_approval_level');

        if ($currentLevel <= 0) {
            return 0;
        }

        if ($currentLevel >= $finalLevel) {
            return 100;
        }

        return (int) round(($currentLevel / $finalLevel) * 100);
    }

    private static function reducePackageStock(TrsPinjaman $pengajuan, string $username): void
    {
        $packageAmount = $pengajuan->{TrsPinjaman::FIELD_JUMLAH_PAKET_DIPILIH};

        $validation = PaketHelper::validate($packageAmount);
        if (! $validation['valid']) {
            throw new \Exception($validation['message']);
        }

        if (! PaketHelper::update($packageAmount, $username, KoperasiConstants::PACKAGE_OP_REDUCE)) {
            throw new \Exception('Gagal mengupdate stok paket');
        }
    }

    private static function prepareApprovalData(TrsPinjaman $pengajuan, int $userLevel, string $note, string $username, bool $isFinalLevel): array
    {
        $data = [
            TrsPinjaman::FIELD_STATUS => (string) $userLevel,
            TrsPinjaman::FIELD_CATATAN_APPROVAL => $note,
            TrsPinjaman::FIELD_USER_UPDATE => $username,
            TrsPinjaman::FIELD_UPDATED_AT => now(),
        ];

        if ($isFinalLevel) {
            $data[TrsPinjaman::FIELD_TANGGAL_APPROVAL] = now();

            $transferCalculation = CalculationHelper::calculateTransfer(
                $pengajuan->{TrsPinjaman::FIELD_NIK},
                (float) $pengajuan->{TrsPinjaman::FIELD_NOMINAL_PINJAMAN},
                $pengajuan->{TrsPinjaman::FIELD_JENIS_PENGAJUAN}
            );
            $data[TrsPinjaman::FIELD_NOMINAL_TRANSFER] = $transferCalculation['nominal_transfer'];
        }

        return $data;
    }

    private static function createApprovalResponse(int $userLevel, bool $isFinalLevel, ?array $topUpResult): array
    {
        $message = $isFinalLevel
            ? "Pengajuan berhasil disetujui secara final (Level {$userLevel})"
            : "Pengajuan berhasil disetujui dan diteruskan ke level berikutnya (Level {$userLevel})";

        if ($topUpResult && $topUpResult['updated_count'] > 0) {
            $message .= " - Sisa cicilan otomatis lunas: {$topUpResult['updated_count']} cicilan";
        }

        return ResponseHelper::response(true, $message, [
            'is_final' => $isFinalLevel,
            'top_up_result' => $topUpResult,
        ]);
    }

    private static function isFirstLevel(int $userLevel): bool
    {
        return $userLevel === 1;
    }

    private static function shouldReturnStock(TrsPinjaman $pengajuan): bool
    {
        $currentLevel = (int) $pengajuan->{TrsPinjaman::FIELD_STATUS};

        return $currentLevel >= 1;
    }

    private static function returnPackageStock(TrsPinjaman $pengajuan, string $username): void
    {
        $packageAmount = $pengajuan->{TrsPinjaman::FIELD_JUMLAH_PAKET_DIPILIH};
        PaketHelper::update($packageAmount, $username, KoperasiConstants::PACKAGE_OP_INCREASE);
    }
}
