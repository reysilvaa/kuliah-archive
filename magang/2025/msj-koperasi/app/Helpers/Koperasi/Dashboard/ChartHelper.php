<?php

namespace App\Helpers\Koperasi\Dashboard;

use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Models\TrsPinjaman;
use App\Models\TrsCicilan;
use App\Models\TrsDebitKredit;
use App\Models\TrsShu;
use App\Models\MstAnggota;
use Illuminate\Support\Facades\DB;

class ChartHelper
{
    public static function getPinjamanStatusChart($month = null, $year = null): array
    {
        $queryYear = $year ?: date('Y');

        $aktifQuery = TrsPinjaman::where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_APPROVED_ADMIN_1)
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->whereYear(TrsPinjaman::FIELD_TANGGAL_APPROVAL, $queryYear);

        if ($month) {
            $aktifQuery->whereMonth(TrsPinjaman::FIELD_TANGGAL_APPROVAL, $month);
        }

        $aktif = $aktifQuery->count();

        $selesaiQuery = TrsPinjaman::where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_APPROVED_ADMIN_1)
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->whereYear(TrsPinjaman::FIELD_TANGGAL_APPROVAL, $queryYear)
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
            });

        if ($month) {
            $selesaiQuery->whereMonth(TrsPinjaman::FIELD_TANGGAL_APPROVAL, $month);
        }

        $selesai = $selesaiQuery->count();

        $pendingQuery = TrsPinjaman::where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_PENDING)
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->whereYear(TrsPinjaman::FIELD_TANGGAL_PENGAJUAN, $queryYear);

        if ($month) {
            $pendingQuery->whereMonth(TrsPinjaman::FIELD_TANGGAL_PENGAJUAN, $month);
        }

        $pending = $pendingQuery->count();

        return [
            'labels' => ['Pinjaman Aktif', 'Pinjaman Selesai', 'Pinjaman Pending'],
            'data' => [$aktif, $selesai, $pending],
            'label' => 'Jumlah Pinjaman',
            'unit' => '',
        ];
    }

    public static function getAnggotaChart(): array
    {
        $aktif = MstAnggota::where(MstAnggota::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)->count();
        $calon = DB::table('users')
            ->where('idroles', 'anggot')
            ->where('isactive', KoperasiConstants::VALUE_ACTIVE)
            ->whereNotIn('id', function ($query) {
                $query->select('user_id')
                    ->from('mst_anggota')
                    ->where('isactive', KoperasiConstants::VALUE_ACTIVE);
            })
            ->count();
        $total = DB::table('users')->where('isactive', KoperasiConstants::VALUE_ACTIVE)->count();

        return [
            'labels' => ['Anggota Aktif', 'Calon Anggota', 'Total Pengguna'],
            'data' => [$aktif, $calon, $total],
            'label' => 'Jumlah',
            'unit' => '',
        ];
    }

    public static function getDebitKreditChart($month = null, $year = null): array
    {
        $queryMonth = $month ?: date('m');
        $queryYear = $year ?: date('Y');

        $debitQuery = TrsDebitKredit::where(TrsDebitKredit::FIELD_TYPE, KoperasiConstants::TRANSACTION_TYPE_DEBIT)
            ->whereYear(TrsDebitKredit::FIELD_TANGGAL, $queryYear)
            ->where(TrsDebitKredit::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE);

        $kreditQuery = TrsDebitKredit::where(TrsDebitKredit::FIELD_TYPE, KoperasiConstants::TRANSACTION_TYPE_KREDIT)
            ->whereYear(TrsDebitKredit::FIELD_TANGGAL, $queryYear)
            ->where(TrsDebitKredit::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE);

        if ($month) {
            $debitQuery->whereMonth(TrsDebitKredit::FIELD_TANGGAL, $queryMonth);
            $kreditQuery->whereMonth(TrsDebitKredit::FIELD_TANGGAL, $queryMonth);
        }

        $totalDebit = $debitQuery->sum(TrsDebitKredit::FIELD_NOMINAL);
        $totalKredit = $kreditQuery->sum(TrsDebitKredit::FIELD_NOMINAL);

        return [
            'labels' => ['Total Debit', 'Total Kredit'],
            'data' => [$totalDebit / 1000000, $totalKredit / 1000000],
            'label' => 'Nominal (Juta Rp)',
            'unit' => 'Juta Rp',
        ];
    }

    public static function getShuChart($year = null): array
    {
        // Ambil tahun terbaru yang ada data SHU-nya
        $latestYear = TrsShu::where(TrsShu::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->selectRaw('MAX(RIGHT('.TrsShu::FIELD_PERIODE.', 4)) as tahun')
            ->value('tahun');

        // Jika tidak ada data, gunakan tahun sekarang
        $endYear = $latestYear ? (int) $latestYear : ($year ?: (int) date('Y'));

        // Tampilkan 5 tahun dari tahun terbaru (endYear - 4 sampai endYear)
        $labels = [];
        $chartData = [];

        for ($i = 4; $i >= 0; $i--) {
            $currentYear = $endYear - $i;
            $labels[] = (string) $currentYear;

            $sum = TrsShu::where(TrsShu::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
                ->where(function ($query) use ($currentYear) {
                    $query->where(TrsShu::FIELD_PERIODE, $currentYear)
                          ->orWhere(TrsShu::FIELD_PERIODE, 'LIKE', '%'.$currentYear);
                })
                ->sum(TrsShu::FIELD_TOTAL_SHU);
            $chartData[] = (float) $sum;
        }

        return [
            'labels' => $labels,
            'data' => $chartData,
            'label' => 'SHU (Rp)',
            'unit' => 'Rp',
        ];
    }

    public static function getDepartemenChart($month = null, $year = null): array
    {
        $queryYear = $year ?: date('Y');
        $departemenQuery = TrsPinjaman::join(MstAnggota::TABLE, TrsPinjaman::TABLE.'.'.TrsPinjaman::FIELD_NIK, '=', MstAnggota::TABLE.'.'.MstAnggota::FIELD_NIK)
            ->select(MstAnggota::FIELD_DEPARTEMEN, DB::raw('COUNT(*) as total'))
            ->where(TrsPinjaman::TABLE.'.'.TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_APPROVED_ADMIN_1)
            ->where(TrsPinjaman::TABLE.'.'.TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->where(MstAnggota::TABLE.'.'.MstAnggota::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->whereNotNull(MstAnggota::FIELD_DEPARTEMEN)
            ->whereYear(TrsPinjaman::TABLE.'.'.TrsPinjaman::FIELD_TANGGAL_APPROVAL, $queryYear);

        if ($month) {
            $departemenQuery->whereMonth(TrsPinjaman::TABLE.'.'.TrsPinjaman::FIELD_TANGGAL_APPROVAL, $month);
        }

        $departemen = $departemenQuery->groupBy(MstAnggota::FIELD_DEPARTEMEN)
            ->orderBy('total', 'desc')
            ->limit(5)
            ->get();

        return [
            'labels' => $departemen->pluck('departemen')->toArray(),
            'data' => $departemen->pluck('total')->toArray(),
            'label' => 'Jumlah Pinjaman',
            'unit' => '',
        ];
    }
}