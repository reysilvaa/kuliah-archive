<?php

namespace App\Helpers\Koperasi\Pengajuan;

use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Helpers\Koperasi\PaketHelper;
use App\Models\TrsPinjaman;

class StatsHelper
{
    public static function getStatsForAdmin(string $userRole, int $approvalLevel, ?int $month = null, ?int $year = null): array
    {
        if ($userRole === KoperasiConstants::ROLE_ADMIN_TRANSFER) {
            // Admin transfer menghitung pengajuan dengan status 3 yang belum di-transfer
            $waitingForApproval = TrsPinjaman::where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
                ->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_APPROVED_KETUA_UMUM)
                ->whereNull(TrsPinjaman::FIELD_TANGGAL_TRANSFER)
                ->whereNull(TrsPinjaman::FIELD_BUKTI_TRANSFER)
                ->count();
        } else {
            $waitingForApproval = PinjamanRepositories::countPinjamanForApproval($userRole, $approvalLevel, $year, $month);
        }

        // Hitung sisa paket bulan ini
        $currentPeriod = now()->format('my');
        $sisaPaket = PaketHelper::calculate('available_packages', $currentPeriod);

        return [
            'menunggu_approval' => $waitingForApproval,
            'sisa_paket' => $sisaPaket,
        ];
    }

    public static function getStatsForUser(string $username): array
    {
        $member = FormHelper::getMemberByUsername($username);

        if (! $member) {
            return [
                'my_loans' => 0,
                'my_approved' => 0,
            ];
        }

        return [
            'my_loans' => PinjamanRepositories::countUserPinjaman($member->nik),
            'my_approved' => PinjamanRepositories::countUserApprovedPinjaman($member->nik),
        ];
    }

    public static function getTotalPinjamanByStatus(): array
    {
        return [
            'pending' => PinjamanRepositories::countPinjamanByStatus('pending'),
            'approved' => PinjamanRepositories::countPinjamanByStatus('approved'),
            'rejected' => PinjamanRepositories::countPinjamanByStatus('rejected'),
        ];
    }

    public static function getMonthlyStats(int $year): array
    {
        // Ambil semua data pinjaman tahun tersebut sekali saja
        $allPinjaman = TrsPinjaman::where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->whereYear(TrsPinjaman::FIELD_CREATED_AT, $year)
            ->get();

        $monthlyStats = [];

        for ($month = 1; $month <= 12; $month++) {
            $pinjamanBulanIni = $allPinjaman->filter(function ($pinjaman) use ($month) {
                return $pinjaman->{TrsPinjaman::FIELD_CREATED_AT}->month == $month;
            });

            $monthlyStats[$month] = [
                'total_loans' => $pinjamanBulanIni->count(),
                'approved_loans' => $pinjamanBulanIni->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_APPROVED_ADMIN_1)->count(),
                'rejected_loans' => $pinjamanBulanIni->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_REJECTED)->count(),
            ];
        }

        return $monthlyStats;
    }
}
