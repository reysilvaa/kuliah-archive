<?php

namespace App\Helpers\Koperasi\Pengajuan;

use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Helpers\Koperasi\Generator\CicilanGenerator;
use App\Models\TrsCicilan;
use App\Models\TrsPinjaman;
use App\Rules\TopUpEligibilityRule;

class CalculationHelper
{
    public static function calculateTransfer($nik, $loanAmount, $applicationType)
    {
        if ($applicationType === KoperasiConstants::JENIS_PENGAJUAN_BARU) {
            return [
                'nominal_transfer' => $loanAmount,
                'keterangan' => 'Pinjaman baru - nominal penuh ditransfer',
                'sisa_cicilan_total' => 0,
            ];
        }

        $activeLoan = PinjamanRepositories::getActiveLoan($nik);

        if (! $activeLoan) {
            return [
                'nominal_transfer' => $loanAmount,
                'keterangan' => 'Tidak ada pinjaman aktif - nominal penuh ditransfer',
                'sisa_cicilan_total' => 0,
            ];
        }

        $remainingAmount = PinjamanRepositories::getRemainingAmount(
            $activeLoan->{TrsPinjaman::FIELD_NOMOR_PINJAMAN},
            $nik
        );

        return [
            'nominal_transfer' => max(0, $loanAmount - $remainingAmount),
            'keterangan' => 'Top up - nominal dikurangi sisa cicilan',
            'sisa_cicilan_total' => $remainingAmount,
        ];
    }

    /**
     * Generate breakdown cicilan untuk ditampilkan di view
     * Menggunakan CicilanGenerator untuk konsistensi perhitungan
     */
    public static function getBreakdownCicilan(float $nominalPinjaman, int $tenorPinjaman): array
    {
        $calculation = CicilanGenerator::calculate(null, $nominalPinjaman, $tenorPinjaman, true);

        $jadwalCicilan = $calculation['jadwal_cicilan'] ?? [];
        $cicilanData = [];
        $saldoAwal = $nominalPinjaman;

        foreach ($jadwalCicilan as $jadwal) {
            $angsuranPokok = $jadwal['nominal_pokok'];
            $saldoAkhir = $saldoAwal - $angsuranPokok;

            $cicilanData[] = [
                'bulan' => $jadwal['bulan_ke'],
                'saldo_awal' => $saldoAwal,
                'angsuran_pokok' => $angsuranPokok,
                'angsuran_bunga' => $jadwal['nominal_bunga'],
                'total_angsuran' => $jadwal['total_angsuran'],
                'saldo_akhir' => $saldoAkhir,
            ];

            $saldoAwal = $saldoAkhir;
        }

        return [
            'cicilan_data' => $cicilanData,
            'total_pokok' => $calculation['total_pokok'],
            'total_bunga' => $calculation['total_bunga'],
            'grand_total' => $calculation['grand_total'],
            'bunga_rate_percent' => $calculation['bunga_rate'] * 100,
        ];
    }

    public static function determineApplicationType($nik)
    {
        $eligibilityResult = TopUpEligibilityRule::checkEligibility($nik);

        $pinjamanAktif = $eligibilityResult['pinjaman_aktif'] ?? null;

        if (! $pinjamanAktif) {
            return [
                'jenis_pengajuan' => $eligibilityResult['jenis_pengajuan'],
                'keterangan' => $eligibilityResult['message'],
                'sisa_cicilan' => $eligibilityResult['sisa_cicilan'],
                'pinjaman_aktif' => null,
                'cicilan_belum_bayar' => [],
            ];
        }

        $allInstallments = TrsCicilan::where(TrsCicilan::FIELD_NOMOR_PINJAMAN, $pinjamanAktif->{TrsPinjaman::FIELD_NOMOR_PINJAMAN})
            ->where(TrsCicilan::FIELD_NIK, $nik)
            ->orderBy(TrsCicilan::FIELD_ANGSURAN_KE)
            ->get();

        $unpaidInstallments = $allInstallments->filter(function ($installment) {
            return $installment->{TrsCicilan::FIELD_ISBAYAR} != '1';
        });

        // Hitung saldo awal berdasarkan cicilan yang sudah dibayar
        $nominalPinjaman = (float) $pinjamanAktif->{TrsPinjaman::FIELD_NOMINAL_PINJAMAN};
        $unpaidInstallmentsList = $unpaidInstallments->map(function ($installment) use ($allInstallments, $nominalPinjaman) {
            // Hitung saldo awal = nominal pinjaman - total pokok yang sudah dibayar sebelum cicilan ini
            $totalPokokTerbayar = $allInstallments
                ->filter(function ($c) use ($installment) {
                    return $c->{TrsCicilan::FIELD_ANGSURAN_KE} < $installment->{TrsCicilan::FIELD_ANGSURAN_KE}
                        && $c->{TrsCicilan::FIELD_ISBAYAR} == '1';
                })
                ->sum(TrsCicilan::FIELD_NOMINAL_POKOK);

            $saldoAwal = $nominalPinjaman - $totalPokokTerbayar;

            return [
                'angsuran_ke' => $installment->{TrsCicilan::FIELD_ANGSURAN_KE},
                'tanggal_jatuh_tempo' => $installment->{TrsCicilan::FIELD_PERIODE},
                'saldo_awal' => max(0, $saldoAwal),
                'angsuran_pokok' => (float) $installment->{TrsCicilan::FIELD_NOMINAL_POKOK},
                'angsuran_bunga' => (float) $installment->{TrsCicilan::FIELD_BUNGA_RP},
                'total_angsuran' => (float) $installment->{TrsCicilan::FIELD_TOTAL_ANGSURAN},
                'status_bayar' => $installment->{TrsCicilan::FIELD_ISBAYAR} == '1' ? 'lunas' : 'belum_bayar',
            ];
        })->values()->toArray();

        $activeLoanData = [
            'nomor_pinjaman' => $pinjamanAktif->{TrsPinjaman::FIELD_NOMOR_PINJAMAN},
            'nominal_pinjaman' => (float) $pinjamanAktif->{TrsPinjaman::FIELD_NOMINAL_PINJAMAN},
            'total_pinjaman' => (float) $pinjamanAktif->{TrsPinjaman::FIELD_TOTAL_PINJAMAN},
            'tenor_pinjaman' => $pinjamanAktif->{TrsPinjaman::FIELD_TENOR_PINJAMAN},
            'tanggal_pengajuan' => $pinjamanAktif->{TrsPinjaman::FIELD_TANGGAL_PENGAJUAN},
        ];

        return [
            'jenis_pengajuan' => $eligibilityResult['jenis_pengajuan'],
            'keterangan' => $eligibilityResult['message'],
            'sisa_cicilan' => $eligibilityResult['sisa_cicilan'],
            'pinjaman_aktif' => $activeLoanData,
            'cicilan_belum_bayar' => $unpaidInstallmentsList,
        ];
    }
}
