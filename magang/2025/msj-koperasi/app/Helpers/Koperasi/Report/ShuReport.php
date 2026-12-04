<?php

namespace App\Helpers\Koperasi\Report;

use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Helpers\Koperasi\FormatsPeriode;
use App\Models\MstAnggota;
use App\Models\TrsShu;
use Illuminate\Http\Request;

class ShuReport
{
    use FormatsPeriode;

    public static function generate(Request $request): array
    {
        $filters = [
            'bulan' => $request->input('bulan'),
            'tahun' => $request->input('tahun'),
            'min_shu' => $request->input('min_shu'),
            'max_shu' => $request->input('max_shu'),
        ];

        $query = TrsShu::where(TrsShu::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE);

        // Handle different periode formats in database
        // Check if periode is stored as year-only (YYYY) or month-year (MMYYYY)
        if (! empty($filters['bulan']) && ! empty($filters['tahun'])) {
            // Try both formats: MMYYYY and YYYY (since data might be year-only)
            $monthYear = str_pad($filters['bulan'], 2, '0', STR_PAD_LEFT).$filters['tahun'];
            $yearOnly = $filters['tahun'];

            $query->where(function ($q) use ($monthYear, $yearOnly) {
                $q->where(TrsShu::FIELD_PERIODE, $monthYear)
                    ->orWhere(TrsShu::FIELD_PERIODE, $yearOnly);
            });
        } elseif (! empty($filters['tahun'])) {
            // For year-only filter, check exact match first, then LIKE
            $query->where(function ($q) use ($filters) {
                $q->where(TrsShu::FIELD_PERIODE, $filters['tahun'])
                    ->orWhere(TrsShu::FIELD_PERIODE, 'LIKE', '%'.$filters['tahun']);
            });
        } elseif (! empty($filters['bulan'])) {
            // For month-only filter, only search in MMYYYY format
            $monthPadded = str_pad($filters['bulan'], 2, '0', STR_PAD_LEFT);
            $query->where(TrsShu::FIELD_PERIODE, 'LIKE', $monthPadded.'%');
        }

        if (! empty($filters['min_shu'])) {
            $query->where(TrsShu::FIELD_TOTAL_SHU, '>=', $filters['min_shu']);
        }
        if (! empty($filters['max_shu'])) {
            $query->where(TrsShu::FIELD_TOTAL_SHU, '<=', $filters['max_shu']);
        }

        $shu = $query->with('anggota')
            ->orderBy(TrsShu::FIELD_PERIODE, 'desc')
            ->orderBy(TrsShu::FIELD_TOTAL_SHU, 'desc')
            ->get();

        $transformedData = $shu->map(function ($item) {
            return [
                'nik' => $item->{TrsShu::FIELD_NIK},
                'nama_lengkap' => $item->anggota->{MstAnggota::FIELD_NAMA_LENGKAP} ?? '-',
                'periode' => $item->{TrsShu::FIELD_PERIODE},
                'periode_formatted' => self::formatPeriode($item->{TrsShu::FIELD_PERIODE}),
                'simpanan_total' => $item->{TrsShu::FIELD_SIMPANAN_TOTAL},
                'bunga_total' => $item->{TrsShu::FIELD_BUNGA_TOTAL},
                'hasil_persen_simpanan' => $item->{TrsShu::FIELD_HASIL_PERSEN_SIMPANAN},
                'hasil_persen_bunga' => $item->{TrsShu::FIELD_HASIL_PERSEN_BUNGA},
                'total_shu' => $item->{TrsShu::FIELD_TOTAL_SHU},
                'created_at' => $item->{TrsShu::FIELD_CREATED_AT},
            ];
        })->toArray();

        $summary = [
            'total_records' => $shu->count(),
            'total_simpanan' => $shu->sum(TrsShu::FIELD_SIMPANAN_TOTAL),
            'total_bunga' => $shu->sum(TrsShu::FIELD_BUNGA_TOTAL),
            'total_shu' => $shu->sum(TrsShu::FIELD_TOTAL_SHU),
            'avg_shu' => $shu->count() > 0 ? $shu->avg(TrsShu::FIELD_TOTAL_SHU) : 0,
        ];

        return [
            'data' => $transformedData,
            'summary' => $summary,
            'filters' => array_filter($filters),
        ];
    }
}
