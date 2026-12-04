<?php

namespace App\Helpers\Koperasi\Generator;

use App\Helpers\Koperasi\Anggota\SimpananHelper;
use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Helpers\Koperasi\Potongan\PotonganHelper;
use App\Helpers\Koperasi\ValidationHelper;
use App\Models\MstAnggota;
use App\Models\MstPeriode;
use App\Models\TrsCicilan;
use App\Models\TrsPotongan;

class PotonganGenerator
{
    public static function generate(string $periode, string $username = 'system')
    {
        $validation = ValidationHelper::validateCustom([
            'periode' => 'required|string|size:6|regex:/^\d{6}$/',
            'username' => 'required|string|max:255',
        ], [], ['periode' => $periode, 'username' => $username]);

        if (! $validation['success']) {
            $errors = $validation['errors']->first();
            throw new \InvalidArgumentException("Parameter validation failed: {$errors}");
        }

        $masterPeriode = MstPeriode::where(MstPeriode::FIELD_PERIODE_PENCAIRAN, $periode)->first();
        if (! $masterPeriode) {
            throw new \Exception("Master periode {$periode} belum dibuat. Silakan buat master periode terlebih dahulu di menu Master Periode.");
        }

        $activeMembers = MstAnggota::where(MstAnggota::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)->get();
        $generatedCount = 0;
        $skippedCount = 0;
        $alreadyPaidViaPelunasanCount = 0;
        $totalApplicationsInPeriod = 0;

        $applicationsInPeriod = TrsCicilan::where(TrsCicilan::FIELD_PERIODE, $periode)
            ->where(TrsCicilan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->distinct()
            ->pluck(TrsCicilan::FIELD_NIK);

        $totalApplicationsInPeriod = $applicationsInPeriod->count();

        foreach ($activeMembers as $member) {
            try {
                $existing = TrsPotongan::where(TrsPotongan::FIELD_PERIODE, $periode)
                    ->where(TrsPotongan::FIELD_NIK, $member->nik)
                    ->exists();

                if ($existing) {
                    $skippedCount++;

                    continue;
                }

                $simpananData = SimpananHelper::determineSimpanan($member->nik);

                $cicilanStatus = PotonganHelper::checkUnpaidCicilanStatus($member->nik, $periode);

                $totalData = PotonganHelper::calculateTotalWithUnpaidCicilan(
                    $simpananData['amount'],
                    $simpananData['keterangan'],
                    $cicilanStatus
                );

                PotonganHelper::create([
                    'periode' => $periode,
                    'nik' => $member->nik,
                    'simpanan' => $simpananData['amount'],
                    'cicilan_pinjaman' => $totalData['cicilan_amount'],
                    'angsuran_ke' => $totalData['angsuran_ke'],
                    'total_potongan' => $totalData['total'],
                    'keterangan' => $totalData['keterangan'],
                ], $username);

                $generatedCount++;

                if ($cicilanStatus['paid_via_pelunasan']) {
                    $alreadyPaidViaPelunasanCount++;
                }
            } catch (\Exception $e) {
                $skippedCount++;

                continue;
            }
        }

        return [
            'generated' => $generatedCount,
            'skipped' => $skippedCount,
            'already_paid_via_pelunasan' => $alreadyPaidViaPelunasanCount,
            'total_applications' => $totalApplicationsInPeriod,
        ];
    }

    public static function regenerate(string $periode, string $username = 'system'): array
    {
        $validation = ValidationHelper::validateCustom([
            'periode' => 'required|string|size:6|regex:/^\d{6}$/',
            'username' => 'required|string|max:255',
        ], [], ['periode' => $periode, 'username' => $username]);

        if (! $validation['success']) {
            $errors = $validation['errors']->first();
            throw new \InvalidArgumentException("Parameter validation failed: {$errors}");
        }
        TrsPotongan::where(TrsPotongan::FIELD_PERIODE, $periode)->delete();

        TrsCicilan::where(TrsCicilan::FIELD_PERIODE, $periode)
            ->where(TrsCicilan::FIELD_ISBAYAR, KoperasiConstants::VALUE_UNPAID)
            ->update([
                TrsCicilan::FIELD_ISBAYAR => KoperasiConstants::VALUE_PAID,
                TrsCicilan::FIELD_USER_UPDATE => $username,
            ]);

        return self::generate($periode, $username);
    }
}
