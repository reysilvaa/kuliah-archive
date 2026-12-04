<?php

namespace App\Helpers\Koperasi\Dashboard;

use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Models\TrsPinjaman;
use App\Models\TrsPotongan;
use App\Models\TrsPelunasan;

class ApprovalHelper
{
    public static function getReviewApplicationsCount(): int
    {
        return TrsPinjaman::where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_APPROVED_ADMIN_1)
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->count();
    }

    public static function getApprovedThisMonthCount(): int
    {
        return TrsPinjaman::whereIn(TrsPinjaman::FIELD_STATUS, [
            KoperasiConstants::STATUS_APPROVED_ADMIN_2,
            KoperasiConstants::STATUS_APPROVED_KETUA_UMUM,
            KoperasiConstants::STATUS_TRANSFERRED,
            KoperasiConstants::STATUS_FINISHED,
        ])
            ->whereMonth(TrsPinjaman::FIELD_TANGGAL_APPROVAL, date('m'))
            ->whereYear(TrsPinjaman::FIELD_TANGGAL_APPROVAL, date('Y'))
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->count();
    }

    public static function getRejectedThisMonthCount(): int
    {
        return TrsPinjaman::where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_REJECTED)
            ->whereMonth(TrsPinjaman::FIELD_UPDATED_AT, date('m'))
            ->whereYear(TrsPinjaman::FIELD_UPDATED_AT, date('Y'))
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->count();
    }

    public static function getLoansWithDeductions(): int
    {
        return TrsPinjaman::query()
            ->join(TrsPotongan::TABLE.' as pot', TrsPinjaman::TABLE.'.'.TrsPinjaman::FIELD_NIK, '=', 'pot.'.TrsPotongan::FIELD_NIK)
            ->where(TrsPinjaman::TABLE.'.'.TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_APPROVED_ADMIN_1)
            ->where(TrsPinjaman::TABLE.'.'.TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->where('pot.'.TrsPotongan::FIELD_CICILAN_PINJAMAN, '>', 0)
            ->where('pot.'.TrsPotongan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->distinct()
            ->count(TrsPinjaman::TABLE.'.'.TrsPinjaman::FIELD_NOMOR_PINJAMAN);
    }

    public static function getLoansWithSettlements(): int
    {
        return TrsPinjaman::query()
            ->join(TrsPelunasan::TABLE.' as pel', TrsPinjaman::TABLE.'.'.TrsPinjaman::FIELD_NOMOR_PINJAMAN, '=', 'pel.'.TrsPelunasan::FIELD_NOMOR_PINJAMAN)
            ->where(TrsPinjaman::TABLE.'.'.TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_APPROVED_ADMIN_1)
            ->where(TrsPinjaman::TABLE.'.'.TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->where('pel.'.TrsPelunasan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->distinct()
            ->count(TrsPinjaman::TABLE.'.'.TrsPinjaman::FIELD_NOMOR_PINJAMAN);
    }

    public static function getFinalApprovalCount(): int
    {
        return TrsPinjaman::where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_APPROVED_ADMIN_2)
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->count();
    }
}