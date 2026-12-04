<?php

namespace App\Helpers\Koperasi\Anggota;

use App\Rules\MemberEligibilityRule;
use Illuminate\Support\Facades\Validator;

class AnggotaEligibilityHelper
{
    public static function checkEligibility($nik, ?string $periode = null): array
    {
        if (empty($nik)) {
            return [
                'eligible' => false,
                'message' => 'NIK anggota harus diisi',
            ];
        }

        $validator = Validator::make(
            ['nik' => $nik],
            ['nik' => [new MemberEligibilityRule($periode)]]
        );

        if ($validator->fails()) {
            return [
                'eligible' => false,
                'message' => $validator->errors()->first('nik'),
            ];
        }

        return [
            'eligible' => true,
            'message' => 'Anggota memenuhi syarat untuk mengajukan pinjaman',
        ];
    }
}
