<?php

namespace App\Helpers\Koperasi\Anggota;

use App\Helpers\Koperasi\Constants\EnumValues;
use App\Models\TrsPotongan;

class SimpananHelper
{
    public static function determineSimpanan(?string $nik = null): array
    {
        if ($nik === null) {
            return [
                'amount' => EnumValues::get('simpanan_wajib'),
                'keterangan' => 'Simpanan Wajib',
                'should_skip' => false,
            ];
        }

        $hasPotonganHistory = TrsPotongan::where(TrsPotongan::FIELD_NIK, $nik)->exists();

        if (! $hasPotonganHistory) {
            return [
                'amount' => EnumValues::get('simpanan_pokok'),
                'keterangan' => 'Simpanan Pokok (Potongan pertama)',
                'should_skip' => false,
            ];
        }

        return [
            'amount' => EnumValues::get('simpanan_wajib'),
            'keterangan' => 'Simpanan Wajib',
            'should_skip' => false,
        ];
    }

    public static function generateKeterangan(int $cicilanAmount = 0, int $angsuranKe = 0): string
    {
        if ($cicilanAmount > 0 && $angsuranKe > 0) {
            return 'Simpanan Wajib + Cicilan Ke-'.$angsuranKe;
        }

        return 'Simpanan Wajib';
    }
}
