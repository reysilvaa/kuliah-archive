<?php

namespace App\Helpers\Koperasi\Dashboard;

use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Models\TrsPinjaman;

class TransferHelper
{
    public static function getPendingTransferCount(): int
    {
        return TrsPinjaman::where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_APPROVED_KETUA_UMUM)
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->count();
    }

    public static function getCompletedTransferThisMonth(): int
    {
        return TrsPinjaman::whereNotNull(TrsPinjaman::FIELD_TANGGAL_TRANSFER)
            ->whereMonth(TrsPinjaman::FIELD_TANGGAL_TRANSFER, date('m'))
            ->whereYear(TrsPinjaman::FIELD_TANGGAL_TRANSFER, date('Y'))
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->count();
    }

    public static function getPendingTransferAmount(): float
    {
        return TrsPinjaman::where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_APPROVED_KETUA_UMUM)
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->sum(TrsPinjaman::FIELD_NOMINAL_PINJAMAN);
    }

    public static function getTransferredAmountThisMonth(): float
    {
        return TrsPinjaman::whereNotNull(TrsPinjaman::FIELD_TANGGAL_TRANSFER)
            ->whereMonth(TrsPinjaman::FIELD_TANGGAL_TRANSFER, date('m'))
            ->whereYear(TrsPinjaman::FIELD_TANGGAL_TRANSFER, date('Y'))
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->sum(TrsPinjaman::FIELD_NOMINAL_PINJAMAN);
    }

    public static function getDailyTransferData($days = 7): array
    {
        $dailyData = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $count = TrsPinjaman::whereDate(TrsPinjaman::FIELD_TANGGAL_TRANSFER, $date->toDateString())
                ->whereNotNull(TrsPinjaman::FIELD_TANGGAL_TRANSFER)
                ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
                ->count();
            $dailyData[] = [
                'tanggal' => $date->format('d/m'),
                'jumlah' => $count,
            ];
        }
        return $dailyData;
    }

    public static function getAverageProcessTime(): float
    {
        $avgProcessTime = TrsPinjaman::whereNotNull(TrsPinjaman::FIELD_TANGGAL_TRANSFER)
            ->whereNotNull(TrsPinjaman::FIELD_TANGGAL_APPROVAL)
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->selectRaw('AVG(DATEDIFF(tanggal_transfer, tanggal_approval)) as avg_days')
            ->first();

        return $avgProcessTime ? round($avgProcessTime->avg_days, 1) : 0;
    }

    public static function getTransferredLoansCount(): int
    {
        return TrsPinjaman::whereNotNull(TrsPinjaman::FIELD_BUKTI_TRANSFER)
            ->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_APPROVED_ADMIN_1)
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->count();
    }
}