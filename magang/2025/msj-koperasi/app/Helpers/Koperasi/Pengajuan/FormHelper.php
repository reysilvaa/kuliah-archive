<?php

namespace App\Helpers\Koperasi\Pengajuan;

use App\Helpers\Koperasi\Constants\EnumValues;
use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Models\MstAnggota;
use App\Models\MstPeriode;

class FormHelper
{
    public static function getFormOptions()
    {
        return [
            'anggota_options' => MstAnggota::where(MstAnggota::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
                ->selectRaw("nik as value, concat(nik, ' - ', nama_lengkap) as name, alamat, 
                    DATE_FORMAT(tanggal_lahir, '%d %M %Y') as ttl,
                    departemen")
                ->orderBy(MstAnggota::FIELD_NAMA_LENGKAP)
                ->get(),
            'periode_options' => MstPeriode::where(MstPeriode::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
                ->selectRaw('periode_pencairan as value, periode_pencairan as name')
                ->orderBy(MstPeriode::FIELD_PERIODE_PENCAIRAN, 'asc')
                ->get(),
            'tenor_options' => EnumValues::get('tenor_options'),
            'jenis_options' => EnumValues::get('jenis_pengajuan_options'),
        ];
    }

    public static function getMemberByUsername($username)
    {
        return MstAnggota::with('user')
            ->whereHas('user', function ($query) use ($username) {
                $query->where('username', $username);
            })
            ->where(MstAnggota::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->first();
    }

    public static function getMemberOptions()
    {
        return MstAnggota::where(MstAnggota::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->selectRaw("nik as value, concat(nik, ' - ', nama_lengkap) as name")
            ->orderBy(MstAnggota::FIELD_NAMA_LENGKAP)
            ->get();
    }

    public static function getPeriodOptions()
    {
        return MstPeriode::where(MstPeriode::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->selectRaw('periode_pencairan as value, periode_pencairan as name')
            ->orderBy(MstPeriode::FIELD_PERIODE_PENCAIRAN, 'asc')
            ->get();
    }

    public static function getTenorOptions()
    {
        return EnumValues::get('tenor_options');
    }

    public static function getApplicationTypeOptions()
    {
        return EnumValues::get('jenis_pengajuan_options');
    }
}
