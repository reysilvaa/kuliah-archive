<?php

namespace App\Helpers\Koperasi\Pelunasan;

use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Models\TrsCicilan;

class PelunasanCalculator
{

    /**
     * Menghitung detail pelunasan berdasarkan data cicilan
     *
     */
    public static function calculatePelunasanDetails($cicilanData): array
    {
        if ($cicilanData->isEmpty()) {
            throw new \Exception('Data cicilan tidak ditemukan');
        }

        $paidSummary = self::calculatePaidInstallments($cicilanData);

        $unpaidSummary = self::calculateUnpaidInstallments($cicilanData);

        $sisaPokok = self::calculateRemainingPrincipal($cicilanData);
        $sisaBunga = self::calculateRemainingInterest($cicilanData);

        return [
            'total_sudah_bayar' => $paidSummary['total'],
            'cicilan_terbayar' => $paidSummary['count'],
            'cicilan_belum_bayar' => $unpaidSummary['count'],
            'sisa_pokok' => $sisaPokok,
            'sisa_bunga' => $sisaBunga,
            'total_pelunasan' => $sisaPokok + $sisaBunga,
            'detail_cicilan_belum_bayar' => $unpaidSummary['details'],
        ];
    }

    /**
     * Hitung total jumlah pelunasan untuk pinjaman tertentu
     *
     */
    public static function calculateTotalPelunasan(string $nomorPinjaman, string $nik): float
    {
        $cicilanData = TrsCicilan::where(TrsCicilan::FIELD_NOMOR_PINJAMAN, $nomorPinjaman)
            ->where(TrsCicilan::FIELD_NIK, $nik)
            ->where(TrsCicilan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->orderBy(TrsCicilan::FIELD_ANGSURAN_KE)
            ->get();

        if ($cicilanData->isEmpty()) {
            throw new \Exception('Tidak ada data cicilan untuk pinjaman ini');
        }

        $sisaPokok = self::calculateRemainingPrincipal($cicilanData);
        $sisaBunga = self::calculateRemainingInterest($cicilanData);

        return $sisaPokok + $sisaBunga;
    }

    /**
     * Hitung sisa pokok dari cicilan yang belum dibayar
     *
     */
    public static function calculateRemainingPrincipal($cicilanData): float
    {
        return $cicilanData
            ->where(TrsCicilan::FIELD_ISBAYAR, KoperasiConstants::VALUE_UNPAID)
            ->sum(TrsCicilan::FIELD_NOMINAL_POKOK);
    }

    /**
     * Hitung sisa bunga dari cicilan yang belum dibayar
     *
     */
    public static function calculateRemainingInterest($cicilanData): float
    {
        return $cicilanData
            ->where(TrsCicilan::FIELD_ISBAYAR, KoperasiConstants::VALUE_UNPAID)
            ->sum(TrsCicilan::FIELD_BUNGA_RP);
    }

    /**
     * Hitung ringkasan cicilan yang telah dibayar
     *
     */
    public static function calculatePaidInstallments($cicilanData): array
    {
        $paidCicilan = $cicilanData->where(TrsCicilan::FIELD_ISBAYAR, KoperasiConstants::VALUE_PAID);

        return [
            'count' => $paidCicilan->count(),
            'total' => $paidCicilan->sum(TrsCicilan::FIELD_TOTAL_ANGSURAN),
        ];
    }

    /**
     * Hitung ringkasan cicilan yang belum dibayar
     *
     */
    public static function calculateUnpaidInstallments($cicilanData): array
    {
        $unpaidCicilan = $cicilanData->where(TrsCicilan::FIELD_ISBAYAR, KoperasiConstants::VALUE_UNPAID);

        return [
            'count' => $unpaidCicilan->count(),
            'total' => $unpaidCicilan->sum(function ($cicilan) {
                return $cicilan->{TrsCicilan::FIELD_NOMINAL_POKOK} + $cicilan->{TrsCicilan::FIELD_BUNGA_RP};
            }),
            'details' => $unpaidCicilan,
        ];
    }

    /**
     * Validasi jumlah pelunasan terhadap total cicilan yang tersisa
     *
     */
    public static function validatePelunasanAmount(
        float $nominalPelunasan,
        float $totalSisaCicilan,
        float $tolerance = 0.05
    ): bool {
        $difference = abs(self::getAmountDifference($nominalPelunasan, $totalSisaCicilan));
        $allowedDifference = $totalSisaCicilan * $tolerance;

        return $difference <= $allowedDifference;
    }

    /**
     * Dapatkan selisih jumlah antara nominal dan total
     *
     */
    public static function getAmountDifference(float $nominal, float $total): float
    {
        return $nominal - $total;
    }

    /**
     * Dapatkan selisih jumlah dalam bentuk persentase
     *
     */
    public static function getAmountDifferencePercentage(float $nominal, float $total): float
    {
        if ($total == 0) {
            return 0;
        }

        return abs(($nominal - $total) / $total * 100);
    }
}
