<?php

namespace App\Helpers\Koperasi\Pelunasan;

use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Models\MstAnggota;
use App\Models\TrsCicilan;
use App\Models\TrsPelunasan;
use App\Models\TrsPinjaman;
use Illuminate\Support\Facades\DB;

class PelunasanRepositories
{

    /**
     * Buat record pelunasan baru
     *
     */
    public static function create(array $data, string $username): TrsPelunasan
    {
        $insertData = [
            TrsPelunasan::FIELD_ID_TRANSAKSI => $data[TrsPelunasan::FIELD_ID_TRANSAKSI],
            TrsPelunasan::FIELD_NOMOR_PINJAMAN => $data[TrsPelunasan::FIELD_NOMOR_PINJAMAN],
            TrsPelunasan::FIELD_NIK => $data[TrsPelunasan::FIELD_NIK],
            TrsPelunasan::FIELD_PERIODE => $data[TrsPelunasan::FIELD_PERIODE],
            TrsPelunasan::FIELD_NOMINAL => $data[TrsPelunasan::FIELD_NOMINAL],
            TrsPelunasan::FIELD_BUKTI => $data[TrsPelunasan::FIELD_BUKTI] ?? null,
            TrsPelunasan::FIELD_STS => $data[TrsPelunasan::FIELD_STS] ?? 'pending',
            TrsPelunasan::FIELD_ISACTIVE => KoperasiConstants::VALUE_ACTIVE,
            TrsPelunasan::FIELD_CREATED_AT => now(),
            TrsPelunasan::FIELD_UPDATED_AT => now(),
            TrsPelunasan::FIELD_USER_CREATE => $username,
            TrsPelunasan::FIELD_USER_UPDATE => $username,
        ];

        return TrsPelunasan::create($insertData);
    }

    /**
     * Perbarui record pelunasan yang sudah ada
     *
     */
    public static function update(TrsPelunasan $pelunasan, array $data, string $username): TrsPelunasan
    {
        $updateData = [
            TrsPelunasan::FIELD_UPDATED_AT => now(),
            TrsPelunasan::FIELD_USER_UPDATE => $username,
        ];

        if (isset($data[TrsPelunasan::FIELD_NOMINAL])) {
            $updateData[TrsPelunasan::FIELD_NOMINAL] = $data[TrsPelunasan::FIELD_NOMINAL];
        }
        if (isset($data[TrsPelunasan::FIELD_BUKTI])) {
            $updateData[TrsPelunasan::FIELD_BUKTI] = $data[TrsPelunasan::FIELD_BUKTI];
        }
        if (isset($data[TrsPelunasan::FIELD_STS])) {
            $updateData[TrsPelunasan::FIELD_STS] = $data[TrsPelunasan::FIELD_STS];
        }

        $pelunasan->update($updateData);

        return $pelunasan->refresh();
    }

    /**
     * Soft delete record pelunasan dengan mengubah isactive menjadi inactive
     *
     */
    public static function delete(TrsPelunasan $pelunasan, string $username): bool
    {
        return $pelunasan->update([
            TrsPelunasan::FIELD_ISACTIVE => KoperasiConstants::VALUE_INACTIVE,
            TrsPelunasan::FIELD_USER_UPDATE => $username,
            TrsPelunasan::FIELD_UPDATED_AT => now(),
        ]);
    }

    /**
     * Temukan pelunasan berdasarkan ID
     *
     */
    public static function findById(string $id): ?TrsPelunasan
    {
        return TrsPelunasan::where(TrsPelunasan::FIELD_ID_TRANSAKSI, $id)
            ->where(TrsPelunasan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->first();
    }

    /**
     * Temukan pelunasan berdasarkan nomor pinjaman dan NIK
     *
     */
    public static function findByLoanNumber(string $nomorPinjaman, string $nik): ?TrsPelunasan
    {
        return TrsPelunasan::where(TrsPelunasan::FIELD_NOMOR_PINJAMAN, $nomorPinjaman)
            ->where(TrsPelunasan::FIELD_NIK, $nik)
            ->where(TrsPelunasan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->orderBy(TrsPelunasan::FIELD_CREATED_AT, 'desc')
            ->first();
    }

    /**
     * Dapatkan daftar pelunasan berpaginasi untuk admin dengan dukungan pencarian dan filter
     *
     */
    public static function getPelunasanForAdmin($searchTerm = null, array $filters = [])
    {
        $query = self::buildBaseQuery();

        if ($searchTerm) {
            $query = self::applySearch($query, $searchTerm);
        }

        if (! empty($filters)) {
            $query = self::applyFilters($query, $filters);
        }

        return $query->orderBy(TrsPelunasan::TABLE.'.'.TrsPelunasan::FIELD_ID_TRANSAKSI, 'desc')
            ->paginate(15)
            ->appends(request()->query());
    }

    /**
     * Dapatkan pelunasan dengan detail termasuk relasi anggota
     *
     */
    public static function getPelunasanWithDetails(string $id): ?object
    {
        return TrsPelunasan::query()
            ->leftJoin(MstAnggota::TABLE, TrsPelunasan::TABLE.'.'.TrsPelunasan::FIELD_NIK, '=', MstAnggota::TABLE.'.'.MstAnggota::FIELD_NIK)
            ->select(
                TrsPelunasan::TABLE.'.*',
                MstAnggota::TABLE.'.'.MstAnggota::FIELD_NAMA_LENGKAP
            )
            ->where(TrsPelunasan::TABLE.'.'.TrsPelunasan::FIELD_ID_TRANSAKSI, $id)
            ->first();
    }

    /**
     * Dapatkan statistik pelunasan dengan filter pencarian opsional
     *
     */
    public static function getStatistics($searchTerm = null): array
    {
        $query = TrsPelunasan::query()
            ->leftJoin(MstAnggota::TABLE, TrsPelunasan::TABLE.'.'.TrsPelunasan::FIELD_NIK, '=', MstAnggota::TABLE.'.'.MstAnggota::FIELD_NIK)
            ->where(TrsPelunasan::TABLE.'.'.TrsPelunasan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE);

        if ($searchTerm) {
            $query->where(function ($q) use ($searchTerm) {
                $q->where(TrsPelunasan::TABLE.'.'.TrsPelunasan::FIELD_NOMOR_PINJAMAN, 'like', "%{$searchTerm}%")
                    ->orWhere(TrsPelunasan::TABLE.'.'.TrsPelunasan::FIELD_NIK, 'like', "%{$searchTerm}%")
                    ->orWhere(MstAnggota::TABLE.'.'.MstAnggota::FIELD_NAMA_LENGKAP, 'like', "%{$searchTerm}%")
                    ->orWhere(TrsPelunasan::TABLE.'.'.TrsPelunasan::FIELD_STS, 'like', "%{$searchTerm}%");
            });
        }

        return [
            'total_pelunasan' => (clone $query)->count(),
            'pending' => (clone $query)->where(TrsPelunasan::TABLE.'.'.TrsPelunasan::FIELD_STS, 'pending')->count(),
            'approve' => (clone $query)->where(TrsPelunasan::TABLE.'.'.TrsPelunasan::FIELD_STS, 'approve')->count(),
            'rejected' => (clone $query)->where(TrsPelunasan::TABLE.'.'.TrsPelunasan::FIELD_STS, 'rejected')->count(),
            'total_nominal' => (clone $query)->where(TrsPelunasan::TABLE.'.'.TrsPelunasan::FIELD_STS, 'approve')
                ->sum(TrsPelunasan::TABLE.'.'.TrsPelunasan::FIELD_NOMINAL),
        ];
    }

    /**
     * Dapatkan daftar pelunasan berpaginasi untuk anggota yang difilter berdasarkan NIK
     *
     */
    public static function getPelunasanForMember(string $nik, $searchTerm = null)
    {
        $query = TrsPelunasan::with('anggota')
            ->where(TrsPelunasan::FIELD_NIK, $nik)
            ->where(TrsPelunasan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE);

        if ($searchTerm) {
            $query->where(function ($q) use ($searchTerm) {
                $q->where(TrsPelunasan::FIELD_NOMOR_PINJAMAN, 'like', "%{$searchTerm}%")
                    ->orWhere(TrsPelunasan::FIELD_PERIODE, 'like', "%{$searchTerm}%");
            });
        }

        return $query->orderBy(TrsPelunasan::FIELD_CREATED_AT, 'desc')
            ->paginate(10);
    }

    public static function getAllLoansForMember(string $nik)
    {
        return TrsPinjaman::with('anggota')
            ->where(TrsPinjaman::FIELD_NIK, $nik)
            ->whereIn(TrsPinjaman::FIELD_STATUS, [KoperasiConstants::STATUS_TRANSFERRED, KoperasiConstants::STATUS_FINISHED])
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->whereHas('trs_cicilans', function ($q) {
                $q->where(TrsCicilan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE);
            });
    }

    /**
     * Dapatkan pinjaman yang memenuhi syarat untuk anggota dan dapat dilunasi
     * Mengembalikan pinjaman dengan status transferred, active, dan memiliki cicilan yang belum dibayar
     *
     */
    public static function getEligibleLoansForMember(string $nik)
    {
        return TrsPinjaman::with('anggota')
            ->where(TrsPinjaman::FIELD_NIK, $nik)
            ->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_TRANSFERRED)
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->whereHas('trs_cicilans', function ($q) {
                $q->where(TrsCicilan::FIELD_ISBAYAR, KoperasiConstants::VALUE_UNPAID)
                    ->where(TrsCicilan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE);
            })
            ->whereDoesntHave('trs_pelunasans', function ($q) {
                $q->where(TrsPelunasan::FIELD_STS, 'approve')
                    ->where(TrsPelunasan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE);
            });
    }

    /**
     * Dapatkan pinjaman yang memenuhi syarat untuk form admin (semua pinjaman yang dapat dilunasi)
     * Mengembalikan opsi yang diformat untuk dropdown dengan nomor pinjaman dan nama anggota
     *
     */
    public static function getEligibleLoansForAdmin()
    {
        return TrsPinjaman::query()
            ->leftJoin(MstAnggota::TABLE, TrsPinjaman::FIELD_NIK, '=', MstAnggota::FIELD_NIK)
            ->select(
                DB::raw('CONCAT('.TrsPinjaman::FIELD_NOMOR_PINJAMAN.", '|', ".TrsPinjaman::FIELD_NIK.') as value'),
                DB::raw('CONCAT('.TrsPinjaman::FIELD_NOMOR_PINJAMAN.", ' - ', ".MstAnggota::FIELD_NAMA_LENGKAP.') as name')
            )
            ->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_TRANSFERRED)
            ->where(TrsPinjaman::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->whereHas('trs_cicilans', function ($q) {
                $q->where(TrsCicilan::FIELD_ISBAYAR, KoperasiConstants::VALUE_UNPAID)
                    ->where(TrsCicilan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE);
            })
            ->whereDoesntHave('trs_pelunasans', function ($q) {
                $q->where(TrsPelunasan::FIELD_STS, 'approve')
                    ->where(TrsPelunasan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE);
            })
            ->get();
    }

    /**
     * Dapatkan data cicilan untuk pinjaman tertentu
     *
     */
    public static function getCicilanData(string $nomorPinjaman, string $nik)
    {
        return TrsCicilan::where(TrsCicilan::FIELD_NOMOR_PINJAMAN, $nomorPinjaman)
            ->where(TrsCicilan::FIELD_NIK, $nik)
            ->where(TrsCicilan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->orderBy(TrsCicilan::FIELD_ANGSURAN_KE)
            ->get();
    }

    /**
     * Tambahkan status pelunasan ke koleksi pinjaman
     * Perkaya koleksi pinjaman dengan informasi status pelunasan
     *
     */
    public static function addPelunasanStatusToLoans($loansCollection)
    {

        $nomorPinjamanList = $loansCollection->pluck('nomor_pinjaman')->toArray();
        $nikList = $loansCollection->pluck('nik')->toArray();

        $pelunasanData = TrsPelunasan::whereIn(TrsPelunasan::FIELD_NOMOR_PINJAMAN, $nomorPinjamanList)
            ->whereIn(TrsPelunasan::FIELD_NIK, $nikList)
            ->where(TrsPelunasan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->orderBy(TrsPelunasan::FIELD_CREATED_AT, 'desc')
            ->get();

        $pelunasanIndex = [];
        foreach ($pelunasanData as $pelunasan) {
            $key = $pelunasan->{TrsPelunasan::FIELD_NOMOR_PINJAMAN}.'|'.$pelunasan->{TrsPelunasan::FIELD_NIK};

            if (! isset($pelunasanIndex[$key])) {
                $pelunasanIndex[$key] = $pelunasan;
            }
        }

        return $loansCollection->map(function ($pinjaman) use ($pelunasanIndex) {
            $key = $pinjaman->nomor_pinjaman.'|'.$pinjaman->nik;
            $pelunasan = $pelunasanIndex[$key] ?? null;

            if ($pelunasan) {
                $pinjaman->status_pelunasan = $pelunasan->sts;
                $pinjaman->id_pelunasan = $pelunasan->id_transaksi;
                $pinjaman->tanggal_pengajuan = $pelunasan->created_at;
                $pinjaman->bukti_pelunasan = $pelunasan->bukti;
            } else {

                $pinjaman->status_pelunasan = null;
                $pinjaman->id_pelunasan = null;
                $pinjaman->tanggal_pengajuan = null;
                $pinjaman->bukti_pelunasan = null;
            }

            return $pinjaman;
        });
    }

    /**
     * Periksa apakah pinjaman memiliki pelunasan yang disetujui
     *
     */
    public static function hasApprovedPelunasan(string $nomorPinjaman, string $nik): bool
    {
        return TrsPelunasan::where(TrsPelunasan::FIELD_NOMOR_PINJAMAN, $nomorPinjaman)
            ->where(TrsPelunasan::FIELD_NIK, $nik)
            ->where(TrsPelunasan::FIELD_STS, 'approve')
            ->where(TrsPelunasan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->exists();
    }

    /**
     * Periksa apakah pinjaman memiliki pelunasan yang pending
     *
     */
    public static function hasPendingPelunasan(string $nomorPinjaman, string $nik): bool
    {
        return TrsPelunasan::where(TrsPelunasan::FIELD_NOMOR_PINJAMAN, $nomorPinjaman)
            ->where(TrsPelunasan::FIELD_NIK, $nik)
            ->where(TrsPelunasan::FIELD_STS, 'pending')
            ->where(TrsPelunasan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->exists();
    }

    /**
     * Dapatkan pelunasan yang ada dengan filter status opsional
     *
     */
    public static function getExistingPelunasan(string $nomorPinjaman, string $nik, array $statuses = ['pending', 'approve']): ?TrsPelunasan
    {
        return TrsPelunasan::where(TrsPelunasan::FIELD_NOMOR_PINJAMAN, $nomorPinjaman)
            ->where(TrsPelunasan::FIELD_NIK, $nik)
            ->whereIn(TrsPelunasan::FIELD_STS, $statuses)
            ->where(TrsPelunasan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->orderBy(TrsPelunasan::FIELD_CREATED_AT, 'desc')
            ->first();
    }

    /**
     * Get loans for member with search and ordering
     * Returns collection ready for pagination
     *
     * @param string $nik Member NIK
     * @param string|null $searchTerm Search term for filtering
     * @return \Illuminate\Support\Collection Collection of loans with pelunasan status
     */
    public static function getLoansForMemberWithSearch(string $nik, ?string $searchTerm = null)
    {
        $query = self::getAllLoansForMember($nik);

        if ($searchTerm) {
            $query->where(function ($q) use ($searchTerm) {
                $q->where(TrsPinjaman::TABLE.'.'.TrsPinjaman::FIELD_NOMOR_PINJAMAN, 'like', "%{$searchTerm}%")
                    ->orWhere(TrsPinjaman::TABLE.'.'.TrsPinjaman::FIELD_PERIODE, 'like', "%{$searchTerm}%");
            });
        }

        $collectionData = $query->orderBy(TrsPinjaman::TABLE.'.'.TrsPinjaman::FIELD_PERIODE, 'desc')->get();
        
        return self::addPelunasanStatusToLoans($collectionData);
    }

    /**
     * Hitung pelunasan berdasarkan status
     *
     */
    public static function countByStatus(string $status): int
    {
        return TrsPelunasan::where(TrsPelunasan::FIELD_STS, $status)
            ->where(TrsPelunasan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->count();
    }

    /**
     * Dapatkan total nominal berdasarkan status
     *
     */
    public static function getTotalNominalByStatus(string $status): float
    {
        return TrsPelunasan::where(TrsPelunasan::FIELD_STS, $status)
            ->where(TrsPelunasan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->sum(TrsPelunasan::FIELD_NOMINAL);
    }

    /**
     * Bangun query dasar dengan join anggota
     *
     */
    private static function buildBaseQuery()
    {
        return TrsPelunasan::query()
            ->leftJoin(MstAnggota::TABLE, TrsPelunasan::TABLE.'.'.TrsPelunasan::FIELD_NIK, '=', MstAnggota::TABLE.'.'.MstAnggota::FIELD_NIK)
            ->select(
                TrsPelunasan::TABLE.'.*',
                MstAnggota::TABLE.'.'.MstAnggota::FIELD_NAMA_LENGKAP
            )
            ->where(TrsPelunasan::TABLE.'.'.TrsPelunasan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE);
    }

    /**
     * Terapkan filter kata kunci pencarian ke query
     *
     */
    private static function applySearch($query, string $searchTerm)
    {
        return $query->where(function ($q) use ($searchTerm) {
            $q->where(TrsPelunasan::TABLE.'.'.TrsPelunasan::FIELD_NOMOR_PINJAMAN, 'like', "%{$searchTerm}%")
                ->orWhere(TrsPelunasan::TABLE.'.'.TrsPelunasan::FIELD_NIK, 'like', "%{$searchTerm}%")
                ->orWhere(MstAnggota::TABLE.'.'.MstAnggota::FIELD_NAMA_LENGKAP, 'like', "%{$searchTerm}%")
                ->orWhere(TrsPelunasan::TABLE.'.'.TrsPelunasan::FIELD_STS, 'like', "%{$searchTerm}%");
        });
    }

    /**
     * Terapkan filter lanjutan ke query
     *
     */
    private static function applyFilters($query, array $filters)
    {

        if (isset($filters['status']) && $filters['status'] !== '' && $filters['status'] !== 'all') {
            $query->where(TrsPelunasan::TABLE.'.'.TrsPelunasan::FIELD_STS, $filters['status']);
        }

        if (isset($filters['periode']) && $filters['periode'] !== '') {
            $query->where(TrsPelunasan::TABLE.'.'.TrsPelunasan::FIELD_PERIODE, 'like', "%{$filters['periode']}%");
        }

        if (isset($filters['date_from']) && $filters['date_from'] !== '') {
            $query->where(TrsPelunasan::TABLE.'.'.TrsPelunasan::FIELD_CREATED_AT, '>=', $filters['date_from']);
        }
        if (isset($filters['date_to']) && $filters['date_to'] !== '') {
            $query->where(TrsPelunasan::TABLE.'.'.TrsPelunasan::FIELD_CREATED_AT, '<=', $filters['date_to']);
        }

        return $query;
    }
}
