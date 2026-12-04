<?php

namespace App\Http\Controllers;

use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Helpers\Koperasi\Generator\IdGenerator;
use App\Helpers\Koperasi\ValidationHelper;
use App\Models\MstPeriode;

class PeriodeController extends MSJBaseController
{
    public function index($data)
    {
        $data = $this->initialize($data);
        $data = array_merge($data, $this->initializeTableLayout($data));

        $query = MstPeriode::query();
        $query = $this->auth($data, null, $query);
        $collectionData = $query->get();

        foreach ($collectionData as $item) {
            $item->formatted_periode = $this->formatPeriode($item->periode_pencairan);
            if (strlen($item->periode_pencairan) >= 6) {
                $item->bulan = substr($item->periode_pencairan, 0, 2);
                $item->tahun = substr($item->periode_pencairan, 2, 4);
            }
        }

        $groupedByYear = $collectionData->groupBy(function ($item) {
            return strlen($item->periode_pencairan) >= 6 ? substr($item->periode_pencairan, 2, 4) : '0000';
        });

        $sortedYears = $groupedByYear->sortKeysDesc();

        $sortedYears = $sortedYears->map(function ($yearData) {
            return $yearData->sortBy(function ($item) {
                return strlen($item->periode_pencairan) >= 6 ? substr($item->periode_pencairan, 0, 2) : 99;
            })->values();
        });

        $data['table_detail'] = $sortedYears->flatten(1);
        $this->log('V', $data['dmenu'], 'Periode Pencairan List Accessed');

        return view($data['url'], $data);
    }

    public function add($data)
    {
        $data = $this->initialize($data);

        if (! $this->auth($data, 'add')) {
            return $this->error($data, 'Not Authorized!', 'add');
        }

        $data = array_merge($data, $this->initializeTableLayout($data));
        $this->log('V', $data['dmenu'], 'Periode Pencairan Add Form Accessed');

        return view($data['url'], $data);
    }

    public function store($data)
    {
        if (! $this->auth($data, 'store')) {
            return $this->error($data, 'Not Authorized!', 'store');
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

            $tahun = $validated['tahun'];
            $username = $this->getUsername();
            $created_periods = [];
            $existing_periods = [];

            $closedPeriods = $this->autoClosePastPeriods($tahun, $username);

            for ($bulan = 1; $bulan <= 12; $bulan++) {
                $periode_format = str_pad($bulan, 2, '0', STR_PAD_LEFT).$tahun;
                $existing = MstPeriode::where(MstPeriode::FIELD_PERIODE_PENCAIRAN, $periode_format)->first();

                if ($existing) {
                    $existing_periods[] = $periode_format;
                }
            }

            if (count($existing_periods) == 12) {
                throw new \Exception("Semua periode untuk tahun {$tahun} sudah ada");
            }

            for ($bulan = 1; $bulan <= 12; $bulan++) {
                $periode_format = str_pad($bulan, 2, '0', STR_PAD_LEFT).$tahun;

                if (in_array($periode_format, $existing_periods)) {
                    continue;
                }

                $id = IdGenerator::generate('periode', bulan: $bulan, tahun: (int) $tahun);

                $isActive = $this->determineInitialStatus($bulan, (int) $tahun);

                MstPeriode::create([
                    MstPeriode::FIELD_ID => $id,
                    MstPeriode::FIELD_PERIODE_PENCAIRAN => $periode_format,
                    MstPeriode::FIELD_ISACTIVE => $isActive,
                    MstPeriode::FIELD_USER_CREATE => $username,
                    MstPeriode::FIELD_USER_UPDATE => $username,
                ]);

                $created_periods[] = $periode_format;
            }

            $message = 'Berhasil membuat '.count($created_periods)." periode untuk tahun {$tahun}";

            if (count($existing_periods) > 0) {
                $message .= '. '.count($existing_periods).' periode sudah ada sebelumnya';
            }

            if (count($closedPeriods) > 0) {
                $message .= '. Auto-closed '.count($closedPeriods).' periode lama';
            }

            return $message;
        }, $data, 'Periode berhasil dibuat');
    }

    public function show($data)
    {
        $data = $this->initialize($data);
        $data = array_merge($data, $this->initializeTableLayout($data));

        $decryptResult = $this->decrypt($data['idencrypt']);
        if (! $decryptResult['success']) {
            return $this->redirect($data['url_menu'], $decryptResult['error'], 'danger');
        }

        $record = MstPeriode::find($decryptResult['id']);
        if (! $record) {
            return $this->error($data, 'Data periode tidak ditemukan!');
        }

        $data['list'] = $record;
        $this->log('V', $data['dmenu'], 'Periode Pencairan Show: '.$decryptResult['id']);

        return view($data['url'], $data);
    }

    public function edit($data)
    {
        $data = $this->initialize($data);

        if (! $this->auth($data, 'edit')) {
            return $this->error($data, 'Not Authorized!', 'edit');
        }

        $decryptResult = $this->decrypt($data['idencrypt']);
        if (! $decryptResult['success']) {
            return $this->redirect($data['url_menu'], $decryptResult['error'], 'danger');
        }

        $data = array_merge($data, $this->initializeTableLayout($data));

        $record = MstPeriode::find($decryptResult['id']);
        if (! $record) {
            return $this->redirect($data['url_menu'], 'Data periode tidak ditemukan', 'danger');
        }

        $data['list'] = $record;
        $this->log('V', $data['dmenu'], 'Periode Pencairan Edit Form: '.$decryptResult['id']);

        return view($data['url'], $data);
    }

    public function update($data)
    {
        if (! $this->auth($data, 'update')) {
            return $this->error($data, 'Not Authorized!', 'update');
        }

        $decryptResult = $this->decrypt($data['idencrypt']);
        if (! $decryptResult['success']) {
            return $this->redirect($data['url_menu'], $decryptResult['error'], 'danger');
        }

        return $this->transaction(function () use ($decryptResult, $data) {
            $validation = ValidationHelper::validate($data['dmenu'], $decryptResult['id']);
            if (! $validation['success']) {
                $errorMessage = $validation['errors']->first();

                return redirect()->back()
                    ->withInput()
                    ->with('message', $errorMessage)
                    ->with('class', 'danger');
            }
            $validated = $validation['data'];

            $periode = MstPeriode::find($decryptResult['id']);
            if (! $periode) {
                throw new \Exception('Data periode tidak ditemukan');
            }

            $updateData = $validated;
            $updateData[MstPeriode::FIELD_USER_UPDATE] = $this->getUsername();

            $periode->update($updateData);
        }, $data, 'Edit Data Periode Berhasil!');
    }

    public function destroy($data)
    {
        if (! $this->auth($data, 'delete')) {
            return $this->error($data, 'Not Authorized!', 'delete');
        }

        $decryptResult = $this->decrypt($data['idencrypt']);
        if (! $decryptResult['success']) {
            return $this->redirect($data['url_menu'], $decryptResult['error'], 'danger');
        }

        return $this->transaction(function () use ($decryptResult) {
            $currentPeriode = MstPeriode::find($decryptResult['id']);
            if (! $currentPeriode) {
                throw new \Exception('Data periode tidak ditemukan');
            }

            $wasActive = $currentPeriode->isactive == KoperasiConstants::VALUE_ACTIVE;
            $newStatus = $wasActive ? KoperasiConstants::VALUE_INACTIVE : KoperasiConstants::VALUE_ACTIVE;

            $currentPeriode->update([
                MstPeriode::FIELD_ISACTIVE => $newStatus,
                MstPeriode::FIELD_USER_UPDATE => $this->getUsername(),
            ]);

            $action = $wasActive ? 'dinonaktifkan' : 'diaktifkan';

            return "Data Periode berhasil {$action}!";
        }, $data, 'Data Periode berhasil diproses!');
    }

    public function getExportData(array $data): array
    {
        $query = MstPeriode::query()->orderBy(MstPeriode::FIELD_PERIODE_PENCAIRAN, 'desc');

        $collection = $query->get()->map(function ($periode) {
            $periodeArray = $periode->toArray();
            $periodeArray['formatted_periode'] = $this->formatPeriode($periode->periode_pencairan);

            return (object) $periodeArray;
        });

        $data['table_detail'] = $collection;

        return $data;
    }

    private function autoClosePastPeriods(string $targetYear, string $username): array
    {
        $currentDate = now();
        $currentMonth = $currentDate->format('m');
        $currentYear = $currentDate->format('Y');
        $targetYearInt = (int) $targetYear;
        $currentYearInt = (int) $currentYear;

        $closedPeriods = [];

        if ($targetYearInt > $currentYearInt) {
            $periodsToClose = MstPeriode::where('periode_pencairan', 'like', '%'.$currentYear)
                ->where('isactive', KoperasiConstants::VALUE_ACTIVE)
                ->get();
        } elseif ($targetYearInt == $currentYearInt) {
            $periodsToClose = MstPeriode::where(function ($query) use ($targetYear, $currentMonth) {
                $query->where('periode_pencairan', 'like', '%'.$targetYear)
                    ->where('periode_pencairan', '<', $currentMonth.$targetYear);
            })
                ->where('isactive', KoperasiConstants::VALUE_ACTIVE)
                ->get();
        } else {
            $periodsToClose = collect();
        }

        foreach ($periodsToClose as $periode) {
            $periode->update([
                MstPeriode::FIELD_ISACTIVE => KoperasiConstants::VALUE_INACTIVE,
                MstPeriode::FIELD_USER_UPDATE => $username,
            ]);
            $closedPeriods[] = $periode->periode_pencairan;
        }

        return $closedPeriods;
    }

    private function determineInitialStatus(int $bulan, int $tahun): string
    {
        $currentDate = now();
        $currentMonth = (int) $currentDate->format('m');
        $currentYear = (int) $currentDate->format('Y');

        if ($tahun < $currentYear) {
            return KoperasiConstants::VALUE_INACTIVE;
        } elseif ($tahun == $currentYear && $bulan < $currentMonth) {
            return KoperasiConstants::VALUE_INACTIVE;
        } else {
            return KoperasiConstants::VALUE_ACTIVE;
        }
    }
}
