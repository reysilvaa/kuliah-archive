<?php

namespace App\Helpers\Koperasi\Pelunasan;

use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Models\TrsCicilan;
use App\Models\TrsPelunasan;
use App\Models\TrsPinjaman;

class PelunasanValidator
{

    /**
     * Validasi pinjaman untuk kelayakan pelunasan
     *
     * @param string $nomorPinjaman Nomor pinjaman
     * @param string $nik NIK anggota
     * @param bool $allowFinished Izinkan pinjaman dengan status finished (untuk view)
     * @return TrsPinjaman
     * @throws \Exception
     */
    public static function validatePinjamanForPelunasan(string $nomorPinjaman, string $nik, bool $allowFinished = false): TrsPinjaman
    {
        $pinjaman = TrsPinjaman::where(TrsPinjaman::FIELD_NOMOR_PINJAMAN, $nomorPinjaman)
            ->where(TrsPinjaman::FIELD_NIK, $nik)
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->first();

        if (! $pinjaman) {
            throw new \Exception('Pinjaman tidak ditemukan atau tidak dapat dilunasi');
        }

        // Allow both transferred and finished status when viewing
        $allowedStatuses = $allowFinished 
            ? [KoperasiConstants::STATUS_TRANSFERRED, KoperasiConstants::STATUS_FINISHED]
            : [KoperasiConstants::STATUS_TRANSFERRED];

        if (! in_array($pinjaman->{TrsPinjaman::FIELD_STATUS}, $allowedStatuses)) {
            throw new \Exception('Pinjaman belum ditransfer atau tidak dapat dilunasi');
        }

        return $pinjaman;
    }

    /**
     * Validasi bahwa pinjaman memiliki cicilan yang belum dibayar
     *
     */
    public static function validateHasUnpaidCicilan(string $nomorPinjaman, string $nik): void
    {
        $unpaidCount = self::getUnpaidCicilanCount($nomorPinjaman, $nik);

        if ($unpaidCount === 0) {
            throw new \Exception('Tidak ada cicilan yang belum lunas untuk pinjaman ini');
        }
    }

    /**
     * Dapatkan jumlah cicilan yang belum dibayar untuk sebuah pinjaman
     *
     */
    public static function getUnpaidCicilanCount(string $nomorPinjaman, string $nik): int
    {
        return TrsCicilan::where(TrsCicilan::FIELD_NOMOR_PINJAMAN, $nomorPinjaman)
            ->where(TrsCicilan::FIELD_NIK, $nik)
            ->where(TrsCicilan::FIELD_ISBAYAR, KoperasiConstants::VALUE_UNPAID)
            ->where(TrsCicilan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->count();
    }

    /**
     * Validasi bahwa tidak ada pelunasan yang sudah ada untuk pinjaman tersebut
     *
     */
    public static function validateNoExistingPelunasan(string $nomorPinjaman, string $nik): void
    {
        $existing = self::checkExistingPelunasan($nomorPinjaman, $nik, ['pending', 'approve']);

        if ($existing) {
            $statusText = $existing->{TrsPelunasan::FIELD_STS} === 'pending'
                ? 'menunggu persetujuan'
                : 'sudah disetujui';
            throw new \Exception("Sudah ada pengajuan pelunasan yang {$statusText} untuk pinjaman ini");
        }
    }

    /**
     * Periksa pelunasan yang sudah ada dengan filter status yang dapat dikonfigurasi
     *
     */
    public static function checkExistingPelunasan(
        string $nomorPinjaman,
        string $nik,
        array $statuses = ['pending', 'approve']
    ): ?TrsPelunasan {
        return PelunasanRepositories::getExistingPelunasan($nomorPinjaman, $nik, $statuses);
    }

    /**
     * Validasi bahwa status pelunasan sesuai dengan status yang diharapkan
     *
     */
    public static function validatePelunasanStatus(TrsPelunasan $pelunasan, string $expectedStatus): void
    {
        if ($pelunasan->{TrsPelunasan::FIELD_STS} !== $expectedStatus) {
            throw new \Exception("Status pelunasan tidak sesuai. Status saat ini: {$pelunasan->{TrsPelunasan::FIELD_STS}}");
        }
    }

    /**
     * Validasi bahwa status pelunasan adalah pending
     *
     */
    public static function validatePelunasanIsPending(TrsPelunasan $pelunasan): void
    {
        if ($pelunasan->{TrsPelunasan::FIELD_STS} !== 'pending') {
            throw new \Exception('Pelunasan ini sudah diproses dan tidak dapat diubah');
        }
    }

    /**
     * Validasi kepemilikan pelunasan oleh pengguna
     *
     */
    public static function validateUserOwnership(TrsPelunasan $pelunasan, string $nik): void
    {
        if ($pelunasan->{TrsPelunasan::FIELD_NIK} !== $nik) {
            throw new \Exception('Anda tidak memiliki akses ke pelunasan ini');
        }
    }

    /**
     * Validasi jumlah pelunasan terhadap total cicilan yang tersisa
     *
     */
    public static function validatePelunasanAmount(
        string $nomorPinjaman,
        string $nik,
        float $nominalPelunasan
    ): void {

        $cicilanData = TrsCicilan::where(TrsCicilan::FIELD_NOMOR_PINJAMAN, $nomorPinjaman)
            ->where(TrsCicilan::FIELD_NIK, $nik)
            ->where(TrsCicilan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->get();

        if ($cicilanData->isEmpty()) {
            throw new \Exception('Data cicilan tidak ditemukan untuk pinjaman ini');
        }

        $sisaPokok = PelunasanCalculator::calculateRemainingPrincipal($cicilanData);
        $sisaBunga = PelunasanCalculator::calculateRemainingInterest($cicilanData);
        $totalSisaCicilan = $sisaPokok + $sisaBunga;

        $isValid = PelunasanCalculator::validatePelunasanAmount($nominalPelunasan, $totalSisaCicilan, 0.05);

        if (! $isValid) {
            $difference = PelunasanCalculator::getAmountDifference($nominalPelunasan, $totalSisaCicilan);
            $percentage = PelunasanCalculator::getAmountDifferencePercentage($nominalPelunasan, $totalSisaCicilan);

            throw new \Exception(
                'Nominal pelunasan tidak sesuai dengan total sisa cicilan. '.
                'Total sisa cicilan: Rp '.number_format($totalSisaCicilan, 0, ',', '.').
                ', Nominal pelunasan: Rp '.number_format($nominalPelunasan, 0, ',', '.').
                ', Selisih: Rp '.number_format(abs($difference), 0, ',', '.').
                ' ('.number_format($percentage, 2).'%). '.
                'Toleransi maksimal 5%.'
            );
        }
    }

    /**
     * Dapatkan aturan validasi untuk aksi store
     *
     */
    public static function getStoreValidationRules(): array
    {
        return [
            'pinjaman_ref' => 'nullable|string',  
            'nomor_pinjaman' => 'required|string',  
            'total_pelunasan' => 'required|numeric|min:1',
            'bukti_pelunasan' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ];
    }

    /**
     * Dapatkan aturan validasi untuk aksi persetujuan
     *
     */
    public static function getApprovalValidationRules(): array
    {
        return [
            'action' => 'required|in:approve,reject',
            'catatan_approval' => 'required_if:action,reject|nullable|string|max:500',
        ];
    }
}
