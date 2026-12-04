<?php

namespace App\Helpers\Koperasi\Pengajuan;

use App\Helpers\Koperasi\Constants\EnumValues;
use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Models\TrsPinjaman;

class ValidationHelper
{
    public static function isTopUp(TrsPinjaman $pengajuan): bool
    {
        return $pengajuan->{TrsPinjaman::FIELD_JENIS_PENGAJUAN} === KoperasiConstants::JENIS_PENGAJUAN_TOP_UP;
    }

    public static function isFinalLevel(int $userLevel): bool
    {
        $finalLevel = EnumValues::get('final_approval_level');

        return $userLevel >= $finalLevel;
    }

    public static function isApprovedAtFinalLevel(TrsPinjaman $pengajuan): bool
    {
        $finalLevel = (string) EnumValues::get('final_approval_level');

        return $pengajuan->{TrsPinjaman::FIELD_STATUS} === $finalLevel;
    }

    public static function hasNotBeenTransferred(TrsPinjaman $pengajuan): bool
    {
        return $pengajuan->{TrsPinjaman::FIELD_BUKTI_TRANSFER} === null ||
            $pengajuan->{TrsPinjaman::FIELD_TANGGAL_TRANSFER} === null ||
            $pengajuan->{TrsPinjaman::FIELD_TANGGAL_TRANSFER} === '' ||
            $pengajuan->{TrsPinjaman::FIELD_TANGGAL_TRANSFER} === '';
    }

    public static function isPending(TrsPinjaman $pengajuan): bool
    {
        return $pengajuan->{TrsPinjaman::FIELD_STATUS} === KoperasiConstants::STATUS_PENDING;
    }

    public static function isApproved(TrsPinjaman $pengajuan): bool
    {
        $status = $pengajuan->{TrsPinjaman::FIELD_STATUS};

        return in_array($status, [
            KoperasiConstants::STATUS_APPROVED_ADMIN_1,
            KoperasiConstants::STATUS_APPROVED_ADMIN_2,
            KoperasiConstants::STATUS_APPROVED_KETUA_UMUM,
        ]);
    }

    public static function isRejected(TrsPinjaman $pengajuan): bool
    {
        return $pengajuan->{TrsPinjaman::FIELD_STATUS} === KoperasiConstants::STATUS_REJECTED;
    }

    public static function isActive(TrsPinjaman $pengajuan): bool
    {
        return $pengajuan->{TrsPinjaman::FIELD_ISACTIVE} === KoperasiConstants::VALUE_ACTIVE;
    }

    public static function canBeApproved(TrsPinjaman $pengajuan, ?int $userLevel): bool
    {
        if ($userLevel === null) {
            return false;
        }

        // Tidak bisa approve jika sudah ditolak, sudah di-transfer, atau sudah selesai
        if (self::isRejected($pengajuan)) {
            return false;
        }

        $status = $pengajuan->{TrsPinjaman::FIELD_STATUS};
        if (in_array($status, [
            KoperasiConstants::STATUS_TRANSFERRED,
            KoperasiConstants::STATUS_FINISHED,
        ])) {
            return false;
        }

        // Status harus sesuai dengan next level
        // Admin level 1 approve status 0 -> menjadi 1
        // Admin level 2 approve status 1 -> menjadi 2
        // Admin level 3 approve status 2 -> menjadi 3
        return self::isNextLevel($pengajuan, $userLevel);
    }

    public static function isNextLevel(TrsPinjaman $pengajuan, int $userLevel): bool
    {
        $currentLevel = (int) $pengajuan->{TrsPinjaman::FIELD_STATUS};

        return ($currentLevel + 1) === $userLevel;
    }

    public static function canBeTransferred(TrsPinjaman $pengajuan): bool
    {
        return self::isApprovedAtFinalLevel($pengajuan) && self::hasNotBeenTransferred($pengajuan);
    }

    /**
     * Validasi kelayakan anggota untuk mengajukan pinjaman baru
     * Langsung memanggil TopUpEligibilityRule::checkEligibility() sebagai single source of truth
     * isAdmin dideteksi otomatis dari auth user
     *
     * @param  string  $nik  NIK anggota
     * @return array ['eligible' => bool, 'message' => string|null]
     */
    public static function validateNewApplicationEligibility(string $nik): array
    {
        $eligibilityResult = \App\Rules\TopUpEligibilityRule::checkEligibility($nik);

        return [
            'eligible' => $eligibilityResult['eligible'],
            'message' => $eligibilityResult['eligible'] ? null : $eligibilityResult['message'],
        ];
    }

    /**
     * Validasi kelayakan Top-Up menggunakan TopUpEligibilityRule
     * Method ini adalah wrapper yang memanggil Rule via Validator
     * isAdmin dideteksi otomatis dari auth user
     *
     * @param  string  $nik  NIK anggota
     * @param  string|null  $jenisPengajuan  Jenis pengajuan (baru/top-up)
     * @return array ['eligible' => bool, 'message' => string|null]
     */
    public static function validateTopUpEligibility(string $nik, ?string $jenisPengajuan = null): array
    {
        // Jika bukan top-up, langsung eligible
        if ($jenisPengajuan !== KoperasiConstants::JENIS_PENGAJUAN_TOP_UP) {
            return [
                'eligible' => true,
                'message' => null,
            ];
        }

        $validator = \Illuminate\Support\Facades\Validator::make(
            ['nik' => $nik],
            ['nik' => [new \App\Rules\TopUpEligibilityRule($nik, $jenisPengajuan)]]
        );

        if ($validator->fails()) {
            return [
                'eligible' => false,
                'message' => $validator->errors()->first('nik'),
            ];
        }

        return [
            'eligible' => true,
            'message' => null,
        ];
    }
}
