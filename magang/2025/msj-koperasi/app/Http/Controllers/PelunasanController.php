<?php

namespace App\Http\Controllers;

use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Helpers\Koperasi\Pelunasan\PelunasanCalculator;
use App\Helpers\Koperasi\Pelunasan\PelunasanProcessor;
use App\Helpers\Koperasi\Pelunasan\PelunasanRepositories;
use App\Helpers\Koperasi\Pelunasan\PelunasanValidator;
use App\Models\TrsPelunasan;
use Illuminate\Support\Facades\Validator;

class PelunasanController extends MSJBaseController
{
    public function index($data)
    {
        $data = $this->initialize($data);
        $data = array_merge($data, $this->initializeTableLayout($data));

        $search = request('search');

        $data['list'] = PelunasanRepositories::getPelunasanForAdmin($search);

        $data['stats'] = PelunasanRepositories::getStatistics($search);

        $this->log('R', $data['dmenu'], 'Pelunasan List Accessed');

        return view($data['url'], $data);
    }

    public function add($data)
    {
        $data = $this->initialize($data);

        if (! $this->auth($data, 'add')) {
            return $this->error($data, 'Not Authorized!', 'add');
        }

        $data = array_merge($data, $this->initializeTableLayout($data));

        $data['pinjaman_options'] = PelunasanRepositories::getEligibleLoansForAdmin();

        $this->log('R', $data['dmenu'], 'Pelunasan Add Form Accessed');

        return view($data['url'], $data);
    }

    public function store($data)
    {
        if (request()->has('approval_action') && request('approval_action') == '1') {
            return $this->approval($data);
        }

        if (! $this->auth($data, 'store')) {
            return $this->error($data, 'Not Authorized!', 'store');
        }

        return $this->transaction(function () {

            $validator = Validator::make(request()->all(), PelunasanValidator::getStoreValidationRules());

            if ($validator->fails()) {
                throw new \Exception('Data tidak valid: '.$validator->errors()->first());
            }

            $pinjamanRef = explode('|', request('pinjaman_ref'));
            if (count($pinjamanRef) != 2) {
                throw new \Exception('Format referensi pinjaman tidak valid');
            }

            $nomorPinjaman = $pinjamanRef[0];
            $nik = $pinjamanRef[1];

            PelunasanValidator::validatePinjamanForPelunasan($nomorPinjaman, $nik);
            PelunasanValidator::validateHasUnpaidCicilan($nomorPinjaman, $nik);
            PelunasanValidator::validateNoExistingPelunasan($nomorPinjaman, $nik);

            $idTransaksi = PelunasanProcessor::generatePelunasanId();
            $periodePelunasan = PelunasanProcessor::getPeriodePelunasan($nomorPinjaman, $nik);

            $pelunasanData = [
                TrsPelunasan::FIELD_ID_TRANSAKSI => $idTransaksi,
                TrsPelunasan::FIELD_NOMOR_PINJAMAN => $nomorPinjaman,
                TrsPelunasan::FIELD_NIK => $nik,
                TrsPelunasan::FIELD_PERIODE => $periodePelunasan,
                TrsPelunasan::FIELD_NOMINAL => request('nominal'),
                TrsPelunasan::FIELD_BUKTI => request('bukti'),
                TrsPelunasan::FIELD_STS => 'pending',
            ];

            PelunasanRepositories::create($pelunasanData, $this->getUsername());

            return 'Pengajuan pelunasan berhasil disimpan! Nomor: '.$nomorPinjaman;
        }, $data, 'Pengajuan pelunasan berhasil disimpan');
    }

    public function show($data)
    {
        $data = $this->initialize($data);
        $data = array_merge($data, $this->initializeTableLayout($data));

        $decryptResult = $this->decrypt($data['idencrypt']);
        if (! $decryptResult['success']) {
            return $this->error($data, $decryptResult['error']);
        }

        $id = $decryptResult['id'];

        $pelunasan = PelunasanRepositories::getPelunasanWithDetails($id);

        if ($pelunasan) {
            $cicilanData = PelunasanRepositories::getCicilanData(
                $pelunasan->{TrsPelunasan::FIELD_NOMOR_PINJAMAN},
                $pelunasan->{TrsPelunasan::FIELD_NIK}
            );

            $perhitunganPelunasan = PelunasanCalculator::calculatePelunasanDetails($cicilanData);

            $list = $pelunasan;
            $list->cicilan_data = $cicilanData;
            $list->perhitungan = $perhitunganPelunasan;

            $data['list'] = $list;

            $data['approval_history'] = \App\Helpers\Koperasi\Pelunasan\PelunasanHelper::getApprovalHistoryCollection(
                $pelunasan->{TrsPelunasan::FIELD_NOMOR_PINJAMAN},
                $data['dmenu']
            );

            $this->log('R', $data['dmenu'], 'Pelunasan Show: '.$id);

            return view($data['url'], $data);
        }

        return $this->error($data, 'Data pelunasan tidak ditemukan');
    }

    public function approval($data)
    {
        if (request()->has('id_transaksi')) {
            $id = request('id_transaksi');
        } else {
            $decryptResult = $this->decrypt($data['idencrypt']);
            if (! $decryptResult['success']) {
                return $this->redirect(null, $decryptResult['error'], 'danger');
            }
            $id = $decryptResult['id'];
        }

        if (! $this->auth($data, 'approval')) {
            return $this->error($data, 'Not Authorized!', 'approval');
        }

        return $this->transaction(function () use ($id, $data) {

            $validator = Validator::make(request()->all(), PelunasanValidator::getApprovalValidationRules());

            if ($validator->fails()) {
                throw new \Exception('Data tidak valid: '.$validator->errors()->first());
            }

            $pelunasan = TrsPelunasan::find($id);
            if (! $pelunasan) {
                throw new \Exception('Data pelunasan tidak ditemukan');
            }

            PelunasanValidator::validatePelunasanIsPending($pelunasan);

            $action = request('action');
            $catatanApproval = request('catatan_approval', '');

            $updatedPelunasan = PelunasanProcessor::processApproval(
                $pelunasan,
                $action,
                $catatanApproval,
                $this->getUsername()
            );

            $actionType = $action == 'approve' ? 'APPROVED' : 'REJECTED';
            $username = $this->getUsername();
            $logMessage = "Pelunasan {$updatedPelunasan->{TrsPelunasan::FIELD_NOMOR_PINJAMAN}} {$actionType} by {$username}";
            if (! empty($catatanApproval)) {
                $logMessage .= " - Catatan: {$catatanApproval}";
            }
            $this->log('A', $data['dmenu'], $logMessage);

            $actionText = $action == 'approve' ? 'disetujui' : 'ditolak';

            return 'Pelunasan berhasil '.$actionText.'! Nomor: '.$updatedPelunasan->{TrsPelunasan::FIELD_NOMOR_PINJAMAN};
        }, $data, 'Pelunasan berhasil diproses');
    }
}
