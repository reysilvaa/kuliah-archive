<?php

namespace App\Helpers\Koperasi\Pelunasan;

use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Helpers\Koperasi\Generator\IdGenerator;
use App\Models\TrsCicilan;
use App\Models\TrsPelunasan;
use App\Models\TrsPinjaman;

class PelunasanProcessor
{

    /**
     * Proses persetujuan atau penolakan pelunasan
     *
     */
    public static function processApproval(
        TrsPelunasan $pelunasan,
        string $action,
        string $catatanApproval,
        string $username
    ): TrsPelunasan {

        if (! in_array($action, ['approve', 'reject'])) {
            throw new \Exception('Action tidak valid. Harus approve atau reject');
        }

        $statusValue = $action === 'reject' ? 'rejected' : $action;

        $updateData = [
            TrsPelunasan::FIELD_STS => $statusValue,
            TrsPelunasan::FIELD_UPDATED_AT => now(),
            TrsPelunasan::FIELD_USER_UPDATE => $username,
        ];

        $pelunasan->update($updateData);

        if ($action === 'approve') {
            self::processPayment(
                $pelunasan->{TrsPelunasan::FIELD_NOMOR_PINJAMAN},
                $pelunasan->{TrsPelunasan::FIELD_NIK},
                $username
            );
        }

        return $pelunasan->refresh();
    }

    /**
     * Proses pembayaran untuk pelunasan yang disetujui
     *
     */
    public static function processPayment(
        string $nomorPinjaman,
        string $nik,
        string $username
    ): void {

        $updatedCount = self::updateCicilanStatus($nomorPinjaman, $nik, $username);

        if ($updatedCount === 0) {
            throw new \Exception('Tidak ada cicilan yang belum dibayar untuk pinjaman ini');
        }

        self::updatePinjamanStatus(
            $nomorPinjaman,
            $nik,
            KoperasiConstants::STATUS_FINISHED,
            $username
        );
    }

    /**
     * Perbarui status cicilan menjadi lunas untuk semua cicilan yang belum dibayar
     *
     */
    public static function updateCicilanStatus(
        string $nomorPinjaman,
        string $nik,
        string $username
    ): int {

        $unpaidCicilan = TrsCicilan::where(TrsCicilan::FIELD_NOMOR_PINJAMAN, $nomorPinjaman)
            ->where(TrsCicilan::FIELD_NIK, $nik)
            ->where(TrsCicilan::FIELD_ISBAYAR, KoperasiConstants::VALUE_UNPAID)
            ->where(TrsCicilan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->get();

        $updatedCount = 0;

        foreach ($unpaidCicilan as $cicilan) {
        
            $totalAngsuran = $cicilan->{TrsCicilan::FIELD_NOMINAL_POKOK} + $cicilan->{TrsCicilan::FIELD_BUNGA_RP};

           
            $cicilan->update([
                TrsCicilan::FIELD_ISBAYAR => KoperasiConstants::VALUE_PAID,
                TrsCicilan::FIELD_TOTAL_ANGSURAN => $totalAngsuran,
                TrsCicilan::FIELD_UPDATED_AT => now(),
                TrsCicilan::FIELD_USER_UPDATE => $username,
            ]);

            $updatedCount++;
        }

        return $updatedCount;
    }

    /**
     * Perbarui status pinjaman ke nilai yang ditentukan
     *
     */
    public static function updatePinjamanStatus(
        string $nomorPinjaman,
        string $nik,
        string $newStatus,
        string $username
    ): bool {
        $pinjaman = TrsPinjaman::where(TrsPinjaman::FIELD_NOMOR_PINJAMAN, $nomorPinjaman)
            ->where(TrsPinjaman::FIELD_NIK, $nik)
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->first();

        if (! $pinjaman) {
            throw new \Exception('Pinjaman tidak ditemukan');
        }

        return $pinjaman->update([
            TrsPinjaman::FIELD_STATUS => $newStatus,
            TrsPinjaman::FIELD_UPDATED_AT => now(),
            TrsPinjaman::FIELD_USER_UPDATE => $username,
        ]);
    }

    /**
     * Hasilkan ID pelunasan menggunakan IdGenerator
     */
    public static function generatePelunasanId(): string
    {
        return IdGenerator::generate('pelunasan');
    }

    /**
     * GDapatkan periode pelunasan dari cicilan pertama yang belum dibayar
     *
     */
    public static function getPeriodePelunasan(string $nomorPinjaman, string $nik): string
    {
        $firstUnpaidCicilan = TrsCicilan::where(TrsCicilan::FIELD_NOMOR_PINJAMAN, $nomorPinjaman)
            ->where(TrsCicilan::FIELD_NIK, $nik)
            ->where(TrsCicilan::FIELD_ISBAYAR, KoperasiConstants::VALUE_UNPAID)
            ->where(TrsCicilan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->orderBy(TrsCicilan::FIELD_ANGSURAN_KE)
            ->first();

        if (! $firstUnpaidCicilan) {
            throw new \Exception('Tidak ada cicilan yang belum dibayar untuk pinjaman ini');
        }

        return $firstUnpaidCicilan->{TrsCicilan::FIELD_PERIODE};
    }
}
