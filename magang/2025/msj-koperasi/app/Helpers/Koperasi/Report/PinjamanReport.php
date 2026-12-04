<?php

namespace App\Helpers\Koperasi\Report;

use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Helpers\Koperasi\FormatsPeriode;
use App\Models\MstAnggota;
use App\Models\TrsPinjaman;
use Illuminate\Http\Request;

class PinjamanReport
{
    use FormatsPeriode;

    public static function generate(Request $request): array
    {
        $filters = [
            'bulan' => $request->input('bulan'),
            'tahun' => $request->input('tahun'),
            'status' => $request->input('status'),
            'nik' => $request->input('nik'),
        ];

        \Illuminate\Support\Facades\Log::info('Laporan Pinjaman Filters:', $filters);

        $query = TrsPinjaman::where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE);

        if (! empty($filters['status']) && $filters['status'] !== 'all') {
            switch ($filters['status']) {
                case '0':
                    $query->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_PENDING);
                    break;
                case '1':
                    $query->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_APPROVED_ADMIN_1);
                    break;
                case '2':
                    $query->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_APPROVED_ADMIN_2);
                    break;
                case '3':
                    $query->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_APPROVED_KETUA_UMUM);
                    break;
                case '4':
                    $query->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_TRANSFERRED);
                    break;
                case '5':
                    $query->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_FINISHED);
                    break;
                case '-1':
                    $query->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_REJECTED);
                    break;
            }
        }

        if (! empty($filters['bulan']) && $filters['bulan'] !== 'all' && ! empty($filters['tahun'])) {
            $periodeMMYYYY = str_pad($filters['bulan'], 2, '0', STR_PAD_LEFT).$filters['tahun'];
            $query->where(TrsPinjaman::FIELD_PERIODE, $periodeMMYYYY);
        } elseif (! empty($filters['tahun'])) {
            $query->where(TrsPinjaman::FIELD_PERIODE, 'LIKE', '%'.$filters['tahun']);
        } elseif (! empty($filters['bulan']) && $filters['bulan'] !== 'all') {
            $monthPadded = str_pad($filters['bulan'], 2, '0', STR_PAD_LEFT);
            $query->where(TrsPinjaman::FIELD_PERIODE, 'LIKE', $monthPadded.'%');
        }

        // Filter by NIK
        if (! empty($filters['nik'])) {
            $query->where(TrsPinjaman::FIELD_NIK, $filters['nik']);
        }

        $pinjaman = $query->with('anggota')
            ->distinct()
            ->orderBy(TrsPinjaman::FIELD_TANGGAL_PENGAJUAN, 'desc')
            ->orderBy(TrsPinjaman::FIELD_NOMOR_PINJAMAN, 'desc')
            ->get();

        $transformedData = $pinjaman->map(function ($item) {
            $status = $item->{TrsPinjaman::FIELD_STATUS} ?? '';
            $isTransferred = ! empty($item->{TrsPinjaman::FIELD_TANGGAL_TRANSFER});

            // Map status to readable text
            switch ($status) {
                case KoperasiConstants::STATUS_PENDING:
                    $combinedStatus = 'Pending';
                    break;
                case KoperasiConstants::STATUS_APPROVED_ADMIN_1:
                    $combinedStatus = $isTransferred ? 'Sudah Transfer' : 'Approved Admin 1';
                    break;
                case KoperasiConstants::STATUS_APPROVED_ADMIN_2:
                    $combinedStatus = $isTransferred ? 'Sudah Transfer' : 'Approved Admin 2';
                    break;
                case KoperasiConstants::STATUS_APPROVED_KETUA_UMUM:
                    $combinedStatus = $isTransferred ? 'Sudah Transfer' : 'Approved Ketua Umum';
                    break;
                case KoperasiConstants::STATUS_TRANSFERRED:
                    $combinedStatus = 'Sudah Transfer';
                    break;
                case KoperasiConstants::STATUS_FINISHED:
                    $combinedStatus = 'Pinjaman Selesai';
                    break;
                case KoperasiConstants::STATUS_REJECTED:
                    $combinedStatus = 'Ditolak';
                    break;
                default:
                    $combinedStatus = 'Status '.$status;
                    break;
            }

            return [
                'nomor_pinjaman' => $item->{TrsPinjaman::FIELD_NOMOR_PINJAMAN} ?? '-',
                'nik' => $item->{TrsPinjaman::FIELD_NIK} ?? '-',
                'nama_pemilik_rekening' => $item->anggota->nama_pemilik_rekening ?? '-',
                'nama_lengkap' => $item->anggota->{MstAnggota::FIELD_NAMA_LENGKAP} ?? 'Data anggota tidak ditemukan',
                'no_rekening' => $item->anggota->no_rekening ?? '-',
                'nama_bank' => $item->anggota->nama_bank ?? '-',
                'nama_bank_transfer' => $item->anggota->nama_bank ?? '-',
                'jumlah_paket' => $item->{TrsPinjaman::FIELD_JUMLAH_PAKET_DIPILIH} ?? 0,
                'nominal_transfer' => $item->{TrsPinjaman::FIELD_NOMINAL_TRANSFER} ?? $item->{TrsPinjaman::FIELD_NOMINAL_PINJAMAN} ?? 0,
                'bunga_pinjaman' => $item->{TrsPinjaman::FIELD_BUNGA_PINJAMAN} ?? 0,
                'total_pinjaman' => $item->{TrsPinjaman::FIELD_TOTAL_PINJAMAN} ?? 0,
                'periode' => $item->{TrsPinjaman::FIELD_PERIODE} ?? '-',
                'periode_formatted' => self::formatPeriode($item->{TrsPinjaman::FIELD_PERIODE} ?? ''),
                'tanggal_pengajuan' => $item->{TrsPinjaman::FIELD_TANGGAL_PENGAJUAN} ?? '-',
                'tanggal_transfer' => $item->{TrsPinjaman::FIELD_TANGGAL_TRANSFER} ?? '-',
                'status_approval' => $item->{TrsPinjaman::FIELD_STATUS} ?? '-',
                'status' => $combinedStatus,
            ];
        })->toArray();

        $pendingCount = $pinjaman->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_PENDING)->count();

        $approvedAdmin1Count = $pinjaman->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_APPROVED_ADMIN_1)->count();
        $approvedAdmin2Count = $pinjaman->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_APPROVED_ADMIN_2)->count();
        $approvedKetuaCount = $pinjaman->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_APPROVED_KETUA_UMUM)->count();

        $transferredCount = $pinjaman->whereIn(TrsPinjaman::FIELD_STATUS, [
            KoperasiConstants::STATUS_TRANSFERRED,
            KoperasiConstants::STATUS_FINISHED,
        ])->count();

        $finishedCount = $pinjaman->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_FINISHED)->count();

        $rejectedCount = $pinjaman->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_REJECTED)->count();

        $notTransferredCount = $pinjaman->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_APPROVED_KETUA_UMUM)
            ->whereNull(TrsPinjaman::FIELD_TANGGAL_TRANSFER)->count();

        $summary = [
            'total_records' => $pinjaman->count(),
            'pending_count' => $pendingCount,
            'approved_admin_1_count' => $approvedAdmin1Count,
            'approved_admin_2_count' => $approvedAdmin2Count,
            'approved_ketua_count' => $approvedKetuaCount,
            'transferred_count' => $transferredCount,
            'finished_count' => $finishedCount,
            'rejected_count' => $rejectedCount,
            'not_transferred_count' => $notTransferredCount,
            'total_nominal' => $pinjaman->sum(TrsPinjaman::FIELD_TOTAL_PINJAMAN),
            'total_nominal_transferred' => $pinjaman->whereNotNull(TrsPinjaman::FIELD_TANGGAL_TRANSFER)->sum(TrsPinjaman::FIELD_NOMINAL_TRANSFER),
        ];

        return [
            'data' => $transformedData,
            'summary' => $summary,
            'filters' => array_filter($filters),
        ];
    }
}
