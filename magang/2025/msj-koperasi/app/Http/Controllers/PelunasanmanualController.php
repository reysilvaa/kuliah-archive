<?php

namespace App\Http\Controllers;

use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Helpers\Koperasi\Pelunasan\PelunasanCalculator;
use App\Helpers\Koperasi\Pelunasan\PelunasanProcessor;
use App\Helpers\Koperasi\Pelunasan\PelunasanRepositories;
use App\Helpers\Koperasi\Pelunasan\PelunasanValidator;
use App\Models\TrsPelunasan;
use App\Models\TrsPinjaman;
use Illuminate\Support\Facades\Validator;

class PelunasanmanualController extends MSJBaseController
{
    public function index($data)
    {
        $data = $this->initialize($data);
        $data = array_merge($data, $this->initializeTableLayout($data));

        if (! $this->auth($data, 'view')) {
            return $this->error($data, 'Not Authorized!', 'Pelunasan Manual List');
        }

        $userNikResult = $this->getCurrentUserNik($data);
        if (! $userNikResult['success']) {
            return $this->error($data, $userNikResult['error']);
        }

        $currentUserNik = $userNikResult['nik'];

        $searchTerm = request('search');
        $collectionData = PelunasanRepositories::getLoansForMemberWithSearch($currentUserNik, $searchTerm);

        $data['list'] = $this->paginate($collectionData, 10);

        $this->log('R', $data['dmenu'], 'Pelunasan Manual List Accessed');

        return view($data['url'], $data);
    }

    public function show($data)
    {
        $data = $this->initialize($data);
        $data = array_merge($data, $this->initializeTableLayout($data));

        $decryptResult = $this->decrypt($data['idencrypt']);
        if (! $decryptResult['success']) {
            return $this->error($data, $decryptResult['error']);
        }

        $nomorPinjaman = $decryptResult['id'];

        $userNikResult = $this->getCurrentUserNik($data);
        if (! $userNikResult['success']) {
            return $this->error($data, $userNikResult['error']);
        }

        $currentUserNik = $userNikResult['nik'];

        try {
            
            $pinjaman = PelunasanValidator::validatePinjamanForPelunasan($nomorPinjaman, $currentUserNik, true);
            
            if ($pinjaman->{TrsPinjaman::FIELD_STATUS} !== KoperasiConstants::STATUS_FINISHED) {
                PelunasanValidator::validateHasUnpaidCicilan($nomorPinjaman, $currentUserNik);
            }
        } catch (\Exception $e) {
            return $this->error($data, $e->getMessage());
        }

        $cicilanData = PelunasanRepositories::getCicilanData($nomorPinjaman, $currentUserNik);
        $pelunasanExisting = PelunasanRepositories::getExistingPelunasan($nomorPinjaman, $currentUserNik);

        $perhitunganPelunasan = PelunasanCalculator::calculatePelunasanDetails($cicilanData);

        $approvalHistory = [];
        $pelunasanForHistory = PelunasanRepositories::getExistingPelunasan($nomorPinjaman, $currentUserNik, ['pending', 'approve', 'rejected']);
        if ($pelunasanForHistory) {
            $approvalHistory = \App\Helpers\Koperasi\Pelunasan\PelunasanHelper::getApprovalHistory($pelunasanForHistory, $data['dmenu']);
        }

        $data['pinjaman'] = $pinjaman;
        $data['cicilan_data'] = $cicilanData;
        $data['perhitungan'] = $perhitunganPelunasan;
        $data['pelunasan_existing'] = $pelunasanExisting;
        $data['approval_history'] = $approvalHistory;

        $this->log('R', $data['dmenu'], 'Pelunasan Manual Show: '.$nomorPinjaman);

        return view($data['url'], $data);
    }

    public function store($data)
    {
        if (! $this->auth($data, 'add')) {
            return $this->redirect(null, 'Not Authorized!', 'danger');
        }

        $userNikResult = $this->getCurrentUserNik($data);
        if (! $userNikResult['success']) {
            return $this->redirect(null, $userNikResult['error'], 'danger');
        }

        $currentUserNik = $userNikResult['nik'];

        $validator = Validator::make(request()->all(), PelunasanValidator::getStoreValidationRules());
        if ($validator->fails()) {
            $errorMessage = $validator->errors()->first();

            return redirect()->back()
                ->withInput()
                ->with('message', 'Data tidak valid: '.$errorMessage)
                ->with('class', 'danger');
        }

        return $this->transaction(function () use ($data, $currentUserNik) {
            return $this->processPelunasanManual($data, $currentUserNik);
        }, $data, 'Pengajuan pelunasan manual berhasil dikirim! Menunggu persetujuan admin.');
    }

    private function processPelunasanManual(array $data, string $currentUserNik): bool
    {
        $nomorPinjaman = request('nomor_pinjaman');

        PelunasanValidator::validatePinjamanForPelunasan($nomorPinjaman, $currentUserNik);

        // Check for existing rejected pelunasan for resubmission
        $rejectedPelunasan = PelunasanRepositories::getExistingPelunasan($nomorPinjaman, $currentUserNik, ['rejected']);
        
        // Validate no existing pending/approved pelunasan
        PelunasanValidator::validateNoExistingPelunasan($nomorPinjaman, $currentUserNik);

        PelunasanValidator::validatePelunasanAmount($nomorPinjaman, $currentUserNik, (float) request('total_pelunasan'));

        $buktiPath = $this->uploadBuktiPelunasan($nomorPinjaman);

        if ($rejectedPelunasan) {
            // Update existing rejected pelunasan for resubmission (keep same ID)
            $this->updateRejectedPelunasan($data, $rejectedPelunasan, $buktiPath);
        } else {
            // Create new pelunasan record
            $this->createPelunasanRecord($data, $nomorPinjaman, $currentUserNik, $buktiPath);
        }

        return true;
    }

    private function updateRejectedPelunasan(array $data, TrsPelunasan $rejectedPelunasan, ?string $buktiPath): void
    {
        $updateData = [
            TrsPelunasan::FIELD_NOMINAL => request('total_pelunasan'),
            TrsPelunasan::FIELD_BUKTI => $buktiPath,
            TrsPelunasan::FIELD_STS => 'pending',
        ];

        PelunasanRepositories::update($rejectedPelunasan, $updateData, $data['user_login']->username ?? 'system');
    }

    private function uploadBuktiPelunasan(string $nomorPinjaman): ?string
    {
        if (! request()->hasFile('bukti_pelunasan')) {
            return null;
        }

        $file = request()->file('bukti_pelunasan');
        $fileName = 'pelunasan_'.$nomorPinjaman.'_'.time().'.'.$file->getClientOriginalExtension();

        return $file->storeAs(KoperasiConstants::UPLOAD_DIR_PELUNASAN, $fileName, 'public');
    }

    private function createPelunasanRecord(array $data, string $nomorPinjaman, string $currentUserNik, ?string $buktiPath): void
    {

        $idTransaksi = PelunasanProcessor::generatePelunasanId();
        $periodePelunasan = PelunasanProcessor::getPeriodePelunasan($nomorPinjaman, $currentUserNik);

        $pelunasanData = [
            TrsPelunasan::FIELD_ID_TRANSAKSI => $idTransaksi,
            TrsPelunasan::FIELD_NOMOR_PINJAMAN => $nomorPinjaman,
            TrsPelunasan::FIELD_NIK => $currentUserNik,
            TrsPelunasan::FIELD_PERIODE => $periodePelunasan,
            TrsPelunasan::FIELD_NOMINAL => request('total_pelunasan'),
            TrsPelunasan::FIELD_BUKTI => $buktiPath,
            TrsPelunasan::FIELD_STS => 'pending',
        ];

        PelunasanRepositories::create($pelunasanData, $data['user_login']->username ?? 'system');
    }
}
