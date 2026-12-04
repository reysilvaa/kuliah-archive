<?php

namespace App\Helpers\Koperasi\Dashboard;

use App\Helpers\Koperasi\Constants\KoperasiConstants;

class StatsHelper
{
    public static function getStatsForAnggota($nik): array
    {
        $activeLoan = DashboardRepositories::getActiveLoan($nik);
        $loanHistory = DashboardRepositories::getLoanHistory($nik);

        $stats = [
            'pinjaman_berjalan' => $activeLoan,
            'historiPinjaman' => $loanHistory,
            'totalCicilanBulan' => 0,
            'sisaBulan' => 0,
        ];

        if ($activeLoan) {
            $stats['sisaBulan'] = DashboardRepositories::getUnpaidInstallmentCount($activeLoan->nomor_pinjaman);
            $stats['totalCicilanBulan'] = DashboardRepositories::getMonthlyInstallmentAmount($activeLoan->nomor_pinjaman);
        }

        return $stats;
    }

    public static function getStatsForKadmin(): array
    {
        $pinjamanStats = DashboardRepositories::getTotalPinjamanStats();
        $financialData = DashboardRepositories::getFinancialDataCurrentYear();
        $debitKreditStats = DashboardRepositories::getDebitKreditStatsCurrentMonth();
        $userStats = DashboardRepositories::getUserStatistics();

        return [
            'total_pinjaman' => $pinjamanStats['total_amount'],
            'total_pinjaman_aktif' => $pinjamanStats['total_count'],
            'total_pinjaman_bulan_ini' => $financialData['total_pinjaman_bulan_ini'],
            'jumlah_rekening_aktif' => DashboardRepositories::getActiveMembers(),
            'pengeluaran' => $financialData['pengeluaran'],
            'pemasukan' => $financialData['pemasukan'],
            'penarikan_simpanan' => 0, // Not implemented yet
            'pengajuan_pinjaman' => DashboardRepositories::getPendingApplicationsCount(),
            'pengajuan_pinjaman_menunggu' => DashboardRepositories::getPendingApplicationsCount(),
            'anggota_belum_setor' => 0, // Not implemented yet
            'total_debit' => $debitKreditStats['total_debit'],
            'total_kredit' => $debitKreditStats['total_kredit'],
            'count_debit' => $debitKreditStats['count_debit'],
            'count_kredit' => $debitKreditStats['count_kredit'],
            'total_anggota' => $userStats['total_anggota'],
            'calon_anggota' => $userStats['calon_anggota'],
            'total_pengguna' => $userStats['total_pengguna'],
        ];
    }

    public static function getStatsForAkredt(): array
    {
        // Stats for credit analyst role
        return [
            'pengajuan_review' => ApprovalHelper::getReviewApplicationsCount(),
            'pengajuan_approved' => ApprovalHelper::getApprovedThisMonthCount(),
            'pengajuan_rejected' => ApprovalHelper::getRejectedThisMonthCount(),
            'pinjaman_dengan_potongan' => ApprovalHelper::getLoansWithDeductions(),
            'pinjaman_dengan_pelunasan' => ApprovalHelper::getLoansWithSettlements(),
        ];
    }

    public static function getStatsForKetuum(): array
    {
        // Stats for chairman role
        $pinjamanStats = DashboardRepositories::getTotalPinjamanStatsForKetuum();
        $pinjamanStatsAktif = DashboardRepositories::getTotalPinjamanStats();
        
        return [
            'final_approval' => ApprovalHelper::getFinalApprovalCount(),
            'laporan_keuangan' => [
                'total_pinjaman' => $pinjamanStats['total_amount'],
                'total_shu' => DashboardRepositories::getShuTotalCurrentYear(),
                'pinjaman_aktif' => $pinjamanStatsAktif['total_count'],
                'pinjaman_selesai' => CalculationHelper::getCompletedLoansCount(),
                'pinjaman_transferred' => TransferHelper::getTransferredLoansCount(),
            ],
            'pinjaman_per_departemen' => CalculationHelper::getLoansByDepartment(),
            'trend_pinjaman' => CalculationHelper::getLoanTrends(),
        ];
    }

    public static function getStatsForAtrans(): array
    {
        // Stats for transfer admin role
        return [
            'transfer_pending' => TransferHelper::getPendingTransferCount(),
            'transfer_selesai' => TransferHelper::getCompletedTransferThisMonth(),
            'nominal_pending' => TransferHelper::getPendingTransferAmount(),
            'nominal_transfer' => TransferHelper::getTransferredAmountThisMonth(),
            'transfer_harian' => TransferHelper::getDailyTransferData(),
            'avg_process_time' => TransferHelper::getAverageProcessTime(),
        ];
    }

    public static function processShuData($shuRaw, $limit = 5): array
    {
        $shuData = [];
        foreach ($shuRaw as $shu) {
            $year = substr($shu->periode, -4);
            if (!isset($shuData[$year])) {
                $shuData[$year] = 0;
            }
            $shuData[$year] += $shu->total_shu;
        }

        krsort($shuData);
        $shuData = array_slice($shuData, 0, $limit, true);

        return !empty($shuData) ? $shuData : [
            '2021' => 0, '2022' => 0, '2023' => 0, '2024' => 0, '2025' => 0
        ];
    }

    public static function getChartData($year = null): array
    {
        return DashboardRepositories::getMonthlyLoanApplications($year);
    }
}