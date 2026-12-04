<?php

namespace App\Helpers\Koperasi\Report;

use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Models\MstAnggota;
use App\Models\TrsPinjaman;
use Illuminate\Http\Request;

class TransferReport
{
    public static function generate(Request $request): array
    {
        $filters = [
            'bulan' => $request->input('bulan'),
            'tahun' => $request->input('tahun'),
        ];

        $query = TrsPinjaman::where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->where(TrsPinjaman::FIELD_STATUS, '3');

        // Filter berdasarkan tanggal_transfer, jika null gunakan tanggal_approval atau created_at
        if (! empty($filters['bulan']) && ! empty($filters['tahun'])) {
            $query->where(function ($q) use ($filters) {
                $q->where(function ($sub) use ($filters) {
                    $sub->whereNotNull(TrsPinjaman::FIELD_TANGGAL_TRANSFER)
                        ->whereYear(TrsPinjaman::FIELD_TANGGAL_TRANSFER, $filters['tahun'])
                        ->whereMonth(TrsPinjaman::FIELD_TANGGAL_TRANSFER, $filters['bulan']);
                })->orWhere(function ($sub) use ($filters) {
                    $sub->whereNull(TrsPinjaman::FIELD_TANGGAL_TRANSFER)
                        ->whereYear(TrsPinjaman::FIELD_TANGGAL_APPROVAL, $filters['tahun'])
                        ->whereMonth(TrsPinjaman::FIELD_TANGGAL_APPROVAL, $filters['bulan']);
                });
            });
        } elseif (! empty($filters['tahun'])) {
            $query->where(function ($q) use ($filters) {
                $q->where(function ($sub) use ($filters) {
                    $sub->whereNotNull(TrsPinjaman::FIELD_TANGGAL_TRANSFER)
                        ->whereYear(TrsPinjaman::FIELD_TANGGAL_TRANSFER, $filters['tahun']);
                })->orWhere(function ($sub) use ($filters) {
                    $sub->whereNull(TrsPinjaman::FIELD_TANGGAL_TRANSFER)
                        ->whereYear(TrsPinjaman::FIELD_TANGGAL_APPROVAL, $filters['tahun']);
                });
            });
        } elseif (! empty($filters['bulan'])) {
            $query->where(function ($q) use ($filters) {
                $q->where(function ($sub) use ($filters) {
                    $sub->whereNotNull(TrsPinjaman::FIELD_TANGGAL_TRANSFER)
                        ->whereMonth(TrsPinjaman::FIELD_TANGGAL_TRANSFER, $filters['bulan']);
                })->orWhere(function ($sub) use ($filters) {
                    $sub->whereNull(TrsPinjaman::FIELD_TANGGAL_TRANSFER)
                        ->whereMonth(TrsPinjaman::FIELD_TANGGAL_APPROVAL, $filters['bulan']);
                });
            });
        }

        $transfers = $query->with('anggota')
            ->orderByRaw('COALESCE(' . TrsPinjaman::FIELD_TANGGAL_TRANSFER . ', ' . TrsPinjaman::FIELD_TANGGAL_APPROVAL . ') DESC')
            ->orderBy(TrsPinjaman::FIELD_NOMINAL_TRANSFER, 'desc')
            ->get();

        $transformedData = $transfers->map(function ($item) {
            return [
                'nomor_pinjaman' => $item->{TrsPinjaman::FIELD_NOMOR_PINJAMAN},
                'periode_pencairan' => $item->{TrsPinjaman::FIELD_PERIODE},
                'nik' => $item->{TrsPinjaman::FIELD_NIK},
                'nama' => $item->anggota->{MstAnggota::FIELD_NAMA_LENGKAP} ?? '-',
                'no_rekening' => $item->anggota->{MstAnggota::FIELD_NO_REKENING} ?? '-',
                'nama_pemilik_rekening' => $item->anggota->{MstAnggota::FIELD_NAMA_PEMILIK_REKENING} ?? '-',
                'nama_bank' => $item->anggota->{MstAnggota::FIELD_NAMA_BANK} ?? '-',
                'nominal_pinjaman' => $item->{TrsPinjaman::FIELD_NOMINAL_PINJAMAN},
                'nominal_transfer' => $item->{TrsPinjaman::FIELD_NOMINAL_TRANSFER},
                'tanggal_transfer' => $item->{TrsPinjaman::FIELD_TANGGAL_TRANSFER},
                'tanggal_transfer_formatted' => $item->{TrsPinjaman::FIELD_TANGGAL_TRANSFER} ? $item->{TrsPinjaman::FIELD_TANGGAL_TRANSFER}->format('d/m/Y') : '-',
                'bukti_transfer' => $item->{TrsPinjaman::FIELD_BUKTI_TRANSFER},
                'status' => $item->{TrsPinjaman::FIELD_STATUS},
                'user_create' => $item->{TrsPinjaman::FIELD_USER_CREATE},
                'created_at' => $item->{TrsPinjaman::FIELD_CREATED_AT},
                'created_at_formatted' => $item->{TrsPinjaman::FIELD_CREATED_AT} ? $item->{TrsPinjaman::FIELD_CREATED_AT}->format('d/m/Y H:i') : '-',
            ];
        })->toArray();

        $totalTransfer = $transfers->sum(TrsPinjaman::FIELD_NOMINAL_TRANSFER);
        $totalPinjaman = $transfers->sum(TrsPinjaman::FIELD_NOMINAL_PINJAMAN);

        $summary = [
            'total_records' => $transfers->count(),
            'total_transfer' => $totalTransfer,
            'total_pinjaman' => $totalPinjaman,
        ];

        return [
            'data' => $transformedData,
            'summary' => $summary,
            'filters' => array_filter($filters),
        ];
    }
}
