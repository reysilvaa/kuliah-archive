<?php

namespace App\Helpers\Koperasi\Report;

use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Models\TrsDebitKredit;
use Illuminate\Http\Request;

class DebitKreditReport
{
    public static function generate(Request $request): array
    {
        $filters = [
            'bulan' => $request->input('bulan'),
            'tahun' => $request->input('tahun'),
            'type' => $request->input('type'),
        ];

        $query = TrsDebitKredit::where(TrsDebitKredit::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE);

        if (! empty($filters['bulan']) && ! empty($filters['tahun'])) {
            $query->whereYear(TrsDebitKredit::FIELD_TANGGAL, $filters['tahun'])
                ->whereMonth(TrsDebitKredit::FIELD_TANGGAL, $filters['bulan']);
        } elseif (! empty($filters['tahun'])) {
            $query->whereYear(TrsDebitKredit::FIELD_TANGGAL, $filters['tahun']);
        } elseif (! empty($filters['bulan'])) {
            $query->whereMonth(TrsDebitKredit::FIELD_TANGGAL, $filters['bulan']);
        }

        if (! empty($filters['type'])) {
            $query->where(TrsDebitKredit::FIELD_TYPE, $filters['type']);
        }

        $debitKredit = $query->orderBy(TrsDebitKredit::FIELD_TANGGAL, 'desc')
            ->orderBy(TrsDebitKredit::FIELD_NOMINAL, 'desc')
            ->get();

        $transformedData = $debitKredit->map(function ($item) {
            return [
                'id_transaksi' => $item->{TrsDebitKredit::FIELD_ID_TRANSAKSI},
                'tanggal' => $item->{TrsDebitKredit::FIELD_TANGGAL},
                'tanggal_formatted' => $item->{TrsDebitKredit::FIELD_TANGGAL} ? $item->{TrsDebitKredit::FIELD_TANGGAL}->format('d/m/Y') : '-',
                'type' => $item->{TrsDebitKredit::FIELD_TYPE},
                'type_formatted' => ucfirst($item->{TrsDebitKredit::FIELD_TYPE}),
                'nominal' => $item->{TrsDebitKredit::FIELD_NOMINAL},
                'keterangan' => $item->{TrsDebitKredit::FIELD_KETERANGAN},
                'bukti_foto' => $item->{TrsDebitKredit::FIELD_BUKTI_FOTO},
                'user_create' => $item->{TrsDebitKredit::FIELD_USER_CREATE},
                'created_at' => $item->{TrsDebitKredit::FIELD_CREATED_AT},
                'created_at_formatted' => $item->{TrsDebitKredit::FIELD_CREATED_AT} ? $item->{TrsDebitKredit::FIELD_CREATED_AT}->format('d/m/Y H:i') : '-',
            ];
        })->toArray();

        $totalDebit = $debitKredit->where(TrsDebitKredit::FIELD_TYPE, 'debit')->sum(TrsDebitKredit::FIELD_NOMINAL);
        $totalKredit = $debitKredit->where(TrsDebitKredit::FIELD_TYPE, 'kredit')->sum(TrsDebitKredit::FIELD_NOMINAL);
        $saldo = $totalKredit - $totalDebit;

        $summary = [
            'total_records' => $debitKredit->count(),
            'total_debit' => $totalDebit,
            'total_kredit' => $totalKredit,
            'saldo' => $saldo,
            'count_debit' => $debitKredit->where(TrsDebitKredit::FIELD_TYPE, 'debit')->count(),
            'count_kredit' => $debitKredit->where(TrsDebitKredit::FIELD_TYPE, 'kredit')->count(),
        ];

        return [
            'data' => $transformedData,
            'summary' => $summary,
            'filters' => array_filter($filters),
        ];
    }
}
