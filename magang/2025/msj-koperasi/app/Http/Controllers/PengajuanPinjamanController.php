<?php

namespace App\Http\Controllers;

use App\Helpers\Koperasi\Anggota\AnggotaHelper;
use App\Helpers\Koperasi\ApprovalHistoryHelper;
use App\Helpers\Koperasi\Constants\EnumValues;
use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Helpers\Koperasi\Generator\CicilanGenerator;
use App\Helpers\Koperasi\Generator\IdGenerator;
use App\Helpers\Koperasi\PaketHelper;
use App\Helpers\Koperasi\Pengajuan\ApprovalHelper;
use App\Helpers\Koperasi\Pengajuan\CalculationHelper;
use App\Helpers\Koperasi\Pengajuan\FormHelper;
use App\Helpers\Koperasi\Pengajuan\PinjamanRepositories;
use App\Helpers\Koperasi\Pengajuan\StatsHelper;
use App\Helpers\Koperasi\Pengajuan\TransferHelper;
use App\Helpers\Koperasi\Pengajuan\ValidationHelper;
use App\Helpers\Koperasi\ResponseHelper;
use App\Helpers\Koperasi\ValidationHelper as KoperasiValidationHelper;
use App\Models\TrsPinjaman;
use App\Rules\TopUpEligibilityRule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PengajuanPinjamanController extends MSJBaseController
{
    public function index($data)
    {
        $data = $this->initialize($data);
        $data = array_merge($data, $this->initializeTableLayout($data));

        $userRole = $data['user_login']->idroles ?? '';
        $isAdmin = in_array($userRole, array_keys(KoperasiConstants::ADMIN_ROLES));

        $userLevel = $isAdmin ? (KoperasiConstants::ADMIN_ROLES[$userRole]['level'] ?? null) : null;
        $username = $this->getUsername();

        $filters = [
            'bulan' => request('bulan'),
            'tahun' => request('tahun'),
            'status' => request('status'),
            'jenis_pengajuan' => request('jenis_pengajuan'),
        ];

        if ($userRole === KoperasiConstants::ROLE_ADMIN_TRANSFER) {
            $collectionData = PinjamanRepositories::getPinjamanForTransfer(request('search'), $filters);
            $stats = StatsHelper::getStatsForAdmin($userRole, 0, request('bulan'), request('tahun'));
        } elseif ($isAdmin && $userLevel !== null) {
            $collectionData = PinjamanRepositories::getPinjamanForApproval($userLevel, request('search'), $filters);
            $stats = StatsHelper::getStatsForAdmin($userRole, $userLevel, request('bulan'), request('tahun'));
        } else {
            $anggota = FormHelper::getMemberByUsername($username);
            $nik = $anggota ? $anggota->nik : null;

            if ($nik) {
                $collectionData = PinjamanRepositories::getPaginatedPinjamanForUser($nik, request('search'), $filters);
            } else {
                $collectionData = collect()->paginate(15);
            }

            $stats = StatsHelper::getStatsForUser($username);
        }

        $stats['sisa_paket'] = PaketHelper::get();

        $data['user_role_info'] = [
            'role' => $userRole,
            'is_admin' => $isAdmin,
            'username' => $this->getUsername(),
        ];

        $data['stats'] = $stats;
        $data['table_detail'] = $collectionData;

        $this->log('V', $data['dmenu'], 'Akses Menu Pengajuan Pinjaman');

        return view($data['url'], $data);
    }

    public function add($data)
    {
        $data = $this->initialize($data);

        if (! $this->auth($data, 'add')) {
            return $this->error($data, 'Not Authorized!', 'add');
        }

        $data = array_merge($data, $this->initializeTableLayout($data));
        if (! $data['table_primary']) {
            return $this->error($data, 'Table structure not found!');
        }

        $data = array_merge($data, FormHelper::getFormOptions());

        $userRole = $data['user_login']->idroles ?? '';
        $data['isAdmin'] = in_array($userRole, array_keys(KoperasiConstants::ADMIN_ROLES));

        if (! $data['isAdmin']) {
            $anggota = FormHelper::getMemberByUsername($this->getUsername());
            if ($anggota) {
                $data['currentAnggota'] = $anggota;
            }
        }

        $actualPaket = PaketHelper::get();
        $data['totalPaket'] = $data['isAdmin'] ? $actualPaket : min($actualPaket, 40);
        $data['actualPaket'] = $actualPaket;
        $data['nominalPerPaket'] = EnumValues::get('nominal_per_paket');

        $this->log('V', $data['dmenu'], 'Akses Form Tambah Pengajuan Pinjaman');

        return view($data['url'], $data);
    }

    public function store($data)
    {
        if (request()->has('approval_action') && request('approval_action') == '1') {
            $data['idencrypt'] = encrypt(request(TrsPinjaman::FIELD_NOMOR_PINJAMAN));

            return $this->approval($data);
        }

        if (request()->has('transfer_action') && request('transfer_action') == '1') {
            $data['idencrypt'] = encrypt(request(TrsPinjaman::FIELD_NOMOR_PINJAMAN));

            return $this->processTransfer($data);
        }

        if (request()->has('reupload_action') && request('reupload_action') == '1') {
            $data['idencrypt'] = encrypt(request(TrsPinjaman::FIELD_NOMOR_PINJAMAN));

            return $this->processReuploadTransfer($data);
        }

        if (! $this->auth($data, 'store')) {
            return $this->error($data, 'Not Authorized!', 'store');
        }

        try {
            $nomorPinjaman = IdGenerator::generate('pinjaman');
            request()->merge([TrsPinjaman::FIELD_NOMOR_PINJAMAN => $nomorPinjaman]);

            $userRole = $data['user_login']->idroles ?? null;

            if ($userRole && ! in_array($userRole, array_keys(KoperasiConstants::ADMIN_ROLES))) {
                $anggota = FormHelper::getMemberByUsername($this->getUsername());
                if (! $anggota) {
                    return redirect()->back()
                        ->withInput()
                        ->with('message', 'Data anggota tidak ditemukan untuk user ini. Silakan hubungi administrator.')
                        ->with('class', 'danger');
                }
                request()->merge(['nik' => $anggota->nik]);
            }

            // Validasi menggunakan ValidationHelper
            if (isset(request()->all()['nik'])) {
                $nik = request('nik');
                $jenisPengajuan = request('jenis_pengajuan');

                // 1. Validasi eligibility (cek pending/approved waiting transfer/active loan)
                // isAdmin dideteksi otomatis dari auth user
                $eligibilityCheck = ValidationHelper::validateNewApplicationEligibility($nik);

                if (! $eligibilityCheck['eligible']) {
                    return redirect()->back()
                        ->withInput()
                        ->with('message', $eligibilityCheck['message'])
                        ->with('class', 'danger');
                }

                // 2. Validasi TopUpEligibilityRule (cek kelayakan top-up)
                // isAdmin dideteksi otomatis dari auth user di dalam Rule
                $topUpCheck = ValidationHelper::validateTopUpEligibility(
                    $nik,
                    $jenisPengajuan
                );

                if (! $topUpCheck['eligible']) {
                    return redirect()->back()
                        ->withInput()
                        ->with('message', $topUpCheck['message'])
                        ->with('class', 'danger');
                }

                // 3. Validasi nominal pinjaman vs sisa cicilan (hanya saat submit)
                // isAdmin dideteksi otomatis dari auth user di dalam Rule
                $nominalPinjaman = (float) request('nominal_pinjaman', 0);
                $applicationTypeCheck = PinjamanRepositories::determineApplicationTypeForCalculation(
                    $nik,
                    null, // excludeLoanNumber
                    true, // validateNominal = true (validasi saat submit)
                    $nominalPinjaman
                );

                if (! $applicationTypeCheck['success']) {
                    return redirect()->back()
                        ->withInput()
                        ->with('message', $applicationTypeCheck['message'])
                        ->with('class', 'danger');
                }
            }

            $validation = KoperasiValidationHelper::validate($data['dmenu'], null, []);
            if (! $validation['success']) {
                $errorMessage = $validation['errors']->first();

                return redirect()->back()
                    ->withInput()
                    ->with('message', $errorMessage)
                    ->with('class', 'danger');
            }
            $validated = $validation['data'];

            return $this->transaction(function () use ($validated, $nomorPinjaman, $userRole) {

                $result = PinjamanRepositories::create($validated, $this->getUsername(), $userRole);

                $isAnggota = $userRole && ! in_array($userRole, array_keys(KoperasiConstants::ADMIN_ROLES));
                if ($isAnggota) {
                    $loanData = TrsPinjaman::with('anggota')
                        ->where(TrsPinjaman::FIELD_NOMOR_PINJAMAN, $nomorPinjaman)
                        ->first();
                    if ($loanData) {
                        session([
                            'show_perjanjian_popup' => true,
                            'perjanjian_data' => [
                                'nomor_pinjaman' => $nomorPinjaman,
                                'nik' => $loanData->{TrsPinjaman::FIELD_NIK},
                                'nama_anggota' => $loanData->anggota->nama_lengkap ?? '-',
                                'alamat' => $loanData->anggota->alamat ?? '-',
                                'nominal_pinjaman' => $loanData->{TrsPinjaman::FIELD_NOMINAL_PINJAMAN},
                                'nominal_pinjaman_text' => \App\Helpers\Format_Helper::terbilang($loanData->{TrsPinjaman::FIELD_NOMINAL_PINJAMAN}),
                                'tenor_pinjaman' => $loanData->{TrsPinjaman::FIELD_TENOR_PINJAMAN},
                                'tenor_bulan' => $loanData->{TrsPinjaman::FIELD_TENOR_PINJAMAN},
                                'tanggal_pengajuan' => $loanData->{TrsPinjaman::FIELD_TANGGAL_PENGAJUAN},
                                'periode_pencairan' => $loanData->{TrsPinjaman::FIELD_PERIODE},
                            ],
                        ]);
                    }
                }

                return 'Pengajuan Pinjaman berhasil ditambahkan dengan nomor: '.$nomorPinjaman;
            }, $data, 'Pengajuan Pinjaman berhasil ditambahkan');
        } catch (\Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('message', $e->getMessage())
                ->with('class', 'danger');
        }
    }

    public function show($data)
    {
        $data = $this->initialize($data);
        $data['tabel'] = TrsPinjaman::TABLE;
        $data = array_merge($data, $this->initializeTableLayout($data));

        if (empty($data['idencrypt']) || $data['idencrypt'] === 'show') {
            return $this->error($data, 'ID parameter tidak ditemukan!');
        }

        $decryptResult = $this->decrypt($data['idencrypt']);
        if (! $decryptResult['success']) {
            return $this->error($data, $decryptResult['error']);
        }

        $record = TrsPinjaman::where(TrsPinjaman::FIELD_NOMOR_PINJAMAN, $decryptResult['id'])->first();
        if (! $record) {
            return $this->error($data, 'Data pengajuan pinjaman tidak ditemukan!');
        }

        $data['table_detail'] = $record;
        $data['bungaRate'] = EnumValues::get('bunga_per_bulan');

        if ($record->{TrsPinjaman::FIELD_NOMINAL_PINJAMAN} && $record->{TrsPinjaman::FIELD_TENOR_PINJAMAN}) {
            $data['breakdownCicilan'] = CalculationHelper::getBreakdownCicilan(
                (float) $record->{TrsPinjaman::FIELD_NOMINAL_PINJAMAN},
                (int) $record->{TrsPinjaman::FIELD_TENOR_PINJAMAN}
            );
        }

        $transferFields = ['nominal_transfer', 'bukti_transfer', 'tanggal_transfer'];
        $data['table_header_transfer'] = DB::table('sys_table')
            ->where('gmenu', $data['gmenuid'])
            ->where('dmenu', $data['dmenu'])
            ->whereIn('field', $transferFields)
            ->orderBy('urut')
            ->get();

        $rawApprovalHistory = DB::table('sys_log')
            ->leftJoin('users', 'users.username', '=', 'sys_log.username')
            ->select([
                'sys_log.*',
                'users.firstname',
                'users.lastname',
            ])
            ->where('sys_log.dmenu', $data['dmenu'])
            ->where('sys_log.description', 'like', "%{$record->{TrsPinjaman::FIELD_NOMOR_PINJAMAN}}%")
            ->whereIn('sys_log.tipe', ['A', 'U'])
            ->orderBy('sys_log.created_at', 'desc')
            ->get();

        $data['approval_history'] = ApprovalHistoryHelper::format($rawApprovalHistory);

        $userRole = $data['user_login']->idroles ?? '';
        $data['canTransfer'] = $userRole === KoperasiConstants::ROLE_ADMIN_TRANSFER &&
                              ValidationHelper::canBeTransferred($record);

        if ($data['canTransfer']) {
            $data['nominalPencairan'] = $record->{TrsPinjaman::FIELD_NOMINAL_PINJAMAN};
            $data['sisaCicilan'] = 0;

            if ($record->{TrsPinjaman::FIELD_JENIS_PENGAJUAN} === KoperasiConstants::JENIS_PENGAJUAN_TOP_UP) {
                $sisaCicilan = DB::table('trs_cicilan')
                    ->where('nik', $record->{TrsPinjaman::FIELD_NIK})
                    ->where('isbayar', '0')
                    ->where('isactive', '1')
                    ->sum('total_angsuran');

                $data['sisaCicilan'] = $sisaCicilan;
                $data['nominalPencairan'] = max(0, $record->{TrsPinjaman::FIELD_NOMINAL_PINJAMAN} - $sisaCicilan);
            }
        }

        // Load cicilan belum bayar untuk pengajuan top up
        $data['cicilanBelumBayar'] = [];
        $data['nomorPinjamanSebelumnya'] = null;
        if ($record->{TrsPinjaman::FIELD_JENIS_PENGAJUAN} === KoperasiConstants::JENIS_PENGAJUAN_TOP_UP) {
            // Cari pinjaman sebelumnya yang masih aktif
            $pinjamanSebelumnya = TrsPinjaman::where(TrsPinjaman::FIELD_NIK, $record->{TrsPinjaman::FIELD_NIK})
                ->where(TrsPinjaman::FIELD_NOMOR_PINJAMAN, '!=', $record->{TrsPinjaman::FIELD_NOMOR_PINJAMAN})
                ->where(TrsPinjaman::FIELD_STATUS, KoperasiConstants::STATUS_TRANSFERRED)
                ->where('isactive', '1')
                ->orderBy('created_at', 'desc')
                ->first();

            if ($pinjamanSebelumnya) {
                $data['nomorPinjamanSebelumnya'] = $pinjamanSebelumnya->{TrsPinjaman::FIELD_NOMOR_PINJAMAN};
                
                // Ambil semua cicilan dari pinjaman sebelumnya untuk menghitung saldo awal
                $allCicilan = DB::table('trs_cicilan')
                    ->where('nomor_pinjaman', $pinjamanSebelumnya->{TrsPinjaman::FIELD_NOMOR_PINJAMAN})
                    ->where('isactive', '1')
                    ->orderBy('angsuran_ke', 'asc')
                    ->get();

                $nominalPinjaman = (float) $pinjamanSebelumnya->{TrsPinjaman::FIELD_NOMINAL_PINJAMAN};
                
                // Filter dan transform cicilan yang belum dibayar
                $data['cicilanBelumBayar'] = $allCicilan
                    ->filter(fn($c) => $c->isbayar != '1')
                    ->map(function ($cicilan) use ($allCicilan, $nominalPinjaman) {
                        // Hitung saldo awal = nominal pinjaman - total pokok yang sudah dibayar sebelum cicilan ini
                        $totalPokokTerbayar = $allCicilan
                            ->filter(fn($c) => $c->angsuran_ke < $cicilan->angsuran_ke && $c->isbayar == '1')
                            ->sum('nominal_pokok');

                        return [
                            'angsuran_ke' => $cicilan->angsuran_ke,
                            'tanggal_jatuh_tempo' => $cicilan->periode,
                            'saldo_awal' => max(0, $nominalPinjaman - $totalPokokTerbayar),
                            'angsuran_pokok' => (float) $cicilan->nominal_pokok,
                            'angsuran_bunga' => (float) $cicilan->bunga_rp,
                            'total_angsuran' => (float) $cicilan->total_angsuran,
                            'status_bayar' => $cicilan->isbayar == '1' ? 'lunas' : 'belum_bayar',
                        ];
                    })
                    ->values()
                    ->toArray();
            }
        }

        $this->log('V', $data['dmenu'], 'Akses Detail Pengajuan Pinjaman');

        return view($data['url'], $data);
    }

    public function edit($data)
    {
        $data = $this->initialize($data);
        $data = array_merge($data, $this->initializeTableLayout($data));

        if (empty($data['idencrypt']) || $data['idencrypt'] === 'edit') {
            return $this->error($data, 'ID parameter tidak ditemukan untuk edit!');
        }

        $decryptResult = $this->decrypt($data['idencrypt']);
        if (! $decryptResult['success']) {
            return $this->error($data, $decryptResult['error']);
        }

        $record = TrsPinjaman::where(TrsPinjaman::FIELD_NOMOR_PINJAMAN, $decryptResult['id'])->first();
        if (! $record) {
            return $this->error($data, 'Data pengajuan pinjaman tidak ditemukan!');
        }

        $data['table_detail'] = $record;
        $data = array_merge($data, FormHelper::getFormOptions());

        $userRole = $data['user_login']->idroles ?? '';
        $data['isAdmin'] = in_array($userRole, array_keys(KoperasiConstants::ADMIN_ROLES));

        // Tambahkan logika edit permission
        $data['canEdit'] = PinjamanRepositories::canEditPinjaman($record, $userRole);
        $data['editableFields'] = PinjamanRepositories::getEditableFields();
        $data['user_role'] = $userRole;

        $actualPaket = PaketHelper::get();
        $data['totalPaket'] = $data['isAdmin'] ? $actualPaket : min($actualPaket, 40);
        $data['actualPaket'] = $actualPaket;
        $data['nominalPerPaket'] = EnumValues::get('nominal_per_paket');

        $this->log('V', $data['dmenu'], 'Akses Form Edit Pengajuan Pinjaman');

        return view($data['url'], $data);
    }

    public function update($data)
    {
        if (! $this->auth($data, 'update')) {
            return $this->error($data, 'Not Authorized!', 'update');
        }

        $decryptResult = $this->decrypt($data['idencrypt']);
        if (! $decryptResult['success']) {
            return $this->redirect($data['url_menu'], $decryptResult['error'], 'error');
        }

        return $this->transaction(function () use ($decryptResult, $data) {
            $pinjaman = PinjamanRepositories::findByNumber($decryptResult['id']);
            if (! $pinjaman) {
                throw new \Exception('Pinjaman tidak ditemukan');
            }

            // Validasi edit permission
            $userRole = $data['user_login']->idroles ?? '';
            if (! PinjamanRepositories::canEditPinjaman($pinjaman, $userRole)) {
                throw new \Exception('Anda tidak memiliki permission untuk mengedit pengajuan ini');
            }

            $validation = KoperasiValidationHelper::validate($data['dmenu'], $decryptResult['id']);
            if (! $validation['success']) {
                throw new \Exception('Validasi gagal: '.$validation['errors']->first());
            }
            $validated = $validation['data'];

            return PinjamanRepositories::update($pinjaman, $validated, $this->getUsername());
        }, $data, 'Pengajuan Pinjaman berhasil diubah!');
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

        return $this->transaction(function () use ($decryptResult) {
            $pinjaman = PinjamanRepositories::findByNumber($decryptResult['id']);
            if (! $pinjaman) {
                throw new \Exception('Pinjaman tidak ditemukan');
            }

            PinjamanRepositories::delete($pinjaman, $this->getUsername());
        }, $data, 'Pengajuan Pinjaman berhasil dihapus!');
    }

    public function processTransfer($data)
    {
        $decryptResult = $this->decrypt($data['idencrypt']);
        if (! $decryptResult['success']) {
            return $this->redirect(null, $decryptResult['error'], 'danger');
        }

        $userRole = $data['user_login']->idroles;
        if ($userRole !== KoperasiConstants::ROLE_ADMIN_TRANSFER) {
            return $this->redirect(null, 'Anda tidak memiliki akses untuk melakukan transfer', 'danger');
        }

        Validator::validate(request()->all(), [
            'bukti_transfer' => 'required|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'nominal_transfer' => 'required|numeric|min:0',
        ]);

        $pengajuan = PinjamanRepositories::findByNumber($decryptResult['id']);
        if (! $pengajuan) {
            return $this->redirect(null, 'Data pengajuan tidak ditemukan', 'danger');
        }

        if (! ValidationHelper::canBeTransferred($pengajuan)) {
            return $this->redirect(null, 'Pengajuan tidak dapat ditransfer', 'danger');
        }

        return $this->transaction(function () use ($pengajuan, $data) {
            $transferResult = TransferHelper::confirmTransfer($pengajuan, request()->all(), $this->getUsername());

            $nominalTransfer = (float) request('nominal_transfer', 0);
            $transferType = $pengajuan->{TrsPinjaman::FIELD_JENIS_PENGAJUAN} === KoperasiConstants::JENIS_PENGAJUAN_TOP_UP ? 'Top Up' : 'Pinjaman Baru';

            $this->log('T', $data['dmenu'], "Transfer Confirmed ({$transferType}): ".$pengajuan->{TrsPinjaman::FIELD_NOMOR_PINJAMAN}.' - Nominal: '.number_format($nominalTransfer));

            return 'Bukti transfer berhasil diupload! Nominal: Rp '.number_format($nominalTransfer, 0, ',', '.')
                .($transferResult['top_up_result'] && $transferResult['top_up_result']['updated_count'] > 0
                    ? ' (Top Up - Sisa cicilan otomatis lunas: '.$transferResult['top_up_result']['updated_count'].' cicilan)'
                    : '');
        }, $data, 'Transfer berhasil diproses');
    }

    public function processReuploadTransfer($data)
    {
        $decryptResult = $this->decrypt($data['idencrypt']);
        if (! $decryptResult['success']) {
            return $this->redirect(null, $decryptResult['error'], 'danger');
        }

        $userRole = $data['user_login']->idroles;
        if ($userRole !== KoperasiConstants::ROLE_ADMIN_TRANSFER) {
            return $this->redirect(null, 'Anda tidak memiliki akses untuk upload ulang bukti transfer', 'danger');
        }

        // Validasi file upload
        Validator::validate(request()->all(), [
            'kesalahan_bukti_transfer' => 'required|file|mimes:jpg,jpeg,png|max:2048',
        ]);

        $pengajuan = PinjamanRepositories::findByNumber($decryptResult['id']);
        if (! $pengajuan) {
            return $this->redirect(null, 'Data pengajuan tidak ditemukan', 'danger');
        }

        return $this->transaction(function () use ($pengajuan, $data) {
            $reuploadResult = TransferHelper::reuploadBuktiTransfer(
                $pengajuan,
                request()->all(),
                $this->getUsername()
            );

            // Log ke syslog
            $this->log(
                'U',
                $data['dmenu'],
                'Reupload Bukti Transfer: '.$pengajuan->{TrsPinjaman::FIELD_NOMOR_PINJAMAN}.
                ' - File: '.($reuploadResult['file_path'] ?? 'unknown').
                ' - Tanggal: '.($reuploadResult['uploaded_at'] ?? 'unknown')
            );

            return $reuploadResult['message'].' pada tanggal '.$reuploadResult['uploaded_at'];
        }, $data, 'Upload ulang bukti transfer berhasil');
    }

    public function calculate()
    {
        try {
            $nik = request('nik');
            $nominalPinjaman = (float) request('nominal_pinjaman', 0);
            $tenorBulan = (int) request('tenor_pinjaman');
            $nomorPinjamanCurrent = request('nomor_pinjaman');

            if (! $nik) {
                return ResponseHelper::json(false, 'NIK diperlukan');
            }

            if (! $nominalPinjaman || ! $tenorBulan) {
                return ResponseHelper::json(false, 'Parameter tidak lengkap');
            }

            $applicationTypeResult = PinjamanRepositories::determineApplicationTypeForCalculation(
                $nik,
                $nomorPinjamanCurrent,
                false, // validateNominal = false (tidak validasi saat preview)
                null   // nominalPinjaman tidak perlu
            );

            if (! $applicationTypeResult['success']) {
                return ResponseHelper::json(false, $applicationTypeResult['message']);
            }

            $applicationType = $applicationTypeResult['data'];
            $jenisPerhitungan = $applicationType['jenis_perhitungan'];
            $sisaCicilan = $applicationType['sisa_cicilan'];
            $debugInfo = $applicationType['debug_info'];

            // Langsung kirim tenor dalam bulan (integer)
            $loanData = CicilanGenerator::calculate(null, $nominalPinjaman, $tenorBulan, true);

            $totalBunga = $loanData['total_bunga'];
            $totalPinjaman = $loanData['grand_total'];
            $tenorBulan = $loanData['tenor_bulan'];
            $pokokPerBulan = $loanData['pokok_per_bulan'];
            $bungaPerBulan = $loanData['bunga_per_bulan'];
            $totalAngsuran = $loanData['total_angsuran'];
            $jadwalCicilan = $loanData['jadwal_cicilan'] ?? [];
            $bungaRate = EnumValues::get('bunga_per_bulan') / 100;

            $nominalPencairan = max(0, $nominalPinjaman - $sisaCicilan);

            $responseData = [
                'jenis_perhitungan' => $jenisPerhitungan,
                'nominal_pinjaman' => $nominalPinjaman,
                'bunga_pinjaman' => $totalBunga,
                'total_pinjaman' => $totalPinjaman,
                'tenor_bulan' => $tenorBulan,
                'pokok_per_bulan' => $pokokPerBulan,
                'bunga_per_bulan' => $bungaPerBulan,
                'total_angsuran' => $totalAngsuran,
                'total_bunga' => $totalBunga,
                'bunga_rate' => $bungaRate,
                'jadwal_cicilan' => $jadwalCicilan,
                'rumus_info' => $loanData['rumus_info'] ?? [],
                'sisa_cicilan' => $sisaCicilan,
                'sisa_cicilan_formatted' => 'Rp '.number_format($sisaCicilan, 0, ',', '.'),
                'nominal_pencairan' => $nominalPencairan,
                'nominal_pencairan_formatted' => 'Rp '.number_format($nominalPencairan, 0, ',', '.'),
            ];

            return ResponseHelper::json(true, 'Calculation successful', $responseData);
        } catch (\Exception $e) {
            return ResponseHelper::json(false, 'Terjadi kesalahan: '.$e->getMessage());
        }
    }

    public function approval($data, $id = null)
    {
        $decryptResult = $this->decrypt($data['idencrypt']);
        if (! $decryptResult['success']) {
            return $this->redirect(null, $decryptResult['error'], 'danger');
        }

        if (! $this->auth($data, 'approval')) {
            return $this->redirect(null, 'Anda tidak memiliki akses untuk melakukan approval', 'danger');
        }

        $validator = Validator::make(request()->all(), [
            'action' => 'required|in:approve,reject',
            'catatan_approval' => 'required_if:action,reject|nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            $errorMessage = $validator->errors()->first();

            return redirect()->back()
                ->withInput()
                ->with('message', $errorMessage)
                ->with('class', 'danger');
        }

        $pengajuan = PinjamanRepositories::findByNumber($decryptResult['id']);
        if (! $pengajuan) {
            return $this->redirect(null, 'Data pengajuan tidak ditemukan', 'danger');
        }

        return $this->transaction(function () use ($pengajuan, $data, $decryptResult) {
            $userRole = $data['user_login']->idroles;
            $username = $this->getUsername();

            $note = request('catatan_approval') ?? '';

            if (request('action') === 'approve') {
                $approvalResult = ApprovalHelper::approve($pengajuan, $userRole, $username, $note);
            } else {
                $approvalResult = ApprovalHelper::reject($pengajuan, $userRole, $username, $note);
            }

            if ($approvalResult['data']['is_final'] && request('action') === 'approve') {
                $updatedPengajuan = PinjamanRepositories::findByNumber($decryptResult['id']);
                if ($updatedPengajuan) {
                    $this->generateCicilanSchedule($updatedPengajuan, $data, $approvalResult);
                }
            }

            $action = request('action') === 'approve' ? 'disetujui' : 'ditolak';
            $catatan = request('catatan_approval', '');
            $logMessage = "Pengajuan Pinjaman {$pengajuan->{TrsPinjaman::FIELD_NOMOR_PINJAMAN}} {$action} oleh {$username}";
            if ($catatan) {
                $logMessage .= " - Catatan: {$catatan}";
            }
            $this->log('A', $data['dmenu'], $logMessage);

            return $approvalResult['message'];
        }, $data, request('action') === 'approve' ? 'Pengajuan berhasil disetujui' : 'Pengajuan berhasil ditolak');
    }

    private function generateCicilanSchedule($pengajuan, $data, &$approvalResult)
    {
        $cicilanResult = CicilanGenerator::generate(
            $pengajuan->{TrsPinjaman::FIELD_NOMOR_PINJAMAN},
            $pengajuan->{TrsPinjaman::FIELD_NIK},
            $this->getUsername()
        );

        if ($cicilanResult['success']) {
            $totalCicilan = $cicilanResult['data']['total_cicilan'] ?? 0;
            $this->log('C', $data['dmenu'], 'Cicilan Generated & Saved: '.$pengajuan->{TrsPinjaman::FIELD_NOMOR_PINJAMAN}.' ('.$totalCicilan.' cicilan)');
            $approvalResult['cicilan_generated'] = true;
            $approvalResult['total_cicilan'] = $totalCicilan;
        } else {
            $this->log('E', $data['dmenu'], 'Failed to generate cicilan: '.$pengajuan->{TrsPinjaman::FIELD_NOMOR_PINJAMAN}.' - '.$cicilanResult['message']);
            $approvalResult['cicilan_generated'] = false;
            $approvalResult['cicilan_error'] = $cicilanResult['message'];
        }
    }

    public function getLoanDetail($nomorPinjaman)
    {
        try {
            $pinjaman = TrsPinjaman::where(TrsPinjaman::FIELD_NOMOR_PINJAMAN, $nomorPinjaman)->first();

            if (! $pinjaman) {
                return ResponseHelper::json(false, 'Pinjaman tidak ditemukan');
            }

            $jadwalCicilan = CicilanGenerator::calculate(null, $pinjaman->{TrsPinjaman::FIELD_NOMINAL_PINJAMAN}, $pinjaman->{TrsPinjaman::FIELD_TENOR_PINJAMAN});

            $responseData = [
                'pinjaman' => $pinjaman,
                'calculations' => [
                    'tenor_bulan' => $jadwalCicilan['tenor_bulan'],
                    'pokok_per_bulan' => $jadwalCicilan['pokok_per_bulan'],
                    'bunga_per_bulan' => $jadwalCicilan['bunga_per_bulan'],
                    'bunga_rate' => $jadwalCicilan['bunga_rate'],
                ],
                'jadwal_cicilan' => $jadwalCicilan,
                'ringkasan' => [
                    'total_pokok' => $jadwalCicilan['total_pokok'],
                    'total_bunga' => $jadwalCicilan['total_bunga'],
                    'grand_total' => $jadwalCicilan['grand_total'],
                ],
            ];

            return ResponseHelper::json(true, 'Success', $responseData);
        } catch (\Exception $e) {
            return ResponseHelper::json(false, 'Terjadi kesalahan: '.$e->getMessage());
        }
    }

    public function checkJenisPengajuan()
    {
        try {
            $nik = request('nik') ?: request(TrsPinjaman::FIELD_NIK);

            if (! $nik) {
                return ResponseHelper::json(false, 'NIK anggota harus diisi');
            }

            $eligibilityData = CalculationHelper::determineApplicationType($nik);

            // Tambahkan data anggota untuk join fields
            $anggota = AnggotaHelper::get($nik);
            if ($anggota) {
                $eligibilityData['anggota_info'] = [
                    'nama_lengkap' => $anggota->nama_lengkap,
                    'departemen' => $anggota->departemen,
                    'jabatan' => $anggota->jabatan,
                ];
            }

            return ResponseHelper::json(true, 'Sukses', $eligibilityData);
        } catch (\Exception $e) {
            return ResponseHelper::json(false, 'Terjadi kesalahan: '.$e->getMessage());
        }
    }

    public function getExportData(array $data): array
    {
        $userRole = $data['user_login']->idroles ?? '';
        $username = $this->getUsername();
        $isAdmin = in_array($userRole, array_keys(KoperasiConstants::ADMIN_ROLES));

        if ($isAdmin) {
            $userLevel = KoperasiConstants::ADMIN_ROLES[$userRole]['level'] ?? null;
            if ($userLevel !== null) {
                $collection = PinjamanRepositories::getPinjamanForApproval($userLevel);
            } else {
                $collection = collect();
            }
        } else {
            $anggota = FormHelper::getMemberByUsername($username);
            $collection = $anggota ? PinjamanRepositories::getUserActivePinjaman($anggota->nik) : collect();
        }

        $collection->load(['anggota' => function ($query) {
            $query->select('nik', 'nama_lengkap');
        }]);

        $mappedCollection = $collection->map(function ($pinjaman) {
            $pinjamanArray = $pinjaman->toArray();
            if ($pinjaman->anggota) {
                $pinjamanArray['nama_lengkap'] = $pinjaman->anggota->nama_lengkap;
            } else {
                $pinjamanArray['nama_lengkap'] = null;
            }

            return (object) $pinjamanArray;
        });

        $data['table_detail'] = $mappedCollection;

        return $data;
    }
}
