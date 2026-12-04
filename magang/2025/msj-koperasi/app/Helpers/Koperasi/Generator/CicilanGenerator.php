<?php

namespace App\Helpers\Koperasi\Generator;

use App\Helpers\Koperasi\Constants\EnumValues;
use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Helpers\Koperasi\PaketHelper;
use App\Helpers\Koperasi\ResponseHelper;
use App\Models\TrsCicilan;
use App\Models\TrsPinjaman;
use Carbon\Carbon;

class CicilanGenerator
{
    public static function calculate(
        int|float|null $jumlahPaket = null,
        ?float $nominalPinjaman = null,
        int|string $tenorBulan = 0,
        bool $withSchedule = false
    ): array {
        if ($jumlahPaket === null && $nominalPinjaman === null) {
            throw new \InvalidArgumentException('Either jumlahPaket or nominalPinjaman must be provided');
        }

        if ($jumlahPaket !== null && $nominalPinjaman !== null) {
            throw new \InvalidArgumentException('Cannot provide both jumlahPaket and nominalPinjaman');
        }

        $packageInfo = null;
        if ($jumlahPaket !== null) {
            $nominalPerPaket = EnumValues::get('nominal_per_paket');
            $totalPaket = PaketHelper::get();
            $nominalPinjaman = $jumlahPaket * $nominalPerPaket;

            $packageInfo = [
                'jumlah_paket' => $jumlahPaket,
                'nominal_per_paket' => $nominalPerPaket,
                'total_paket' => $totalPaket,
                'nominal_pinjaman' => $nominalPinjaman,
            ];
        }

        // Tenor harus berupa integer positif (jumlah bulan)
        $tenorBulan = (int) $tenorBulan;

        if ($tenorBulan <= 0) {
            throw new \InvalidArgumentException("Tenor pinjaman harus lebih dari 0 bulan, diterima: {$tenorBulan}");
        }

        $bungaPercent = EnumValues::get('bunga_per_bulan');
        $bungaRate = $bungaPercent / 100;

        $pokokPerBulan = ceil(($nominalPinjaman / $tenorBulan) / 100) * 100;

        $bungaPerBulan = $nominalPinjaman * $bungaRate;

        $result = [
            'pokok_per_bulan' => $pokokPerBulan,
            'bunga_per_bulan' => $bungaPerBulan,
            'total_angsuran' => $pokokPerBulan + $bungaPerBulan,
            'tenor_bulan' => $tenorBulan,
            'bunga_rate' => $bungaRate,
            'rumus_info' => [
                'pokok_per_bulan' => $pokokPerBulan,
                'bunga_rate' => $bungaPercent.'%',
                'bunga_per_bulan' => $bungaPerBulan,
                'formulas' => [
                    'pokok_formula' => 'P = Ceil((Jumlah Pinjaman / Tenor) / 100) × 100 (dibulatkan ke ratusan ke atas)',
                    'bunga_formula' => "B = Jumlah Pinjaman × {$bungaPercent}% (flat)",
                    'angsuran_normal' => 'Ai = P + B (untuk i = 1...(n-1))',
                    'angsuran_terakhir' => 'An = (Jumlah Pinjaman - (P × (n-1))) + B',
                ],
            ],
        ];

        if ($packageInfo !== null) {
            $result['package_info'] = $packageInfo;
        }

        if ($withSchedule) {
            $jadwal = [];
            $totalPokok = 0;
            $totalBunga = 0;
            $grandTotal = 0;

            for ($i = 1; $i <= $tenorBulan; $i++) {
                $isTerakhir = $i === $tenorBulan;

                if ($isTerakhir) {
                    $nominalPokok = $nominalPinjaman - ($pokokPerBulan * ($tenorBulan - 1));
                } else {
                    $nominalPokok = $pokokPerBulan;
                }

                $totalAngsuran = $nominalPokok + $bungaPerBulan;

                $jadwal[] = [
                    'bulan_ke' => $i,
                    'nominal_pokok' => $nominalPokok,
                    'nominal_bunga' => $bungaPerBulan,
                    'total_angsuran' => $totalAngsuran,
                ];

                $totalPokok += $nominalPokok;
                $totalBunga += $bungaPerBulan;
                $grandTotal += $totalAngsuran;
            }

            $result['jadwal_cicilan'] = $jadwal;
            $result['total_pokok'] = $totalPokok;
            $result['total_bunga'] = $totalBunga;
            $result['grand_total'] = $grandTotal;
        } else {
            $result['total_pokok'] = $nominalPinjaman;
            $result['total_bunga'] = $bungaPerBulan * $tenorBulan;
            $result['grand_total'] = $nominalPinjaman + ($bungaPerBulan * $tenorBulan);
        }

        return $result;
    }

    public static function generate(string $nomorPinjaman, string $nik, string $username): array
    {
        try {
            if (TrsCicilan::where(TrsCicilan::FIELD_NOMOR_PINJAMAN, $nomorPinjaman)->exists()) {
                return ResponseHelper::response(false, 'Jadwal cicilan sudah ada untuk pinjaman ini');
            }

            $pinjaman = TrsPinjaman::where(TrsPinjaman::FIELD_NOMOR_PINJAMAN, $nomorPinjaman)->first();
            if (! $pinjaman) {
                return ResponseHelper::response(false, 'Data pinjaman tidak ditemukan');
            }

            $schedule = self::calculate(
                null,
                $pinjaman->{TrsPinjaman::FIELD_NOMINAL_PINJAMAN},
                (int) $pinjaman->{TrsPinjaman::FIELD_TENOR_PINJAMAN},
                true
            );

            if (! isset($schedule['jadwal_cicilan']) || empty($schedule['jadwal_cicilan'])) {
                return ResponseHelper::response(false, 'Gagal menghitung jadwal cicilan');
            }

            $periodePencairan = $pinjaman->{TrsPinjaman::FIELD_PERIODE};
            $bulan = substr($periodePencairan, 0, 2);
            $tahun = substr($periodePencairan, 2, 4);
            $basePeriode = Carbon::createFromDate($tahun, $bulan, 1);

            $cicilanData = [];
            foreach ($schedule['jadwal_cicilan'] as $jadwal) {
                $bulanKe = $jadwal['bulan_ke'];
                $tanggalJatuhTempo = $basePeriode->copy()->addMonths($bulanKe - 1);
                $periode = $tanggalJatuhTempo->format('mY');

                $cicilanData[] = [
                    TrsCicilan::FIELD_NOMOR_PINJAMAN => $nomorPinjaman,
                    TrsCicilan::FIELD_NIK => $nik,
                    TrsCicilan::FIELD_PERIODE => $periode,
                    TrsCicilan::FIELD_ANGSURAN_KE => $bulanKe,
                    TrsCicilan::FIELD_NOMINAL_POKOK => $jadwal['nominal_pokok'],
                    TrsCicilan::FIELD_BUNGA_RP => $jadwal['nominal_bunga'],
                    TrsCicilan::FIELD_TOTAL_ANGSURAN => $jadwal['total_angsuran'],
                    TrsCicilan::FIELD_ISBAYAR => KoperasiConstants::VALUE_UNPAID,
                    TrsCicilan::FIELD_ISACTIVE => KoperasiConstants::VALUE_ACTIVE,
                    TrsCicilan::FIELD_CREATED_AT => now(),
                    TrsCicilan::FIELD_UPDATED_AT => now(),
                    TrsCicilan::FIELD_USER_CREATE => $username,
                    TrsCicilan::FIELD_USER_UPDATE => $username,
                ];
            }

            TrsCicilan::insert($cicilanData);

            return ResponseHelper::response(
                true,
                'Jadwal cicilan berhasil dibuat dan disimpan',
                ['total_cicilan' => count($cicilanData)]
            );
        } catch (\Exception $e) {
            return ResponseHelper::response(false, 'Error generate cicilan: '.$e->getMessage());
        }
    }
}
