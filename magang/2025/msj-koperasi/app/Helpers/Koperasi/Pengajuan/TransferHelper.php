<?php

namespace App\Helpers\Koperasi\Pengajuan;

use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Models\TrsCicilan;
use App\Models\TrsPinjaman;
use Illuminate\Support\Facades\Storage;

class TransferHelper
{
    public static function payOffInstallments(string $newLoanNumber, string $nik, string $username): array
    {
        $oldLoan = PinjamanRepositories::getActiveLoan($nik, $newLoanNumber);

        if (! $oldLoan) {
            return [
                'success' => true,
                'message' => 'No active old loan found',
                'updated_count' => 0,
            ];
        }

        $unpaidInstallments = PinjamanRepositories::getUnpaidCicilan(
            $oldLoan->{TrsPinjaman::FIELD_NOMOR_PINJAMAN},
            $nik
        );

        if ($unpaidInstallments->isEmpty()) {
            return [
                'success' => true,
                'message' => 'All installments already paid for old loan',
                'updated_count' => 0,
                'old_loan_number' => $oldLoan->{TrsPinjaman::FIELD_NOMOR_PINJAMAN},
            ];
        }

        $updatedCount = self::markAsPaid($unpaidInstallments, $username);

        return [
            'success' => true,
            'message' => "Auto-paid {$updatedCount} installments for top-up (complete loan settlement)",
            'updated_count' => $updatedCount,
            'old_loan_number' => $oldLoan->{TrsPinjaman::FIELD_NOMOR_PINJAMAN},
        ];
    }

    public static function confirmTransfer(TrsPinjaman $pengajuan, array $data, string $username): array
    {
        if (! ValidationHelper::canBeTransferred($pengajuan)) {
            throw new \Exception('Pengajuan tidak dapat ditransfer');
        }

        $path = self::uploadBukti($pengajuan, $data);

        self::updateLoanData($pengajuan, $data, $path, $username);

        $topUpResult = null;
        if (ValidationHelper::isTopUp($pengajuan)) {
            $topUpResult = self::payOffInstallments(
                $pengajuan->{TrsPinjaman::FIELD_NOMOR_PINJAMAN},
                $pengajuan->{TrsPinjaman::FIELD_NIK},
                $username
            );
        }

        return [
            'success' => true,
            'message' => 'Transfer berhasil dikonfirmasi',
            'top_up_result' => $topUpResult,
        ];
    }

    private static function markAsPaid($installments, string $username): int
    {
        $updatedCount = 0;
        $now = now();

        foreach ($installments as $installment) {
            $updateResult = TrsCicilan::where(TrsCicilan::FIELD_NOMOR_PINJAMAN, $installment->{TrsCicilan::FIELD_NOMOR_PINJAMAN})
                ->where(TrsCicilan::FIELD_NIK, $installment->{TrsCicilan::FIELD_NIK})
                ->where(TrsCicilan::FIELD_PERIODE, $installment->{TrsCicilan::FIELD_PERIODE})
                ->where(TrsCicilan::FIELD_ANGSURAN_KE, $installment->{TrsCicilan::FIELD_ANGSURAN_KE})
                ->update([
                    TrsCicilan::FIELD_ISBAYAR => KoperasiConstants::VALUE_PAID,
                    TrsCicilan::FIELD_USER_UPDATE => $username,
                    TrsCicilan::FIELD_UPDATED_AT => $now,
                ]);

            if ($updateResult > 0) {
                $updatedCount++;
            }
        }

        return $updatedCount;
    }

    private static function uploadBukti(TrsPinjaman $pengajuan, array $data): ?string
    {
        if (! isset($data['bukti_transfer']) || ! $data['bukti_transfer'] instanceof \Illuminate\Http\UploadedFile) {
            return null;
        }

        $file = $data['bukti_transfer'];
        $filename = 'transfer_'.$pengajuan->{TrsPinjaman::FIELD_NOMOR_PINJAMAN}.'_'.time().'.'.$file->getClientOriginalExtension();

        $directory = KoperasiConstants::UPLOAD_DIR_TRANSFER;
        if (! Storage::disk('public')->exists($directory)) {
            Storage::disk('public')->makeDirectory($directory);
        }

        return $file->storeAs($directory, $filename, 'public');
    }

    private static function updateLoanData(TrsPinjaman $pengajuan, array $data, ?string $path, string $username): void
    {
        $updateData = [
            TrsPinjaman::FIELD_STATUS => KoperasiConstants::STATUS_TRANSFERRED,
            TrsPinjaman::FIELD_NOMINAL_TRANSFER => $data['nominal_transfer'],
            TrsPinjaman::FIELD_BUKTI_TRANSFER => $path,
            TrsPinjaman::FIELD_TANGGAL_TRANSFER => now(),
            TrsPinjaman::FIELD_USER_UPDATE => $username,
            TrsPinjaman::FIELD_UPDATED_AT => now(),
        ];

        $updated = $pengajuan->update($updateData);

        if (! $updated) {
            throw new \Exception('Gagal mengupdate data transfer');
        }
    }

    public static function reuploadBuktiTransfer(TrsPinjaman $pengajuan, array $data, string $username): array
    {
        if (empty($pengajuan->{TrsPinjaman::FIELD_BUKTI_TRANSFER})) {
            throw new \Exception('Bukti transfer belum pernah diupload sebelumnya');
        }

        if (!empty($pengajuan->{TrsPinjaman::FIELD_KESALAHAN_BUKTI_TRANSFER})) {
            throw new \Exception('Upload ulang bukti transfer hanya dapat dilakukan 1 kali. Bukti sudah pernah diupload ulang sebelumnya.');
        }

        if (!isset($data['kesalahan_bukti_transfer']) || !$data['kesalahan_bukti_transfer'] instanceof \Illuminate\Http\UploadedFile) {
            throw new \Exception('File bukti transfer baru harus diupload');
        }

        $file = $data['kesalahan_bukti_transfer'];
        $filename = 'reupload_transfer_' . $pengajuan->{TrsPinjaman::FIELD_NOMOR_PINJAMAN} . '_' . time() . '.' . $file->getClientOriginalExtension();

        $directory = KoperasiConstants::UPLOAD_DIR_TRANSFER;
        if (!Storage::disk('public')->exists($directory)) {
            Storage::disk('public')->makeDirectory($directory);
        }

        $path = $file->storeAs($directory, $filename, 'public');

        $updateData = [
            TrsPinjaman::FIELD_KESALAHAN_BUKTI_TRANSFER => $path,
            TrsPinjaman::FIELD_TANGGAL_SALAH_TRANSFER => now(),
            TrsPinjaman::FIELD_USER_UPDATE => $username,
            TrsPinjaman::FIELD_UPDATED_AT => now(),
        ];

        $updated = $pengajuan->update($updateData);

        if (!$updated) {
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
            throw new \Exception('Gagal menyimpan data upload ulang bukti transfer');
        }

        return [
            'success' => true,
            'message' => 'Bukti transfer berhasil diupload ulang',
            'file_path' => $path,
            'uploaded_at' => now()->format('d-m-Y H:i:s'),
        ];
    }
}
