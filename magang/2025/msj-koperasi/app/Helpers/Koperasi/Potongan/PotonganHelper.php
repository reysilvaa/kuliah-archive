<?php

namespace App\Helpers\Koperasi\Potongan;

use App\Helpers\Koperasi\Anggota\SimpananHelper;
use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Helpers\Koperasi\ValidationHelper;
use App\Models\TrsCicilan;
use App\Models\TrsPelunasan;
use App\Models\TrsPinjaman;
use App\Models\TrsPotongan;
use Illuminate\Support\Facades\Log;

class PotonganHelper
{
    public static function markCicilanAsPaid(TrsCicilan $cicilan, string $username): bool
    {
        return $cicilan->update([
            TrsCicilan::FIELD_ISBAYAR => KoperasiConstants::VALUE_PAID,
            TrsCicilan::FIELD_USER_UPDATE => $username,
        ]);
    }

    public static function checkUnpaidCicilanStatus(string $nik, string $periode): array
    {
        $unpaidCicilan = TrsCicilan::where(TrsCicilan::FIELD_NIK, $nik)
            ->where(TrsCicilan::FIELD_PERIODE, $periode)
            ->where(TrsCicilan::FIELD_ISBAYAR, KoperasiConstants::VALUE_UNPAID)
            ->where(TrsCicilan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->first();

        if (! $unpaidCicilan) {
            return [
                'has_unpaid_cicilan' => false,
                'paid_via_pelunasan' => false,
                'is_dicairkan' => true,
                'cicilan_data' => null,
            ];
        }

        $pinjaman = TrsPinjaman::where(TrsPinjaman::FIELD_NOMOR_PINJAMAN, $unpaidCicilan->{TrsCicilan::FIELD_NOMOR_PINJAMAN})
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->first();

        $isDisbursed = $pinjaman && in_array($pinjaman->{TrsPinjaman::FIELD_STATUS}, [
            KoperasiConstants::STATUS_TRANSFERRED,
            KoperasiConstants::STATUS_FINISHED,
        ]);

        if (! $isDisbursed) {
            return [
                'has_unpaid_cicilan' => true,
                'paid_via_pelunasan' => false,
                'is_dicairkan' => false,
                'cicilan_data' => $unpaidCicilan,
            ];
        }

        $paidViaPelunasan = TrsPelunasan::where(TrsPelunasan::FIELD_NIK, $nik)
            ->where(TrsPelunasan::FIELD_NOMOR_PINJAMAN, $unpaidCicilan->{TrsCicilan::FIELD_NOMOR_PINJAMAN})
            ->where(TrsPelunasan::FIELD_STS, KoperasiConstants::STATUS_APPROVED_ADMIN_1)
            ->where(TrsPelunasan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->exists();

        return [
            'has_unpaid_cicilan' => true,
            'paid_via_pelunasan' => $paidViaPelunasan,
            'is_dicairkan' => $isDisbursed,
            'cicilan_data' => $unpaidCicilan,
        ];
    }

    public static function calculateTotalWithUnpaidCicilan(int $simpananAmount, string $keterangan, array $cicilanStatus): array
    {
        // Jika tidak ada cicilan yang belum bayar, return simpanan saja
        if (! $cicilanStatus['has_unpaid_cicilan']) {
            return [
                'total' => $simpananAmount,
                'keterangan' => SimpananHelper::generateKeterangan(0, 0),
                'cicilan_amount' => 0,
                'angsuran_ke' => 0,
            ];
        }

        $cicilan = $cicilanStatus['cicilan_data'];
        $cicilanAmount = 0;
        $angsuranKe = $cicilan->{TrsCicilan::FIELD_ANGSURAN_KE};

        // Jika sudah lunas via pelunasan, tidak perlu potong cicilan
        if ($cicilanStatus['paid_via_pelunasan']) {
            $angsuranKe = 0;
            $cicilanAmount = 0;
        } else {
            // Potong cicilan meskipun belum ditransfer (karena cicilan sudah ter-generate)
            $cicilanAmount = $cicilan->{TrsCicilan::FIELD_TOTAL_ANGSURAN};
        }

        return [
            'total' => $simpananAmount + $cicilanAmount,
            'keterangan' => SimpananHelper::generateKeterangan($cicilanAmount, $angsuranKe),
            'cicilan_amount' => $cicilanAmount,
            'angsuran_ke' => $angsuranKe,
        ];
    }

    public static function create(array $data, string $username = 'system'): TrsPotongan
    {
        $validation = ValidationHelper::validateCustom([
            'periode' => 'required',
            'nik' => 'required',
            'simpanan' => 'nullable|numeric|min:0',
            'cicilan_pinjaman' => 'nullable|numeric|min:0',
            'angsuran_ke' => 'nullable|integer|min:0',
            'total_potongan' => 'nullable|numeric|min:0',
            'keterangan' => 'nullable|string',
        ], [], $data);

        if (! $validation['success']) {
            $errors = $validation['errors']->first();
            throw new \InvalidArgumentException("Validation failed: {$errors}");
        }

        $validatedData = $validation['data'];

        $potongan = TrsPotongan::create([
            TrsPotongan::FIELD_PERIODE => $validatedData['periode'],
            TrsPotongan::FIELD_NIK => $validatedData['nik'],
            TrsPotongan::FIELD_SIMPANAN => $validatedData['simpanan'] ?? 0,
            TrsPotongan::FIELD_CICILAN_PINJAMAN => $validatedData['cicilan_pinjaman'] ?? 0,
            TrsPotongan::FIELD_ANGSURAN_KE => $validatedData['angsuran_ke'] ?? 0,
            TrsPotongan::FIELD_TOTAL_POTONGAN => $validatedData['total_potongan'] ?? (($validatedData['simpanan'] ?? 0) + ($validatedData['cicilan_pinjaman'] ?? 0)),
            TrsPotongan::FIELD_KETERANGAN => $validatedData['keterangan'] ?? '',
            TrsPotongan::FIELD_ISACTIVE => KoperasiConstants::VALUE_ACTIVE,
            TrsPotongan::FIELD_CREATED_AT => now(),
            TrsPotongan::FIELD_UPDATED_AT => now(),
            TrsPotongan::FIELD_USER_CREATE => $username,
            TrsPotongan::FIELD_USER_UPDATE => $username,
        ]);

        if (isset($validatedData['cicilan_pinjaman']) && $validatedData['cicilan_pinjaman'] > 0 && isset($validatedData['periode']) && isset($validatedData['nik'])) {
            $cicilan = TrsCicilan::where(TrsCicilan::FIELD_NIK, $validatedData['nik'])
                ->where(TrsCicilan::FIELD_PERIODE, $validatedData['periode'])
                ->where(TrsCicilan::FIELD_ISBAYAR, KoperasiConstants::VALUE_UNPAID)
                ->where(TrsCicilan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
                ->first();

            if ($cicilan) {
                self::markCicilanAsPaid($cicilan, $username);

                // Trigger: Cek apakah ini cicilan akhir (6, 10, 12)
                self::checkAndUpdateLoanStatusIfFinalInstallment($cicilan, $username);
            }
        }

        return $potongan;
    }

    /**
     * Cek dan update status pinjaman jika cicilan akhir (6, 10, 12) dan semua cicilan sudah lunas
     */
    private static function checkAndUpdateLoanStatusIfFinalInstallment(TrsCicilan $cicilan, string $username): void
    {
        // Ambil data pinjaman
        $pinjaman = TrsPinjaman::where(TrsPinjaman::FIELD_NOMOR_PINJAMAN, $cicilan->{TrsCicilan::FIELD_NOMOR_PINJAMAN})
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->first();

        if (! $pinjaman) {
            return;
        }

        // Extract tenor dari string "6 bulan" -> 6
        $tenorBulan = (int) filter_var($pinjaman->{TrsPinjaman::FIELD_TENOR_PINJAMAN}, FILTER_SANITIZE_NUMBER_INT);

        // Cek apakah ini cicilan akhir (6, 10, atau 12)
        $angsuranKe = $cicilan->{TrsCicilan::FIELD_ANGSURAN_KE};

        if (! in_array($tenorBulan, [6, 10, 12]) || $angsuranKe !== $tenorBulan) {
            return;
        }

        // Verifikasi bahwa SEMUA cicilan sudah lunas sebelum update status
        $unpaidCicilan = TrsCicilan::where(TrsCicilan::FIELD_NOMOR_PINJAMAN, $pinjaman->{TrsPinjaman::FIELD_NOMOR_PINJAMAN})
            ->where(TrsCicilan::FIELD_NIK, $cicilan->{TrsCicilan::FIELD_NIK})
            ->where(TrsCicilan::FIELD_ISBAYAR, KoperasiConstants::VALUE_UNPAID)
            ->where(TrsCicilan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->exists();

        if ($unpaidCicilan) {
            // Masih ada cicilan yang belum lunas, jangan update status
            Log::warning('Cannot update loan status to FINISHED: unpaid installments still exist', [
                'nomor_pinjaman' => $pinjaman->{TrsPinjaman::FIELD_NOMOR_PINJAMAN},
                'nik' => $cicilan->{TrsCicilan::FIELD_NIK},
                'final_installment' => $angsuranKe,
                'tenor' => $tenorBulan,
            ]);

            return;
        }

        // Semua cicilan sudah lunas, update status pinjaman menjadi '5' (FINISHED)
        $pinjaman->update([
            TrsPinjaman::FIELD_STATUS => KoperasiConstants::STATUS_FINISHED,
            TrsPinjaman::FIELD_USER_UPDATE => $username,
        ]);

        // Log untuk audit trail
        Log::info('Loan status updated to FINISHED', [
            'nomor_pinjaman' => $pinjaman->{TrsPinjaman::FIELD_NOMOR_PINJAMAN},
            'nik' => $cicilan->{TrsCicilan::FIELD_NIK},
            'final_installment' => $angsuranKe,
            'tenor' => $tenorBulan,
            'triggered_by' => $username,
            'triggered_at' => now()->toDateTimeString(),
        ]);
    }
}
