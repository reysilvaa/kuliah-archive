<?php

namespace App\Http\Controllers;

use App\Helpers\Koperasi\Constants\EnumValues;
use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Helpers\Koperasi\ValidationHelper;
use App\Models\MstAnggota;
use App\Models\TrsCicilan;
use App\Models\TrsPotongan;
use App\Models\TrsShu;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ShuController extends MSJBaseController
{
    public function index($data)
    {
        $data = $this->initialize($data);
        $data = array_merge($data, $this->initializeTableLayout($data));

        $query = DB::table($data['tabel'])
            ->leftJoin(MstAnggota::TABLE, TrsShu::TABLE.'.'.TrsShu::FIELD_NIK, '=', MstAnggota::TABLE.'.'.MstAnggota::FIELD_NIK)
            ->select(TrsShu::TABLE.'.*', MstAnggota::TABLE.'.'.MstAnggota::FIELD_NAMA_LENGKAP.' as nama_anggota')
            ->orderBy(TrsShu::TABLE.'.'.TrsShu::FIELD_PERIODE, 'desc')
            ->orderBy(TrsShu::TABLE.'.'.TrsShu::FIELD_CREATED_AT, 'desc');

        $generateData = $this->generateFirst(
            $query,
            'shu',
            TrsShu::TABLE.'.'.TrsShu::FIELD_PERIODE,
            fn ($periode) => $this->formatPeriodeDisplay($periode)
        );

        $data = array_merge($data, $generateData);
        $query = $this->auth($data, null, $query);
        $collectionData = $query->get();

        $data['table_detail'] = $collectionData;

        $currentPeriod = now()->format('Y');
        $data['current_period'] = $currentPeriod;
        $data['shu_stats'] = [
            'total_shu_records' => TrsShu::where(TrsShu::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)->count(),
            'current_period_count' => TrsShu::where(TrsShu::FIELD_PERIODE, $currentPeriod)->where(TrsShu::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)->count(),
            'total_shu_amount' => TrsShu::where(TrsShu::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)->sum(TrsShu::FIELD_TOTAL_SHU),
            'active_periods' => TrsShu::where(TrsShu::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)->distinct(TrsShu::FIELD_PERIODE)->count(TrsShu::FIELD_PERIODE),
        ];
        $data['active_members_count'] = MstAnggota::where(MstAnggota::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)->count();

        $this->log('V', $data['dmenu'], 'Akses Menu SHU');

        return view($data['url'], $data);
    }

    public function add($data)
    {
        $data = $this->initialize($data);

        if (! $this->auth($data, 'add')) {
            return $this->error($data, 'Not Authorized!', 'add');
        }

        $data = array_merge($data, $this->initializeTableLayout($data));

        $data['anggota_options'] = MstAnggota::where(MstAnggota::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->orderBy(MstAnggota::FIELD_NAMA_LENGKAP)
            ->get([MstAnggota::FIELD_NIK, MstAnggota::FIELD_NAMA_LENGKAP.' as nama']);

        $data['persen_simpanan'] = EnumValues::get('shu_simpanan');
        $data['persen_bunga'] = EnumValues::get('shu_bunga');

        $this->log('V', $data['dmenu'], 'Akses Form Tambah SHU');

        return view($data['url'], $data);
    }

    public function store($data)
    {
        if (! $this->auth($data, 'store')) {
            return $this->error($data, 'Not Authorized!', 'store');
        }

        if (request('generate_action') == '1') {
            $validator = Validator::make(request()->all(), [
                'tahun' => 'required|integer|min:2020|max:'.(date('Y') + 5),
            ]);

            if ($validator->fails()) {
                $errorMessage = $validator->errors()->first();

                return redirect()->back()
                    ->withInput()
                    ->with('message', $errorMessage)
                    ->with('class', 'danger');
            }

            return $this->generateShu($data);
        }

        return $this->transaction(function () use ($data) {
            $validation = ValidationHelper::validate($data['dmenu']);
            if (! $validation['success']) {
                $errorMessage = $validation['errors']->first();

                return redirect()->back()
                    ->withInput()
                    ->with('message', $errorMessage)
                    ->with('class', 'danger');
            }
            $validated = $validation['data'];

            $periode = $validated['periode'];
            $nik = $validated['nik'];
            $simpananTotal = (float) $validated['simpanan_total'];
            $bungaTotal = (float) $validated['bunga_total'];
            $persenSimpanan = (float) $validated['hasil_persen_simpanan'];
            $persenBunga = (float) $validated['hasil_persen_bunga'];

            $existingShu = TrsShu::where(TrsShu::FIELD_PERIODE, $periode)
                ->where(TrsShu::FIELD_NIK, $nik)
                ->first();

            if ($existingShu) {
                throw new \Exception('SHU untuk periode '.$periode.' dan NIK '.$nik.' sudah ada');
            }

            $hasilPersenSimpanan = $simpananTotal * ($persenSimpanan / 100);
            $hasilPersenBunga = $bungaTotal * ($persenBunga / 100);
            $totalShu = $hasilPersenSimpanan + $hasilPersenBunga;

            TrsShu::create([
                TrsShu::FIELD_PERIODE => $periode,
                TrsShu::FIELD_NIK => $nik,
                TrsShu::FIELD_SIMPANAN_TOTAL => $simpananTotal,
                TrsShu::FIELD_BUNGA_TOTAL => $bungaTotal,
                TrsShu::FIELD_HASIL_PERSEN_SIMPANAN => $hasilPersenSimpanan,
                TrsShu::FIELD_HASIL_PERSEN_BUNGA => $hasilPersenBunga,
                TrsShu::FIELD_TOTAL_SHU => $totalShu,
                TrsShu::FIELD_ISACTIVE => KoperasiConstants::VALUE_ACTIVE,
                TrsShu::FIELD_USER_CREATE => $this->getUsername(),
            ]);
        }, $data, 'SHU berhasil ditambahkan');
    }

    public function show($data)
    {
        $data = $this->initialize($data);
        $data['tabel'] = TrsShu::TABLE;
        $data = array_merge($data, $this->initializeTableLayout($data));

        if (empty($data['idencrypt']) || $data['idencrypt'] === 'show') {
            return $this->error($data, 'ID parameter tidak ditemukan!');
        }

        $decryptResult = $this->decrypt($data['idencrypt']);
        if (! $decryptResult['success']) {
            return $this->error($data, $decryptResult['error']);
        }

        $keyParts = explode('|', $decryptResult['id']);
        if (count($keyParts) !== 2) {
            return $this->error($data, 'Format ID tidak valid - harus berupa periode|nik');
        }

        $periode = $keyParts[0];
        $nik = $keyParts[1];

        $shu = DB::table(TrsShu::TABLE)
            ->leftJoin(MstAnggota::TABLE, TrsShu::TABLE.'.'.TrsShu::FIELD_NIK, '=', MstAnggota::TABLE.'.'.MstAnggota::FIELD_NIK)
            ->leftJoin('users', MstAnggota::TABLE.'.user_id', '=', 'users.id')
            ->select(
                TrsShu::TABLE.'.*',
                MstAnggota::TABLE.'.'.MstAnggota::FIELD_NAMA_LENGKAP.' as nama_anggota',
                MstAnggota::TABLE.'.'.MstAnggota::FIELD_NO_TELP.' as telp',
                'users.email as email'
            )
            ->where(TrsShu::TABLE.'.'.TrsShu::FIELD_PERIODE, $periode)
            ->where(TrsShu::TABLE.'.'.TrsShu::FIELD_NIK, $nik)
            ->first();

        if (! $shu) {
            return $this->error($data, 'Data SHU tidak ditemukan');
        }

        $data['table_detail'] = $shu;
        $this->log('V', $data['dmenu'], 'Lihat Detail SHU - Periode: '.$periode.', NIK: '.$nik);

        return view($data['url'], $data);
    }

    public function edit($data)
    {
        $data = $this->initialize($data);
        $data = array_merge($data, $this->initializeTableLayout($data));

        $decryptResult = $this->decrypt($data['idencrypt']);
        if (! $decryptResult['success']) {
            return $this->redirect($data['url_menu'], $decryptResult['error'], 'error');
        }

        $keyParts = explode('|', $decryptResult['id']);
        if (count($keyParts) !== 2) {
            return $this->redirect($data['url_menu'], 'Format ID tidak valid', 'error');
        }

        $periode = $keyParts[0];
        $nik = $keyParts[1];

        $shu = TrsShu::where(TrsShu::FIELD_PERIODE, $periode)
            ->where(TrsShu::FIELD_NIK, $nik)
            ->first();

        if (! $shu) {
            return $this->redirect($data['url_menu'], 'Data SHU tidak ditemukan', 'error');
        }

        $data['shu'] = $shu;
        $data['anggota_options'] = MstAnggota::where(MstAnggota::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->orderBy(MstAnggota::FIELD_NAMA_LENGKAP)
            ->get([MstAnggota::FIELD_NIK, MstAnggota::FIELD_NAMA_LENGKAP.' as nama']);

        $this->log('V', $data['dmenu'], 'Akses Form Edit SHU - Periode: '.$periode.', NIK: '.$nik);

        return view($data['url'], $data);
    }

    public function update($data)
    {
        $decryptResult = $this->decrypt($data['idencrypt']);
        if (! $decryptResult['success']) {
            return $this->redirect($data['url_menu'], $decryptResult['error'], 'error');
        }

        $keyParts = explode('|', $decryptResult['id']);
        if (count($keyParts) !== 2) {
            return $this->redirect($data['url_menu'], 'Format ID tidak valid', 'error');
        }

        $originalPeriode = $keyParts[0];
        $originalNik = $keyParts[1];

        return $this->transaction(function () use ($originalPeriode, $originalNik, $data) {
            $validation = ValidationHelper::validate($data['dmenu']);
            if (! $validation['success']) {
                $errorMessage = $validation['errors']->first();

                return redirect()->back()
                    ->withInput()
                    ->with('message', $errorMessage)
                    ->with('class', 'danger');
            }
            $validated = $validation['data'];

            $periode = $validated['periode'];
            $nik = $validated['nik'];
            $simpananTotal = (float) $validated['simpanan_total'];
            $bungaTotal = (float) $validated['bunga_total'];
            $persenSimpanan = (float) $validated['hasil_persen_simpanan'];
            $persenBunga = (float) $validated['hasil_persen_bunga'];

            if (($periode !== $originalPeriode || $nik !== $originalNik)) {
                $existingShu = TrsShu::where(TrsShu::FIELD_PERIODE, $periode)
                    ->where(TrsShu::FIELD_NIK, $nik)
                    ->first();

                if ($existingShu) {
                    throw new \Exception('SHU untuk periode '.$periode.' dan NIK '.$nik.' sudah ada');
                }
            }

            $shu = TrsShu::where(TrsShu::FIELD_PERIODE, $originalPeriode)
                ->where(TrsShu::FIELD_NIK, $originalNik)
                ->first();

            if (! $shu) {
                throw new \Exception('Data SHU tidak ditemukan');
            }

            $hasilPersenSimpanan = $simpananTotal * ($persenSimpanan / 100);
            $hasilPersenBunga = $bungaTotal * ($persenBunga / 100);
            $totalShu = $hasilPersenSimpanan + $hasilPersenBunga;

            $shu->update([
                TrsShu::FIELD_PERIODE => $periode,
                TrsShu::FIELD_NIK => $nik,
                TrsShu::FIELD_SIMPANAN_TOTAL => $simpananTotal,
                TrsShu::FIELD_BUNGA_TOTAL => $bungaTotal,
                TrsShu::FIELD_HASIL_PERSEN_SIMPANAN => $hasilPersenSimpanan,
                TrsShu::FIELD_HASIL_PERSEN_BUNGA => $hasilPersenBunga,
                TrsShu::FIELD_TOTAL_SHU => $totalShu,
                TrsShu::FIELD_USER_UPDATE => $this->getUsername(),
            ]);
        }, $data, 'SHU berhasil diperbarui');
    }

    public function destroy($data)
    {
        if (! $this->auth($data, 'delete')) {
            return $this->error($data, 'Not Authorized!', 'delete');
        }

        $decryptResult = $this->decrypt($data['idencrypt']);
        if (! $decryptResult['success']) {
            return $this->redirect($data['url_menu'], $decryptResult['error'], 'error');
        }

        $keyParts = explode('|', $decryptResult['id']);
        if (count($keyParts) !== 2) {
            return $this->redirect($data['url_menu'], 'Format ID tidak valid', 'error');
        }

        $periode = $keyParts[0];
        $nik = $keyParts[1];

        return $this->transaction(function () use ($periode, $nik) {
            $shu = TrsShu::where(TrsShu::FIELD_PERIODE, $periode)
                ->where(TrsShu::FIELD_NIK, $nik)
                ->first();

            if (! $shu) {
                throw new \Exception('Data SHU tidak ditemukan');
            }

            $shu->update([
                TrsShu::FIELD_ISACTIVE => KoperasiConstants::VALUE_INACTIVE,
                TrsShu::FIELD_USER_UPDATE => $this->getUsername(),
            ]);
        }, $data, 'SHU berhasil dihapus');
    }

    public function generateShu($data)
    {
        $tahun = request('tahun', now()->format('Y'));
        $confirmRegenerate = request('confirm_regenerate', '0');

        $validator = Validator::make(request()->all(), [
            'tahun' => 'required|integer|min:2020|max:'.(date('Y') + 5),
        ]);

        if ($validator->fails()) {
            $errorMessage = $validator->errors()->first();

            return redirect()->back()
                ->withInput()
                ->with('message', $errorMessage)
                ->with('class', 'danger');
        }

        $activeMembers = MstAnggota::where(MstAnggota::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)->get();

        if ($activeMembers->isEmpty()) {
            return $this->redirect($data['url_menu'], 'Tidak ada anggota aktif untuk generate SHU', 'warning');
        }

        $existingCount = TrsShu::where(TrsShu::FIELD_PERIODE, $tahun)
            ->where(TrsShu::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->count();

        if ($existingCount > 0 && $confirmRegenerate !== '1') {
            return redirect()->back()
                ->with('confirm_regenerate', true)
                ->with('tahun', $tahun)
                ->with('existing_count', $existingCount);
        }

        $result = $this->transaction(function () use ($tahun, $activeMembers, $confirmRegenerate) {
            $persenSimpanan = EnumValues::get('shu_simpanan');
            $persenBunga = EnumValues::get('shu_bunga');
            $totalGenerated = 0;
            $totalUpdated = 0;

            foreach ($activeMembers as $anggota) {
                $simpananTotal = $this->calculateMemberSavingsYear($anggota->{MstAnggota::FIELD_NIK}, $tahun);
                $bungaTotal = $this->calculateMemberInterestYear($anggota->{MstAnggota::FIELD_NIK}, $tahun);

                $hasilPersenSimpanan = $simpananTotal * ($persenSimpanan / 100);
                $hasilPersenBunga = $bungaTotal * ($persenBunga / 100);
                $totalShu = $hasilPersenSimpanan + $hasilPersenBunga;

                $existingShu = TrsShu::where(TrsShu::FIELD_PERIODE, $tahun)
                    ->where(TrsShu::FIELD_NIK, $anggota->{MstAnggota::FIELD_NIK})
                    ->first();

                if ($existingShu && $confirmRegenerate === '1') {
                    $existingShu->update([
                        TrsShu::FIELD_SIMPANAN_TOTAL => $simpananTotal,
                        TrsShu::FIELD_BUNGA_TOTAL => $bungaTotal,
                        TrsShu::FIELD_HASIL_PERSEN_SIMPANAN => $hasilPersenSimpanan,
                        TrsShu::FIELD_HASIL_PERSEN_BUNGA => $hasilPersenBunga,
                        TrsShu::FIELD_TOTAL_SHU => $totalShu,
                        TrsShu::FIELD_USER_UPDATE => $this->getUsername(),
                    ]);
                    $totalUpdated++;
                } elseif (! $existingShu) {
                    TrsShu::create([
                        TrsShu::FIELD_PERIODE => $tahun,
                        TrsShu::FIELD_NIK => $anggota->{MstAnggota::FIELD_NIK},
                        TrsShu::FIELD_SIMPANAN_TOTAL => $simpananTotal,
                        TrsShu::FIELD_BUNGA_TOTAL => $bungaTotal,
                        TrsShu::FIELD_HASIL_PERSEN_SIMPANAN => $hasilPersenSimpanan,
                        TrsShu::FIELD_HASIL_PERSEN_BUNGA => $hasilPersenBunga,
                        TrsShu::FIELD_TOTAL_SHU => $totalShu,
                        TrsShu::FIELD_ISACTIVE => KoperasiConstants::VALUE_ACTIVE,
                        TrsShu::FIELD_USER_CREATE => $this->getUsername(),
                    ]);
                    $totalGenerated++;
                }
            }

            $message = "Generate SHU untuk tahun {$tahun} selesai.";
            if ($totalGenerated > 0) {
                $message .= " {$totalGenerated} record berhasil dibuat";
            }
            if ($totalUpdated > 0) {
                $message .= ($totalGenerated > 0 ? ',' : '')." {$totalUpdated} record berhasil diperbarui";
            }

            return $message;
        }, $data, 'Generate SHU berhasil');

        if ($result) {
            return $this->generateFirst(periode: $tahun, feature: 'shu', successMessage: $result);
        }

        return $result;
    }

    private function calculateMemberSavingsYear($nik, $tahun)
    {
        // Akumulasi simpanan dari awal hingga tahun yang diminta
        $savings = TrsPotongan::where(TrsPotongan::FIELD_NIK, $nik)
            ->where(TrsPotongan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->whereRaw('RIGHT('.TrsPotongan::FIELD_PERIODE.', 4) <= ?', [$tahun])
            ->sum(TrsPotongan::FIELD_SIMPANAN);

        return (float) $savings;
    }

    private function calculateMemberInterestYear($nik, $tahun)
    {
        $interest = TrsCicilan::where(TrsCicilan::FIELD_NIK, $nik)
            ->where(TrsCicilan::FIELD_PERIODE, 'like', '%'.$tahun)
            ->where(TrsCicilan::FIELD_ISBAYAR, KoperasiConstants::VALUE_PAID)
            ->where(TrsCicilan::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->sum(TrsCicilan::FIELD_BUNGA_RP);

        return (float) $interest;
    }

    public function getExportData(array $data): array
    {
        $query = DB::table($data['tabel'])
            ->leftJoin(MstAnggota::TABLE, TrsShu::TABLE.'.'.TrsShu::FIELD_NIK, '=', MstAnggota::TABLE.'.'.MstAnggota::FIELD_NIK)
            ->select(TrsShu::TABLE.'.*', MstAnggota::TABLE.'.'.MstAnggota::FIELD_NAMA_LENGKAP.' as nama_anggota')
            ->orderBy(TrsShu::TABLE.'.'.TrsShu::FIELD_PERIODE, 'desc')
            ->orderBy(TrsShu::TABLE.'.'.TrsShu::FIELD_CREATED_AT, 'desc');

        $collection = collect($query->get());

        $data['table_detail'] = $collection;

        return $data;
    }

    private function formatPeriodeDisplay(string $periode): string
    {
        return "Tahun {$periode}";
    }
}
