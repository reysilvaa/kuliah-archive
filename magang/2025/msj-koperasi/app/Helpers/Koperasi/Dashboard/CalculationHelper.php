<?php

namespace App\Helpers\Koperasi\Dashboard;

use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Models\TrsPinjaman;
use App\Models\TrsCicilan;
use App\Models\MstAnggota;
use Illuminate\Support\Facades\DB;

class CalculationHelper
{
    public static function getCompletedLoansCount(): int
    {
        return TrsPinjaman::where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_APPROVED_ADMIN_1)
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from(TrsCicilan::TABLE)
                    ->whereRaw(TrsCicilan::TABLE.'.'.TrsCicilan::FIELD_NOMOR_PINJAMAN.' = '.TrsPinjaman::TABLE.'.'.TrsPinjaman::FIELD_NOMOR_PINJAMAN)
                    ->where(TrsCicilan::FIELD_ISBAYAR, KoperasiConstants::VALUE_UNPAID)
                    ->where(TrsCicilan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE);
            })
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from(TrsCicilan::TABLE)
                    ->whereRaw(TrsCicilan::TABLE.'.'.TrsCicilan::FIELD_NOMOR_PINJAMAN.' = '.TrsPinjaman::TABLE.'.'.TrsPinjaman::FIELD_NOMOR_PINJAMAN)
                    ->where(TrsCicilan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE);
            })
            ->count();
    }

    public static function getLoansByDepartment($limit = 5)
    {
        return TrsPinjaman::join(MstAnggota::TABLE, TrsPinjaman::TABLE.'.'.TrsPinjaman::FIELD_NIK, '=', MstAnggota::TABLE.'.'.MstAnggota::FIELD_NIK)
            ->select(MstAnggota::FIELD_DEPARTEMEN, DB::raw('COUNT(*) as total'), DB::raw('SUM('.TrsPinjaman::FIELD_NOMINAL_PINJAMAN.') as nominal'))
            ->where(TrsPinjaman::TABLE.'.'.TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_APPROVED_ADMIN_1)
            ->where(TrsPinjaman::TABLE.'.'.TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->where(MstAnggota::TABLE.'.'.MstAnggota::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->whereNotNull(MstAnggota::FIELD_DEPARTEMEN)
            ->groupBy(MstAnggota::FIELD_DEPARTEMEN)
            ->orderBy('total', 'desc')
            ->limit($limit)
            ->get();
    }

    public static function getLoanTrends($months = 6): array
    {
        $trends = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $count = TrsPinjaman::whereMonth(TrsPinjaman::FIELD_TANGGAL_PENGAJUAN, $date->month)
                ->whereYear(TrsPinjaman::FIELD_TANGGAL_PENGAJUAN, $date->year)
                ->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_APPROVED_ADMIN_1)
                ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
                ->count();
            $trends[] = [
                'bulan' => $date->format('M Y'),
                'jumlah' => $count,
            ];
        }
        return $trends;
    }

    public static function calculateFinancialSummary($year = null): array
    {
        $year = $year ?: date('Y');
        
        $totalPinjaman = TrsPinjaman::where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_APPROVED_ADMIN_1)
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->whereYear(TrsPinjaman::FIELD_TANGGAL_APPROVAL, $year)
            ->sum(TrsPinjaman::FIELD_NOMINAL_PINJAMAN);

        $pinjamanAktif = TrsPinjaman::where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_APPROVED_ADMIN_1)
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->count();

        return [
            'total_pinjaman' => $totalPinjaman,
            'pinjaman_aktif' => $pinjamanAktif,
            'pinjaman_selesai' => self::getCompletedLoansCount(),
        ];
    }
}