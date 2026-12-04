<?php

namespace App\Helpers\Koperasi\Dashboard;

use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Models\MstAnggota;
use App\Models\TrsCicilan;
use App\Models\TrsDebitKredit;
use App\Models\TrsPelunasan;
use App\Models\TrsPinjaman;
use App\Models\TrsPotongan;
use App\Models\TrsShu;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardRepositories
{
    // User & Member related queries
    public static function getUserLogin()
    {
        return User::find(session('username'));
    }

    public static function getMemberByUserId($userId)
    {
        return MstAnggota::where('user_id', $userId)->first();
    }

    public static function getActiveMembers()
    {
        return MstAnggota::where(MstAnggota::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)->count();
    }

    // Pinjaman related queries
    public static function getActiveLoan($nik)
    {
        return TrsPinjaman::where(TrsPinjaman::FIELD_NIK, $nik)
            ->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_TRANSFERRED)
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->first();
    }

    public static function getLoanHistory($nik, $limit = 5)
    {
        $pinjamans = TrsPinjaman::where(TrsPinjaman::FIELD_NIK, $nik)
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->orderBy(TrsPinjaman::FIELD_TANGGAL_PENGAJUAN, 'desc')
            ->limit($limit)
            ->get();

        foreach ($pinjamans as $pinjaman) {
            // Get first installment period (periode pencairan/awal cicilan)
            $firstCicilan = TrsCicilan::where(TrsCicilan::FIELD_NOMOR_PINJAMAN, $pinjaman->nomor_pinjaman)
                ->where(TrsCicilan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
                ->orderBy(TrsCicilan::FIELD_ANGSURAN_KE, 'asc')
                ->first();

            // Get last installment period (cicilan terakhir)
            $lastCicilan = TrsCicilan::where(TrsCicilan::FIELD_NOMOR_PINJAMAN, $pinjaman->nomor_pinjaman)
                ->where(TrsCicilan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
                ->orderBy(TrsCicilan::FIELD_ANGSURAN_KE, 'desc')
                ->first();

            $pinjaman->periode_mulai = $firstCicilan ? $firstCicilan->periode : null;
            $pinjaman->periode_selesai = $lastCicilan ? $lastCicilan->periode : null;
        }

        return $pinjamans;
    }

    public static function getTotalPinjamanStats()
    {
        return [
            'total_amount' => TrsPinjaman::where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_APPROVED_ADMIN_1)
                ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
                ->sum(TrsPinjaman::FIELD_NOMINAL_PINJAMAN),
            'total_count' => TrsPinjaman::where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_APPROVED_ADMIN_1)
                ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
                ->count()
        ];
    }

    public static function getTotalPinjamanStatsForKetuum()
    {
        $currentYear = date('Y');
        
        return [
            'total_amount' => TrsPinjaman::where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_TRANSFERRED)
                ->whereYear(TrsPinjaman::FIELD_TANGGAL_TRANSFER, $currentYear)
                ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
                ->sum(TrsPinjaman::FIELD_NOMINAL_PINJAMAN),
            'total_count' => TrsPinjaman::where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_TRANSFERRED)
                ->whereYear(TrsPinjaman::FIELD_TANGGAL_TRANSFER, $currentYear)
                ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
                ->count()
        ];
    }

    public static function getPendingApplicationsCount()
    {
        return TrsPinjaman::where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_PENDING)
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->count();
    }

    public static function getFinancialDataCurrentYear()
    {
        $currentYear = date('Y');
        $currentMonth = date('m');
        $currentPeriode = date('mY');
        
        return [
            'pengeluaran' => TrsDebitKredit::where(TrsDebitKredit::FIELD_TYPE, KoperasiConstants::TRANSACTION_TYPE_KREDIT)
                ->whereYear(TrsDebitKredit::FIELD_TANGGAL, $currentYear)
                ->where(TrsDebitKredit::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
                ->sum(TrsDebitKredit::FIELD_NOMINAL),
            'pemasukan' => TrsDebitKredit::where(TrsDebitKredit::FIELD_TYPE, KoperasiConstants::TRANSACTION_TYPE_DEBIT)
                ->whereYear(TrsDebitKredit::FIELD_TANGGAL, $currentYear)
                ->where(TrsDebitKredit::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
                ->sum(TrsDebitKredit::FIELD_NOMINAL),   
            'total_pinjaman_bulan_ini' => TrsPinjaman::where(TrsPinjaman::FIELD_PERIODE, $currentPeriode)
                ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
                ->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_TRANSFERRED)
                ->where(TrsPinjaman::FIELD_STATUS, '!=', KoperasiConstants::STATUS_REJECTED)
                ->sum(TrsPinjaman::FIELD_NOMINAL_PINJAMAN)
        ];
    }

    // Cicilan related queries
    public static function getUnpaidInstallmentCount($nomorPinjaman)
    {
        return TrsCicilan::where(TrsCicilan::FIELD_NOMOR_PINJAMAN, $nomorPinjaman)
            ->where(TrsCicilan::FIELD_ISBAYAR, KoperasiConstants::VALUE_UNPAID)
            ->count();
    }

    public static function getMonthlyInstallmentAmount($nomorPinjaman)
    {
        $cicilan = TrsCicilan::where(TrsCicilan::FIELD_NOMOR_PINJAMAN, $nomorPinjaman)->first();
        return $cicilan ? $cicilan->total_angsuran : 0;
    }

    // SHU related queries
    public static function getShuDataByNik($nik)
    {
        return TrsShu::select(TrsShu::FIELD_PERIODE, TrsShu::FIELD_TOTAL_SHU)
            ->where(TrsShu::FIELD_NIK, $nik)
            ->where(TrsShu::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->get();
    }

    public static function getAllShuData()
    {
        return TrsShu::select(TrsShu::FIELD_PERIODE, TrsShu::FIELD_TOTAL_SHU)
            ->where(TrsShu::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->get();
    }

    public static function getShuTotalCurrentYear()
    {
        return TrsShu::where(TrsShu::FIELD_PERIODE, 'LIKE', '%'.date('Y'))
            ->where(TrsShu::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->sum(TrsShu::FIELD_TOTAL_SHU);
    }

    // DebitKredit related queries
    public static function getDebitKreditStatsCurrentMonth()
    {
        $currentMonth = date('m');
        $currentYear = date('Y');

        return [
            'total_debit' => TrsDebitKredit::where(TrsDebitKredit::FIELD_TYPE, KoperasiConstants::TRANSACTION_TYPE_DEBIT)
                ->whereMonth(TrsDebitKredit::FIELD_TANGGAL, $currentMonth)
                ->whereYear(TrsDebitKredit::FIELD_TANGGAL, $currentYear)
                ->where(TrsDebitKredit::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
                ->sum(TrsDebitKredit::FIELD_NOMINAL),
            'total_kredit' => TrsDebitKredit::where(TrsDebitKredit::FIELD_TYPE, KoperasiConstants::TRANSACTION_TYPE_KREDIT)
                ->whereMonth(TrsDebitKredit::FIELD_TANGGAL, $currentMonth)
                ->whereYear(TrsDebitKredit::FIELD_TANGGAL, $currentYear)
                ->where(TrsDebitKredit::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
                ->sum(TrsDebitKredit::FIELD_NOMINAL),
            'count_debit' => TrsDebitKredit::where(TrsDebitKredit::FIELD_TYPE, KoperasiConstants::TRANSACTION_TYPE_DEBIT)
                ->whereMonth(TrsDebitKredit::FIELD_TANGGAL, $currentMonth)
                ->whereYear(TrsDebitKredit::FIELD_TANGGAL, $currentYear)
                ->where(TrsDebitKredit::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
                ->count(),
            'count_kredit' => TrsDebitKredit::where(TrsDebitKredit::FIELD_TYPE, KoperasiConstants::TRANSACTION_TYPE_KREDIT)
                ->whereMonth(TrsDebitKredit::FIELD_TANGGAL, $currentMonth)
                ->whereYear(TrsDebitKredit::FIELD_TANGGAL, $currentYear)
                ->where(TrsDebitKredit::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
                ->count()
        ];
    }

    // User Statistics
    public static function getUserStatistics()
    {
        return [
            'total_anggota' => MstAnggota::where(MstAnggota::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)->count(),
            'calon_anggota' => DB::table('users')
                ->where('idroles', 'anggot')
                ->where('isactive', KoperasiConstants::VALUE_ACTIVE)
                ->whereNotIn('id', function ($query) {
                    $query->select('user_id')
                        ->from(MstAnggota::TABLE)
                        ->where('isactive', KoperasiConstants::VALUE_ACTIVE);
                })
                ->count(),
            'total_pengguna' => DB::table('users')
                ->where('isactive', KoperasiConstants::VALUE_ACTIVE)
                ->count()
        ];
    }

    // Chart data queries
    public static function getMonthlyLoanApplications($year = null)
    {
        $year = $year ?: date('Y');
        $chartData = [];
        
        for ($i = 1; $i <= 12; $i++) {
            $count = TrsPinjaman::whereMonth(TrsPinjaman::FIELD_TANGGAL_PENGAJUAN, $i)
                ->whereYear(TrsPinjaman::FIELD_TANGGAL_PENGAJUAN, $year)
                ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
                ->count();
            $chartData[] = $count;
        }
        
        return $chartData;
    }
}