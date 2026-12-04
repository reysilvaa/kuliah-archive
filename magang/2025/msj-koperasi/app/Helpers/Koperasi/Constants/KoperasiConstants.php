<?php

namespace App\Helpers\Koperasi\Constants;

use App\Models\TrsPinjaman;

class KoperasiConstants
{
    public static function isTransferred($pinjaman): bool
    {
        return ! is_null($pinjaman->{TrsPinjaman::FIELD_BUKTI_TRANSFER}) &&
            ! is_null($pinjaman->{TrsPinjaman::FIELD_TANGGAL_TRANSFER});
    }

    public const PACKAGE_OP_SET = 'set';

    public const PACKAGE_OP_REDUCE = 'reduce';

    public const PACKAGE_OP_INCREASE = 'increase';

    public const ROLE_ANGGOTA = 'anggot';

    public const ROLE_KETUA_ADMIN = 'kadmin';

    public const ROLE_ADMIN_KREDIT = 'akredt';

    public const ROLE_KETUA_UMUM = 'ketuum';

    public const ROLE_ADMIN_TRANSFER = 'atrans';

    public const ADMIN_ROLES = [
        self::ROLE_KETUA_ADMIN => ['level' => 1, 'description' => 'Ketua Admin'],
        self::ROLE_ADMIN_KREDIT => ['level' => 2, 'description' => 'Admin Kredit'],
        self::ROLE_KETUA_UMUM => ['level' => 3, 'description' => 'Ketua Umum'],
        self::ROLE_ADMIN_TRANSFER => ['level' => 4, 'description' => 'Admin Transfer'],
    ];

    public static function getWorkflowSteps(): array
    {
        $steps = [0 => ['level' => 0, 'role' => self::ROLE_ANGGOTA, 'description' => 'Pengajuan Dibuat']];

        foreach (self::ADMIN_ROLES as $role => $data) {
            if ($data['level'] <= 3) {
                $steps[$data['level']] = [
                    'level' => $data['level'],
                    'role' => $role,
                    'description' => $data['description'],
                ];
            }
        }

        return $steps;
    }

    public const STATUS_PENDING = '0';

    public const STATUS_REJECTED = '-1';

    public const STATUS_APPROVED_ADMIN_1 = '1';

    public const STATUS_APPROVED_ADMIN_2 = '2';

    public const STATUS_APPROVED_KETUA_UMUM = '3';

    public const STATUS_TRANSFERRED = '4';

    public const STATUS_FINISHED = '5';

    public const JENIS_PENGAJUAN_BARU = 'baru';

    public const JENIS_PENGAJUAN_TOP_UP = 'top_up';

    public const TRANSACTION_TYPE_DEBIT = 'debit';

    public const TRANSACTION_TYPE_KREDIT = 'kredit';

    public const ENUM = 'KOP';

    public const ENUM_PAKET = self::ENUM.'_paket';

    public const ENUM_NOMINAL_PER_PAKET = self::ENUM.'_nominal_per_paket';

    public const ENUM_BUNGA_PER_BULAN = self::ENUM.'_bunga_per_bulan';

    public const ENUM_TENOR = self::ENUM.'_tenor';

    public const ENUM_JENIS_PENGAJUAN = self::ENUM.'_jenis_pengajuan';

    public const ENUM_SIMPANAN = self::ENUM.'_simpanan';

    public const ENUM_MAX_TOPUP_CICILAN = self::ENUM.'_max_topup_cicilan';

    public const ENUM_MAX_TOPUP_CICILAN_ADMIN = self::ENUM.'_max_topup_cicilan_adm';

    public const ENUM_SHU_SIMPANAN = self::ENUM.'_shuprs';

    public const ENUM_SHU_BUNGA = self::ENUM.'_shuprs_bunga';

    public const ENUM_FINAL_APPROVAL_LEVEL = self::ENUM.'_final_approval_level';

    public const ENUM_MAX_PAKET_ANGGOTA = self::ENUM.'_max_paket_anggota';

    public const UPLOAD_DIR = 'uploads';

    public const UPLOAD_DIR_ANGGOTA = self::UPLOAD_DIR.'/anggota';

    public const UPLOAD_DIR_DEBITKREDIT = self::UPLOAD_DIR.'/debitkredit';

    public const UPLOAD_DIR_PELUNASAN = self::UPLOAD_DIR.'/pelunasan';

    public const UPLOAD_DIR_TRANSFER = self::UPLOAD_DIR.'/transfer';

    public const UPLOAD_DIR_PDF_REKENING_KORAN = self::UPLOAD_DIR.'/debitkredit/pdf_rekening_koran';

    public const UPLOAD_DIR_DEBITKREDIT_GAMBAR = self::UPLOAD_DIR.'/debitkredit/gambar';

    public const DEFAULT_IMAGE = self::UPLOAD_DIR.'/noimage.png';

    public const VALUE_ACTIVE = '1';

    public const VALUE_INACTIVE = '0';

    public const VALUE_PAID = '1';

    public const VALUE_UNPAID = '0';
}
