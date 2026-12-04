<?php

namespace App\Helpers\Koperasi\Report;

use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Helpers\Koperasi\FormatsPeriode;
use App\Models\MstAnggota;
use App\Models\TrsPotongan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PotonganReport
{
    use FormatsPeriode;

    public static function generate(Request $request): array
    {
        $filters = [
            'bulan' => $request->input('bulan'),
            'tahun' => $request->input('tahun'),
            'jenis_potongan' => $request->input('jenis_potongan'),
        ];

        Log::info('Laporan Potongan Filters:', $filters);

        $query = TrsPotongan::where(TrsPotongan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE);

        if (! empty($filters['bulan']) && ! empty($filters['tahun'])) {
            $monthPadded = str_pad($filters['bulan'], 2, '0', STR_PAD_LEFT);
            $periodeMMYYYY = $monthPadded.$filters['tahun'];
            $periodeYYYYMM = $filters['tahun'].$monthPadded;

            $query->where(function ($q) use ($periodeMMYYYY, $periodeYYYYMM) {
                $q->where(TrsPotongan::FIELD_PERIODE, $periodeMMYYYY)
                    ->orWhere(TrsPotongan::FIELD_PERIODE, $periodeYYYYMM);
            });
        } elseif (! empty($filters['tahun'])) {
            $query->where(function ($q) use ($filters) {
                $q->where(TrsPotongan::FIELD_PERIODE, 'LIKE', '%'.$filters['tahun'])
                    ->orWhere(TrsPotongan::FIELD_PERIODE, 'LIKE', $filters['tahun'].'%');
            });
        } elseif (! empty($filters['bulan'])) {
            $monthPadded = str_pad($filters['bulan'], 2, '0', STR_PAD_LEFT);
            $query->where(function ($q) use ($monthPadded) {
                $q->where(TrsPotongan::FIELD_PERIODE, 'LIKE', $monthPadded.'%')
                    ->orWhere(TrsPotongan::FIELD_PERIODE, 'LIKE', '%'.$monthPadded);
            });
        }

        if (! empty($filters['jenis_potongan'])) {
            switch ($filters['jenis_potongan']) {
                case 'simpanan':
                    $query->where(TrsPotongan::FIELD_SIMPANAN, '>', 0);
                    break;
                case 'cicilan':
                    $query->where(TrsPotongan::FIELD_CICILAN_PINJAMAN, '>', 0);
                    break;
            }
        }

        $potongan = $query->with('anggota')
            ->orderBy(TrsPotongan::FIELD_PERIODE, 'desc')
            ->orderBy(TrsPotongan::FIELD_SIMPANAN, 'desc')
            ->get();

        $transformedData = $potongan->map(function ($item) use ($filters) {
            $originalSimpanan = $item->simpanan;
            $originalCicilan = $item->cicilan_pinjaman;

            switch ($filters['jenis_potongan'] ?? '') {
                case 'simpanan':
                    $displaySimpanan = $originalSimpanan;
                    $displayCicilan = 0;
                    $calculatedTotal = $displaySimpanan;
                    break;
                case 'cicilan':
                    $displaySimpanan = 0;
                    $displayCicilan = $originalCicilan;
                    $calculatedTotal = $displayCicilan;
                    break;
                default:
                    $displaySimpanan = $originalSimpanan;
                    $displayCicilan = $originalCicilan;
                    $calculatedTotal = $displaySimpanan + $displayCicilan;
                    break;
            }

            return [
                'periode' => $item->{TrsPotongan::FIELD_PERIODE},
                'periode_formatted' => self::formatPeriode($item->{TrsPotongan::FIELD_PERIODE}),
                'nik' => $item->{TrsPotongan::FIELD_NIK},
                'nama_lengkap' => $item->anggota->{MstAnggota::FIELD_NAMA_LENGKAP} ?? '-',
                'simpanan' => $displaySimpanan,
                'cicilan_pinjaman' => $displayCicilan,
                'total_potongan' => $calculatedTotal,
                'original_simpanan' => $originalSimpanan,
                'original_cicilan' => $originalCicilan,
                'filter_type' => $filters['jenis_potongan'] ?? 'all',
            ];
        })->toArray();

        $totalSimpananFiltered = collect($transformedData)->sum('simpanan');
        $totalCicilanFiltered = collect($transformedData)->sum('cicilan_pinjaman');
        $totalPotonganFiltered = collect($transformedData)->sum('total_potongan');

        $summary = [
            'total_records' => count($transformedData),
            'total_simpanan' => $totalSimpananFiltered,
            'total_cicilan' => $totalCicilanFiltered,
            'total_potongan' => $totalPotonganFiltered,
            'filter_applied' => $filters['jenis_potongan'] ?? 'all',
        ];

        Log::info('Summary with filter applied:', $summary);

        return [
            'data' => $transformedData,
            'summary' => $summary,
            'filters' => array_filter($filters),
        ];
    }
}
