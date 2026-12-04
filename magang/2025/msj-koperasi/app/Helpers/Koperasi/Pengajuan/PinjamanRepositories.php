<?php

namespace App\Helpers\Koperasi\Pengajuan;

use App\Helpers\Koperasi\Anggota\AnggotaEligibilityHelper;
use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Helpers\Koperasi\Generator\CicilanGenerator;
use App\Models\TrsCicilan;
use App\Models\TrsPinjaman;
use App\Rules\TopUpEligibilityRule;

class PinjamanRepositories
{
    // CRUD Operations
    public static function create($data, $username = 'system', $userRole = null)
    {
        if ($userRole && ! in_array($userRole, array_keys(KoperasiConstants::ADMIN_ROLES))) {
            $member = FormHelper::getMemberByUsername($username);
            if (! $member) {
                throw new \Exception('Data anggota tidak ditemukan untuk user ini. Silakan hubungi administrator.');
            }
            $data['nik'] = $member->nik;
        }

        $eligibilityCheck = AnggotaEligibilityHelper::checkEligibility(
            $data['nik'] ?? null,
            $data['periode_pencairan'] ?? null
        );

        if (! $eligibilityCheck['eligible']) {
            throw new \Exception($eligibilityCheck['message']);
        }

        $packageAmount = (int) $data['jumlah_paket_dipilih'];
        $tenorBulan = (int) $data['tenor_pinjaman'];

        $loanData = CicilanGenerator::calculate(
            $packageAmount,
            null,
            $tenorBulan
        );

        $loanNumber = $data[TrsPinjaman::FIELD_NOMOR_PINJAMAN];

        $insertData = [
            TrsPinjaman::FIELD_NOMOR_PINJAMAN => $loanNumber,
            TrsPinjaman::FIELD_NIK => $data['nik'],
            TrsPinjaman::FIELD_PERIODE => $data['periode_pencairan'],
            TrsPinjaman::FIELD_JUMLAH_PAKET_DIPILIH => $data['jumlah_paket_dipilih'],
            TrsPinjaman::FIELD_TENOR_PINJAMAN => $data['tenor_pinjaman'],
            TrsPinjaman::FIELD_JENIS_PENGAJUAN => $data['jenis_pengajuan'],
            TrsPinjaman::FIELD_TUJUAN_PINJAMAN => $data['tujuan_pinjaman'] ?? '',
            TrsPinjaman::FIELD_NOMINAL_PINJAMAN => $loanData['package_info']['nominal_pinjaman'],
            TrsPinjaman::FIELD_BUNGA_PINJAMAN => $loanData['total_bunga'],
            TrsPinjaman::FIELD_TOTAL_PINJAMAN => $loanData['grand_total'],
            TrsPinjaman::FIELD_NOMINAL_TRANSFER => $data['nominal_transfer'] ?? $loanData['package_info']['nominal_pinjaman'],
            TrsPinjaman::FIELD_TANGGAL_PENGAJUAN => $data['tanggal_pengajuan'] ?? now(),
            TrsPinjaman::FIELD_STATUS => KoperasiConstants::STATUS_PENDING,
            TrsPinjaman::FIELD_USER_CREATE => $username,
            TrsPinjaman::FIELD_CREATED_AT => now(),
            TrsPinjaman::FIELD_ISACTIVE => KoperasiConstants::VALUE_ACTIVE,
        ];

        return TrsPinjaman::create($insertData);
    }

    public static function update(TrsPinjaman $pinjaman, array $data, string $username): TrsPinjaman
    {
        $packageAmount = (int) $data['jumlah_paket_dipilih'];
        $tenorBulan = (int) $data['tenor_pinjaman'];

        $loanData = CicilanGenerator::calculate(
            $packageAmount,
            null,
            $tenorBulan
        );

        $updateData = [
            TrsPinjaman::FIELD_NIK => $data['nik'],
            TrsPinjaman::FIELD_PERIODE => $data['periode_pencairan'],
            TrsPinjaman::FIELD_JUMLAH_PAKET_DIPILIH => $data['jumlah_paket_dipilih'],
            TrsPinjaman::FIELD_TENOR_PINJAMAN => $data['tenor_pinjaman'],
            TrsPinjaman::FIELD_JENIS_PENGAJUAN => $data['jenis_pengajuan'],
            TrsPinjaman::FIELD_TUJUAN_PINJAMAN => $data['tujuan_pinjaman'] ?? '',
            TrsPinjaman::FIELD_NOMINAL_PINJAMAN => $loanData['package_info']['nominal_pinjaman'],
            TrsPinjaman::FIELD_BUNGA_PINJAMAN => $loanData['total_bunga'],
            TrsPinjaman::FIELD_TOTAL_PINJAMAN => $loanData['grand_total'],
            TrsPinjaman::FIELD_NOMINAL_TRANSFER => $data['nominal_transfer'] ?? $loanData['package_info']['nominal_pinjaman'],
            TrsPinjaman::FIELD_USER_UPDATE => $username,
            TrsPinjaman::FIELD_UPDATED_AT => now(),
        ];

        $pinjaman->update($updateData);

        return $pinjaman->refresh();
    }

    public static function delete(TrsPinjaman $pinjaman, string $username): bool
    {
        return $pinjaman->update([
            TrsPinjaman::FIELD_ISACTIVE => KoperasiConstants::VALUE_INACTIVE,
            TrsPinjaman::FIELD_USER_UPDATE => $username,
            TrsPinjaman::FIELD_UPDATED_AT => now(),
        ]);
    }

    public static function findByNumber(string $loanNumber): ?TrsPinjaman
    {
        return TrsPinjaman::where(TrsPinjaman::FIELD_NOMOR_PINJAMAN, $loanNumber)
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->first();
    }

    // Edit Permission Operations
    public static function canEditPinjaman(TrsPinjaman $pinjaman, string $userRole): bool
    {
        // Hanya kadmin yang boleh edit
        if ($userRole !== KoperasiConstants::ROLE_KETUA_ADMIN) {
            return false;
        }

        // Hanya status 0 dan 1 yang boleh diedit
        $editableStatuses = [
            KoperasiConstants::STATUS_PENDING,           // '0'
            KoperasiConstants::STATUS_APPROVED_ADMIN_1,   // '1'
        ];

        return in_array($pinjaman->{TrsPinjaman::FIELD_STATUS}, $editableStatuses);
    }

    public static function getEditableFields(): array
    {
        return [
            'tenor_pinjaman',
            'jumlah_paket_dipilih',
            'periode_pencairan',
        ];
    }

    // Query Operations
    public static function getUserActivePinjaman(string $nik)
    {
        return TrsPinjaman::with('anggota')
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->where(TrsPinjaman::FIELD_NIK, $nik)
            ->orderBy(TrsPinjaman::FIELD_CREATED_AT, 'desc')
            ->get();
    }

    public static function getUserApprovedPinjaman(string $nik)
    {
        return TrsPinjaman::with('anggota')
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->where(TrsPinjaman::FIELD_NIK, $nik)
            ->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_APPROVED_ADMIN_1)
            ->orderBy(TrsPinjaman::FIELD_CREATED_AT, 'desc')
            ->get();
    }

    public static function countUserPinjaman(string $nik): int
    {
        return TrsPinjaman::where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->where(TrsPinjaman::FIELD_NIK, $nik)
            ->count();
    }

    public static function countUserApprovedPinjaman(string $nik): int
    {
        return TrsPinjaman::where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->where(TrsPinjaman::FIELD_NIK, $nik)
            ->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_APPROVED_ADMIN_1)
            ->count();
    }

    public static function getPinjamanForTransfer($searchTerm = null, array $filters = [], bool $applyRoleFilter = true)
    {
        $query = TrsPinjaman::with('anggota')
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE);

        $hasActiveFilter = self::hasActiveFilter($filters);

        if ($applyRoleFilter && ! $hasActiveFilter) {
            $finalLevel = KoperasiConstants::STATUS_APPROVED_KETUA_UMUM;
            $query->where(TrsPinjaman::FIELD_STATUS, $finalLevel)
                ->whereNull(TrsPinjaman::FIELD_BUKTI_TRANSFER)
                ->whereNull(TrsPinjaman::FIELD_TANGGAL_TRANSFER);
        }

        if ($searchTerm) {
            $query->where(function ($q) use ($searchTerm) {
                $q->where(TrsPinjaman::FIELD_NOMOR_PINJAMAN, 'like', "%{$searchTerm}%")
                    ->orWhere(TrsPinjaman::FIELD_NIK, 'like', "%{$searchTerm}%");
            });
        }

        self::applyFilters($query, $filters);

        $orderingOptions = ['user_role' => KoperasiConstants::ROLE_ADMIN_TRANSFER];
        if (! self::hasStatusFilter($filters)) {
            $orderingOptions['priority_expression'] = 'CASE WHEN '.TrsPinjaman::FIELD_TANGGAL_TRANSFER.' IS NULL THEN 0 ELSE 1 END';
        }

        self::applyOrdering($query, $filters, $orderingOptions);

        return $query->paginate(10);
    }

    public static function getPaginatedPinjamanForUser(string $nik, $searchTerm = null, array $filters = [])
    {
        $query = TrsPinjaman::with('anggota')
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->where(TrsPinjaman::FIELD_NIK, $nik);

        if ($searchTerm) {
            $query->where(function ($q) use ($searchTerm) {
                $q->where(TrsPinjaman::FIELD_NOMOR_PINJAMAN, 'like', "%{$searchTerm}%")
                    ->orWhere(TrsPinjaman::FIELD_NIK, 'like', "%{$searchTerm}%");
            });
        }

        self::applyFilters($query, $filters);

        if (! self::hasActiveFilter($filters)) {
            $query->orderBy(TrsPinjaman::FIELD_CREATED_AT, 'desc');
        } else {
            self::applyOrdering($query, $filters);
        }

        return $query->paginate(10);
    }

    public static function getPinjamanForApproval(?int $userLevel = null, $searchTerm = null, array $filters = [], bool $applyRoleFilter = true)
    {
        $query = TrsPinjaman::with('anggota')
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE);

        $hasActiveFilter = self::hasActiveFilter($filters);

        if ($applyRoleFilter && ! $hasActiveFilter) {
            if ($userLevel !== null) {
                $query->where(TrsPinjaman::FIELD_STATUS, (string) ($userLevel - 1));
            } else {
                $query->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_PENDING);
            }
        }

        if ($searchTerm) {
            $query->where(function ($q) use ($searchTerm) {
                $q->where(TrsPinjaman::FIELD_NOMOR_PINJAMAN, 'like', "%{$searchTerm}%")
                    ->orWhere(TrsPinjaman::FIELD_NIK, 'like', "%{$searchTerm}%");
            });
        }

        self::applyFilters($query, $filters);

        $orderingOptions = [];
        if ($userLevel !== null && ! self::hasStatusFilter($filters)) {
            $orderingOptions['expected_status'] = (string) ($userLevel - 1);
        }

        self::applyOrdering($query, $filters, $orderingOptions);

        return $query->paginate(10);
    }

    public static function getActiveLoan(string $nik, ?string $excludeLoanNumber = null): ?TrsPinjaman
    {
        $query = TrsPinjaman::where(TrsPinjaman::FIELD_NIK, $nik)
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->whereIn(TrsPinjaman::FIELD_STATUS, [
                KoperasiConstants::STATUS_APPROVED_ADMIN_1,
                KoperasiConstants::STATUS_APPROVED_ADMIN_2,
                KoperasiConstants::STATUS_APPROVED_KETUA_UMUM,
                KoperasiConstants::STATUS_TRANSFERRED,
            ]);

        if ($excludeLoanNumber) {
            $query->where(TrsPinjaman::FIELD_NOMOR_PINJAMAN, '!=', $excludeLoanNumber);
        }

        return $query->first();
    }

    private static function hasActiveFilter(array $filters): bool
    {
        $bulan = $filters['bulan'] ?? null;
        $tahun = $filters['tahun'] ?? null;
        $status = $filters['status'] ?? null;
        $jenisPengajuan = $filters['jenis_pengajuan'] ?? null;

        $hasBulanFilter = $bulan !== null && $bulan !== '' && $bulan !== 'all';
        $hasTahunFilter = $tahun !== null && $tahun !== '';
        $hasStatusFilter = $status !== null && $status !== '' && $status !== 'all';
        $hasJenisFilter = $jenisPengajuan !== null && $jenisPengajuan !== '';

        return $hasBulanFilter || $hasTahunFilter || $hasStatusFilter || $hasJenisFilter;
    }

    private static function hasStatusFilter(array $filters): bool
    {
        $status = $filters['status'] ?? null;

        return $status !== null && $status !== '' && $status !== 'all';
    }

    private static function applyFilters($query, array $filters): void
    {
        $bulan = $filters['bulan'] ?? null;
        $tahun = $filters['tahun'] ?? null;
        $status = $filters['status'] ?? null;
        $jenisPengajuan = $filters['jenis_pengajuan'] ?? null;

        // Filter berdasarkan bulan dan tahun (menggunakan periode pencairan)
        $bulanFilterAktif = $bulan !== null && $bulan !== '' && $bulan !== 'all';
        $tahunFilterAktif = $tahun !== null && $tahun !== '';

        if ($bulanFilterAktif && $tahunFilterAktif) {
            $bulanValue = sprintf('%02d', (int) $bulan);
            $tahunValue = substr((string) $tahun, -4);

            $query->whereRaw(
                'SUBSTRING('.TrsPinjaman::FIELD_PERIODE.', 1, 2) = ?
                 AND SUBSTRING('.TrsPinjaman::FIELD_PERIODE.', 3, 4) = ?',
                [$bulanValue, $tahunValue]
            );
        } elseif ($tahunFilterAktif && ! $bulanFilterAktif) {
            $tahunValue = substr((string) $tahun, -4);
            $query->whereRaw('SUBSTRING('.TrsPinjaman::FIELD_PERIODE.', 3, 4) = ?', [$tahunValue]);
        } elseif ($bulanFilterAktif) {
            $bulanValue = sprintf('%02d', (int) $bulan);
            $query->whereRaw('SUBSTRING('.TrsPinjaman::FIELD_PERIODE.', 1, 2) = ?', [$bulanValue]);
        }

        if ($status !== null && $status !== '' && $status !== 'all') {
            switch ($status) {
                case '0':
                    $query->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_PENDING);
                    break;
                case '1':
                    $query->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_APPROVED_ADMIN_1);
                    break;
                case '2':
                    $query->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_APPROVED_ADMIN_2);
                    break;
                case '3':
                    $query->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_APPROVED_KETUA_UMUM);
                    break;
                case '4':
                    $query->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_TRANSFERRED);
                    break;
                case '5':
                    $query->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_FINISHED);
                    break;
                case '-1':
                    $query->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_REJECTED);
                    break;
            }
        }

        // Filter berdasarkan jenis pengajuan
        if ($jenisPengajuan !== null && $jenisPengajuan !== '') {
            $query->where(TrsPinjaman::FIELD_JENIS_PENGAJUAN, $jenisPengajuan);
        }
    }

    private static function applyOrdering($query, array $filters, array $options = []): void
    {
        if (isset($options['priority_expression'])) {
            $query->orderByRaw($options['priority_expression']);
        } elseif (isset($options['expected_status'])) {
            $query->orderByRaw(
                'CASE WHEN '.TrsPinjaman::FIELD_STATUS.' = ? THEN 0 ELSE 1 END',
                [$options['expected_status']]
            );
        }

        $query->orderBy(TrsPinjaman::FIELD_PERIODE, 'asc')
            ->orderBy(TrsPinjaman::FIELD_TANGGAL_PENGAJUAN, 'asc');
    }

    public static function getUnpaidCicilan(string $loanNumber, string $nik)
    {
        return TrsCicilan::where(TrsCicilan::FIELD_NOMOR_PINJAMAN, $loanNumber)
            ->where(TrsCicilan::FIELD_NIK, $nik)
            ->where(TrsCicilan::FIELD_ISBAYAR, KoperasiConstants::VALUE_UNPAID)
            ->where(TrsCicilan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->orderBy(TrsCicilan::FIELD_ANGSURAN_KE)
            ->get();
    }

    public static function getRemainingAmount(string $loanNumber, string $nik): float
    {
        return TrsCicilan::where(TrsCicilan::FIELD_NOMOR_PINJAMAN, $loanNumber)
            ->where(TrsCicilan::FIELD_NIK, $nik)
            ->where(TrsCicilan::FIELD_ISBAYAR, KoperasiConstants::VALUE_UNPAID)
            ->where(TrsCicilan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->sum(TrsCicilan::FIELD_TOTAL_ANGSURAN);
    }

    public static function determineApplicationTypeForCalculation(
        string $nik,
        ?string $excludeLoanNumber = null,
        bool $validateNominal = false,
        ?float $nominalPinjaman = null
    ): array {

        if ($validateNominal && $nominalPinjaman !== null) {
            $eligibilityCheck = TopUpEligibilityRule::checkEligibility($nik, $nominalPinjaman);

            if (! $eligibilityCheck['eligible']) {
                return [
                    'success' => false,
                    'message' => $eligibilityCheck['message'],
                    'data' => null,
                ];
            }
        }

        // 2. Cek apakah ada pinjaman yang sudah ditransfer (status 4)
        $previousLoan = TrsPinjaman::where(TrsPinjaman::FIELD_NIK, $nik)
            ->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_TRANSFERRED)
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->when($excludeLoanNumber, function ($query) use ($excludeLoanNumber) {
                $query->where(TrsPinjaman::FIELD_NOMOR_PINJAMAN, '!=', $excludeLoanNumber);
            })
            ->first();

        if (! $previousLoan) {
            return [
                'success' => true,
                'message' => 'Pinjaman baru',
                'data' => [
                    'jenis_perhitungan' => 'pinjaman_baru',
                    'previous_loan' => null,
                    'sisa_cicilan' => 0,
                    'unpaid_cicilan' => collect([]),
                    'debug_info' => [
                        'previous_loan_found' => false,
                        'message' => 'No active loan found for this member',
                    ],
                ],
            ];
        }

        // 3. Ada pinjaman aktif, hitung sisa cicilan
        $sisaCicilan = self::getRemainingAmount(
            $previousLoan->{TrsPinjaman::FIELD_NOMOR_PINJAMAN},
            $nik
        );

        $unpaidCicilan = self::getUnpaidCicilan(
            $previousLoan->{TrsPinjaman::FIELD_NOMOR_PINJAMAN},
            $nik
        );

        return [
            'success' => true,
            'message' => 'Top-up eligible',
            'data' => [
                'jenis_perhitungan' => 'top_up',
                'previous_loan' => $previousLoan,
                'sisa_cicilan' => $sisaCicilan,
                'unpaid_cicilan' => $unpaidCicilan,
                'debug_info' => [
                    'previous_loan_found' => true,
                    'previous_loan_number' => $previousLoan->{TrsPinjaman::FIELD_NOMOR_PINJAMAN},
                    'unpaid_count' => $unpaidCicilan->count(),
                    'unpaid_details' => $unpaidCicilan->map(function ($c) {
                        return [
                            'periode' => $c->periode,
                            'amount' => $c->{TrsCicilan::FIELD_TOTAL_ANGSURAN},
                            'isbayar' => $c->{TrsCicilan::FIELD_ISBAYAR},
                        ];
                    }),
                ],
            ],
        ];
    }

    public static function getPinjamanBySubmissionDate(int $year, int $month)
    {
        return TrsPinjaman::where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->whereYear(TrsPinjaman::FIELD_CREATED_AT, $year)
            ->whereMonth(TrsPinjaman::FIELD_CREATED_AT, $month)
            ->get();
    }

    public static function getPinjamanByApprovalDate(int $year, int $month)
    {
        return TrsPinjaman::where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_APPROVED_ADMIN_1)
            ->whereYear(TrsPinjaman::FIELD_TANGGAL_APPROVAL, $year)
            ->whereMonth(TrsPinjaman::FIELD_TANGGAL_APPROVAL, $month)
            ->get();
    }

    public static function countPinjamanByStatus(string $status): int
    {
        $query = TrsPinjaman::where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE);

        switch ($status) {
            case KoperasiConstants::STATUS_PENDING:
                $query->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_PENDING);
                break;
            case KoperasiConstants::STATUS_APPROVED_ADMIN_1:
                $query->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_APPROVED_ADMIN_1);
                break;
            case KoperasiConstants::STATUS_REJECTED:
                $query->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_REJECTED);
                break;
        }

        return $query->count();
    }

    public static function countPinjamanForApproval(string $userRole, int $approvalLevel, ?int $year = null, ?int $month = null): int
    {
        $status = (string) ($approvalLevel - 1);

        $query = TrsPinjaman::where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->where(TrsPinjaman::FIELD_STATUS, $status);

        if ($year !== null && $month !== null) {
            $query->whereYear(TrsPinjaman::FIELD_CREATED_AT, $year)
                ->whereMonth(TrsPinjaman::FIELD_CREATED_AT, $month);
        }

        return $query->count();
    }

    public static function getPinjamanByTransferDate(int $year, int $month)
    {
        return TrsPinjaman::where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->whereNotNull(TrsPinjaman::FIELD_TANGGAL_TRANSFER)
            ->whereYear(TrsPinjaman::FIELD_TANGGAL_TRANSFER, $year)
            ->whereMonth(TrsPinjaman::FIELD_TANGGAL_TRANSFER, $month)
            ->get();
    }
}
