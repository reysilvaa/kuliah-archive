<?php

namespace App\Http\Controllers;

use App\Helpers\Koperasi\Anggota\SimpananHelper;
use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Helpers\Koperasi\Generator\PotonganGenerator;
use App\Helpers\Koperasi\Potongan\PotonganHelper;
use App\Helpers\Koperasi\ValidationHelper;
use App\Models\MstAnggota;
use App\Models\MstPeriode;
use App\Models\TrsPotongan;
use Illuminate\Http\Request;

class PotonganController extends MSJBaseController
{
    public function index($data)
    {
        $data = $this->initialize($data);
        $data = array_merge($data, $this->initializeTableLayout($data));

        $query = TrsPotongan::query()->with('anggota');

        $generateData = $this->generateFirst(
            $query,
            'potongan',
            TrsPotongan::FIELD_PERIODE,
            fn ($periode) => self::formatPeriode($periode)
        );

        $data = array_merge($data, $generateData);
        $query->orderBy(TrsPotongan::FIELD_CREATED_AT, 'desc');
        $query = $this->auth($data, null, $query);

        $searchFields = [
            TrsPotongan::FIELD_NIK,
            'anggota.'.MstAnggota::FIELD_NAMA_LENGKAP,
            TrsPotongan::FIELD_TOTAL_POTONGAN,
        ];

        $query = $this->search($query, $searchFields);
        $collection = $query->get();
        $data['table_detail'] = $this->paginate($collection);

        $activePeriods = MstPeriode::where(MstPeriode::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->orderBy(MstPeriode::FIELD_PERIODE_PENCAIRAN, 'desc')
            ->get();

        foreach ($activePeriods as $period) {
            $period->is_generated = TrsPotongan::where(TrsPotongan::FIELD_PERIODE, $period->periode_pencairan)->exists();
        }

        $data['active_periods'] = $activePeriods;

        $this->log('V', $data['dmenu'], 'Akses Menu Potongan');

        return view($data['url'], $data);
    }

    public function add($data)
    {
        $data = $this->initialize($data);
        $data = array_merge($data, $this->initializeTableLayout($data));

        if (! $this->auth($data, 'add')) {
            return $this->error($data, 'Not Authorized!', 'add');
        }

        if (! $data['table_primary']) {
            return $this->error($data, 'ERROR TIDAK ADA STRUKTUR TABEL');
        }

        $this->log('V', $data['dmenu'], 'Akses Form Tambah Potongan');

        return view($data['url'], $data);
    }

    public function store($data)
    {
        if (! $this->auth($data, 'add')) {
            return $this->error($data, 'Not Authorized!', 'add');
        }

        if (request()->has('generate_by_periode') && request('generate_by_periode') == '1') {
            return $this->generate($data);
        }
        $validation = ValidationHelper::validate($data['dmenu']);
        if (! $validation['success']) {
            $errorMessage = $validation['errors']->first();

            return redirect()->back()
                ->withInput()
                ->with('message', $errorMessage)
                ->with('class', 'danger');
        }
        $validated = $validation['data'];

        return $this->transaction(function () use ($validated) {
            PotonganHelper::create($validated, $this->getUsername());
        }, $data, 'Potongan berhasil ditambahkan!');
    }

    public function show($data)
    {
        $data = $this->initialize($data);
        $data = array_merge($data, $this->initializeTableLayout($data));

        $decryptResult = $this->decrypt($data['idencrypt']);
        if (! $decryptResult['success']) {
            return $this->error($data, $decryptResult['error']);
        }

        $keyParts = explode('|', $decryptResult['id']);
        if (count($keyParts) !== 3) {
            return $this->error($data, 'Format ID tidak valid');
        }

        $periode = $keyParts[0];
        $nik = $keyParts[1];

        $potongan = TrsPotongan::where(TrsPotongan::FIELD_PERIODE, $periode)
            ->where(TrsPotongan::FIELD_NIK, $nik)
            ->with(MstAnggota::TABLE)
            ->first();

        if (! $potongan) {
            return $this->error($data, 'Data potongan tidak ditemukan');
        }

        $data['table_detail'] = $potongan;
        $this->log('V', $data['dmenu'], 'Show Potongan: '.$decryptResult['id']);

        return view($data['url'], $data);
    }

    public function edit($data)
    {
        $data = $this->initialize($data);
        $data = array_merge($data, $this->initializeTableLayout($data));

        if (! $this->auth($data, 'edit')) {
            return $this->error($data, 'Not Authorized!', 'edit');
        }

        $decryptResult = $this->decrypt($data['idencrypt']);
        if (! $decryptResult['success']) {
            return $this->error($data, $decryptResult['error']);
        }

        $this->log('V', $data['dmenu'], 'Edit Potongan: '.$decryptResult['id']);

        return view($data['url'], $data);
    }

    public function update($data, Request $request)
    {
        if (! $this->auth($data, 'edit')) {
            return $this->error($data, 'Not Authorized!', 'edit');
        }

        $decryptResult = $this->decrypt($data['idencrypt']);
        if (! $decryptResult['success']) {
            return $this->redirect(null, $decryptResult['error'], 'error');
        }

        $validated = $request->validate([
            'periode' => 'required',
            'nik' => 'required',
            'simpanan' => 'required|numeric|min:0',
            'cicilan_pinjaman' => 'nullable|numeric|min:0',
            'angsuran_ke' => 'nullable|integer|min:0',
            'keterangan' => 'nullable|string|max:255',
        ]);

        return $this->transaction(function () use ($decryptResult, $validated) {
            $keyParts = explode('|', $decryptResult['id']);
            $periode = $keyParts[0];
            $nik = $keyParts[1];
            $jenis = $keyParts[2];

            $potongan = TrsPotongan::where(TrsPotongan::FIELD_PERIODE, $periode)
                ->where(TrsPotongan::FIELD_NIK, $nik)
                ->first();

            if (! $potongan) {
                throw new \Exception('Data potongan tidak ditemukan');
            }

            $cicilanPinjaman = $validated['cicilan_pinjaman'] ?? 0;
            $angsuranKe = $validated['angsuran_ke'] ?? 0;
            $keterangan = SimpananHelper::generateKeterangan($cicilanPinjaman, $angsuranKe);

            $potongan->update([
                'simpanan' => $validated['simpanan'],
                'cicilan_pinjaman' => $cicilanPinjaman,
                'angsuran_ke' => $angsuranKe,
                'total_potongan' => $validated['simpanan'] + $cicilanPinjaman,
                'keterangan' => $keterangan,
                'updated_at' => now(),
                'user_update' => $this->getUsername(),
            ]);
        }, $data, 'Potongan berhasil diperbarui!');
    }

    public function destroy($data)
    {
        if (! $this->auth($data, 'delete')) {
            return $this->error($data, 'Not Authorized!', 'delete');
        }

        $decryptResult = $this->decrypt($data['idencrypt']);
        if (! $decryptResult['success']) {
            return $this->redirect(null, $decryptResult['error'], 'error');
        }

        return $this->transaction(function () use ($decryptResult) {
            $keyParts = explode('|', $decryptResult['id']);
            $periode = $keyParts[0];
            $nik = $keyParts[1];

            $potongan = TrsPotongan::where(TrsPotongan::FIELD_PERIODE, $periode)
                ->where(TrsPotongan::FIELD_NIK, $nik)
                ->first();

            if (! $potongan) {
                throw new \Exception('Data potongan tidak ditemukan');
            }

            $currentStatus = $potongan->isactive;
            $newStatus = $currentStatus == KoperasiConstants::VALUE_ACTIVE ? KoperasiConstants::VALUE_INACTIVE : KoperasiConstants::VALUE_ACTIVE;
            $action = $newStatus == '0' ? 'dinonaktifkan' : 'diaktifkan';

            $potongan->update([
                TrsPotongan::FIELD_ISACTIVE => $newStatus,
                'updated_at' => now(),
                'user_update' => $this->getUsername(),
            ]);

            return $action;
        }, $data, 'Potongan berhasil diproses!');
    }

    public function generate($data)
    {
        if (! $this->auth($data, 'add')) {
            return $this->error($data, 'Not Authorized!', 'generate');
        }

        $bulan = request('bulan');
        $tahun = request('tahun');

        if (! $bulan || ! $tahun) {
            return $this->redirect(null, 'Bulan dan Tahun harus diisi!', 'error');
        }

        $bulan = str_pad($bulan, 2, '0', STR_PAD_LEFT);

        if (! preg_match('/^\d{4}$/', $tahun)) {
            return $this->redirect(null, 'Format tahun tidak valid! Gunakan format 4 digit (contoh: 2025)', 'error');
        }

        if (! in_array((int) $bulan, range(1, 12))) {
            return $this->redirect(null, 'Bulan tidak valid! Pilih bulan 1-12', 'error');
        }

        $periode = $bulan.$tahun;

        $masterPeriode = MstPeriode::where(MstPeriode::FIELD_PERIODE_PENCAIRAN, $periode)->first();

        if (! $masterPeriode) {
            return $this->redirect(null, "Master Periode untuk {self::formatPeriode($periode)} tidak ditemukan! Silakan buat master periode terlebih dahulu.", 'error');
        }

        if ($masterPeriode->isactive != KoperasiConstants::VALUE_ACTIVE) {
            return $this->redirect(null, "Master Periode {self::formatPeriode($periode)} sudah ditutup!", 'error');
        }

        $existingData = TrsPotongan::where(TrsPotongan::FIELD_PERIODE, $periode)->exists();

        if ($existingData) {
            $result = $this->transaction(function () use ($periode, $masterPeriode) {
                $result = PotonganGenerator::regenerate($periode, $this->getUsername());

                $masterPeriode->update([
                    MstPeriode::FIELD_ISACTIVE => KoperasiConstants::VALUE_INACTIVE,
                    MstPeriode::FIELD_USER_UPDATE => $this->getUsername(),
                ]);

                $message = 'Re-generate potongan berhasil! ';
                $message .= "Potongan terpotong: {$result['generated']} dari {$result['total_applications']} pengajuan di periode ini. ";
                $message .= "Total generated: {$result['generated']}, ";
                $message .= "Skipped: {$result['skipped']}";
                $message .= '. Data lama telah dihapus dan di-generate ulang untuk mengikutsertakan pinjaman baru.';
                $message .= " Master Periode {self::formatPeriode($periode)} telah ditutup otomatis.";

                if ($result['already_paid_via_pelunasan'] > 0) {
                    $message .= " Cicilan sudah lunas via pelunasan: {$result['already_paid_via_pelunasan']}.";
                }

                return $message;
            }, $data, 'Berhasil re-generate data potongan!');
        } else {
            $result = $this->transaction(function () use ($periode, $masterPeriode) {
                $result = PotonganGenerator::generate($periode, $this->getUsername());

                $masterPeriode->update([
                    MstPeriode::FIELD_ISACTIVE => KoperasiConstants::VALUE_INACTIVE,
                    MstPeriode::FIELD_USER_UPDATE => $this->getUsername(),
                ]);

                $message = 'Generate potongan berhasil! ';
                $message .= "Potongan terpotong: {$result['generated']} dari {$result['total_applications']} pengajuan di periode ini. ";
                $message .= "Total generated: {$result['generated']}, ";
                $message .= "Skipped: {$result['skipped']}";
                $message .= ". Master Periode {self::formatPeriode($periode)} telah ditutup otomatis.";

                if ($result['already_paid_via_pelunasan'] > 0) {
                    $message .= " Cicilan sudah lunas via pelunasan: {$result['already_paid_via_pelunasan']}.";
                }

                return $message;
            }, $data, 'Berhasil memproses data potongan!');
        }

        if ($result) {
            return $this->generateFirst(periode: $periode, feature: 'potongan', successMessage: $result);
        }

        return $result;
    }

    public function getExportData(array $data): array
    {
        $exportData = $this->generateFirst(feature: 'potongan');
        $currentPeriode = $exportData['current_periode'] ?? null;

        $query = TrsPotongan::query()->with('anggota');

        if ($currentPeriode) {
            $query->where(TrsPotongan::FIELD_PERIODE, $currentPeriode);
        } else {
            $query->whereRaw('1 = 0');
        }

        $query->orderBy(TrsPotongan::FIELD_CREATED_AT, 'desc');
        $collection = $query->get();

        $data['table_detail'] = $collection;

        return $data;
    }
}
