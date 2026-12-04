<?php

namespace App\Http\Controllers;

use App\Helpers\Koperasi\Constants\EnumValues;
use App\Helpers\Koperasi\Constants\KoperasiConstants;
use App\Helpers\Koperasi\Generator\IdGenerator;
use App\Helpers\Koperasi\PaketHelper;
use App\Helpers\Koperasi\ValidationHelper;
use App\Models\TrsDebitKredit;
use Illuminate\Support\Facades\Storage;

class DebitkreditController extends MSJBaseController
{
    public function index($data)
    {
        $data = $this->initialize($data);
        $data = array_merge($data, $this->initializeTableLayout($data));

        // Get filter parameters with validation
        // Check if filter was explicitly applied by user
        $hasFilterApplied = request()->has('type') || request()->has('use_date_range') || request()->has('start_date') || request()->has('end_date');

        // Default to null (empty) - user must select from dropdown
        $selectedType = request('type'); // No default value - null if not provided

        // Check if date range checkbox is enabled
        $useDateRange = request('use_date_range', false);

        // Default behavior: if no filter applied, show current month data
        if (! $hasFilterApplied) {
            // No filter applied - default to current month
            $startDate = date('Y-m-01'); // First day of current month
            $endDate = date('Y-m-t'); // Last day of current month
        } else {
            // Filter was applied
            if ($useDateRange) {
                // Date range checkbox is checked - use the provided dates
                $startDate = request('start_date');
                $endDate = request('end_date');

                // If dates are empty but checkbox is checked, default to current month
                if (! $startDate && ! $endDate) {
                    $startDate = date('Y-m-01');
                    $endDate = date('Y-m-t');
                }
            } else {
                // Date range checkbox is NOT checked - show all transactions without date filter
                $startDate = null;
                $endDate = null;
            }
        }

        // Validate date format only if provided
        if ($startDate && ! strtotime($startDate)) {
            $startDate = null;
        }
        if ($endDate && ! strtotime($endDate)) {
            $endDate = null;
        }

        // Ensure end date is not before start date
        if ($startDate && $endDate && strtotime($startDate) > strtotime($endDate)) {
            $endDate = $startDate;
        }

        $data['selected_type'] = $selectedType; // Can be null if not selected
        $data['start_date'] = $startDate;
        $data['end_date'] = $endDate;
        $data['use_date_range'] = $useDateRange; // Checkbox state for date range

        // Type options for dropdown
        $data['type_options'] = [
            'all' => 'Semua Transaksi',
            'debit' => 'Debit Saja',
            'kredit' => 'Kredit Saja',
        ];

        // Get statistics for the selected date range and type
        // If no type selected, treat as 'all' for statistics calculation
        $typeForStats = $selectedType ?? 'all';
        $data['stats'] = $this->getFilteredStatistics($startDate, $endDate, $typeForStats);

        // Override paket_tersedia with current stock from sys_enum (for display only)
        $data['stats']['paket_tersedia'] = PaketHelper::get();

        $query = TrsDebitKredit::query()
            ->where(TrsDebitKredit::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE);

        // Filter by date range (only if dates are provided)
        if ($startDate && $endDate) {
            $query->whereBetween(TrsDebitKredit::FIELD_TANGGAL, [$startDate, $endDate]);
        } elseif ($startDate) {
            $query->where(TrsDebitKredit::FIELD_TANGGAL, '>=', $startDate);
        } elseif ($endDate) {
            $query->where(TrsDebitKredit::FIELD_TANGGAL, '<=', $endDate);
        }
        // If both dates are null, no date filter is applied (shows all transactions)

        // Filter by type (only if type is selected and not 'all')
        if ($selectedType && $selectedType !== 'all') {
            $query->where(TrsDebitKredit::FIELD_TYPE, $selectedType);
        }
        // If $selectedType is null or 'all', no type filter is applied

        $query = $this->search($query, [
            TrsDebitKredit::FIELD_KETERANGAN,
            TrsDebitKredit::FIELD_TYPE,
            TrsDebitKredit::FIELD_NOMINAL,
            TrsDebitKredit::FIELD_ID_TRANSAKSI,
        ]);

        $collection = $query->orderBy(TrsDebitKredit::FIELD_TANGGAL, 'desc')
            ->orderBy(TrsDebitKredit::FIELD_ID_TRANSAKSI, 'desc')
            ->get();

        $data['list'] = $this->paginate($collection);

        // Append filter parameters to pagination
        $appendParams = [];
        if (request('search')) {
            $appendParams['search'] = request('search');
        }

        // Only append filter params if filter was explicitly applied
        if ($hasFilterApplied) {
            // Append type if it was set in request (including empty string for "not selected")
            if (request()->has('type')) {
                // Only append if type is not empty (user selected something)
                if ($selectedType) {
                    $appendParams['type'] = $selectedType;
                }
            }
            // Always append checkbox state if filter was applied (to maintain state)
            if (request()->has('use_date_range')) {
                $appendParams['use_date_range'] = '1';
            } else {
                // If checkbox was not checked, explicitly set it to 0
                $appendParams['use_date_range'] = '0';
            }
            // Append dates only if checkbox is checked and dates were provided
            if ($useDateRange && $startDate && $endDate) {
                $appendParams['start_date'] = $startDate;
                $appendParams['end_date'] = $endDate;
            }
        }
        // If no filter applied, don't append anything (default behavior - current month)

        if (! empty($appendParams)) {
            $data['list']->appends($appendParams);
        }

        return view($data['url'], $data);
    }

    public function add($data)
    {
        $data = $this->initialize($data);

        if (! $this->auth($data, 'add')) {
            return $this->error($data, 'Not Authorized!', 'add');
        }

        $data = array_merge($data, $this->initializeTableLayout($data));
        $this->log('V', $data['dmenu'], 'Akses Form Tambah Debit Kredit');

        return view($data['url'], $data);
    }

    public function store($data)
    {
        if (! $this->auth($data, 'store')) {
            return $this->error($data, 'Not Authorized!', 'store');
        }

        $customMessages = [
            'tanggal.required' => 'Tanggal transaksi wajib diisi',
            'tanggal.date' => 'Format tanggal tidak valid',
            'type.required' => 'Tipe transaksi wajib dipilih',
            'type.in' => 'Tipe transaksi harus Debit atau Kredit',
            'nominal.required' => 'Nominal transaksi wajib diisi',
            'nominal.numeric' => 'Nominal harus berupa angka',
            'nominal.min' => 'Nominal minimal adalah Rp 1',
            'nominal.max' => 'Nominal maksimal adalah Rp 1.000.000.000 (1 Milyar)',
            'keterangan.required' => 'Keterangan transaksi wajib diisi',
            'keterangan.string' => 'Keterangan harus berupa teks',
            'keterangan.min' => 'Keterangan minimal 10 karakter',
            'keterangan.max' => 'Keterangan maksimal 500 karakter',
            'bukti_foto.mimes' => 'Format file harus PNG, JPG, JPEG, atau PDF',
            'bukti_foto.max' => 'Ukuran file maksimal 5 MB',
        ];

        $validation = ValidationHelper::validate($data['dmenu'], null, [], $customMessages);
        if (! $validation['success']) {
            $errorMessage = $validation['errors']->first();

            return redirect()->back()
                ->withInput()
                ->with('message', $errorMessage)
                ->with('class', 'danger');
        }
        $validated = $validation['data'];

        return $this->transaction(function () use ($validated) {
            $autoId = IdGenerator::generate('debitKredit', type: $validated['type']);

            $bukti_foto = null;
            if (request()->hasFile('bukti_foto')) {
                $file = request()->file('bukti_foto');
                $extension = strtolower($file->getClientOriginalExtension());

                // Choose storage directory based on file type
                $storageDir = in_array($extension, ['pdf'])
                    ? KoperasiConstants::UPLOAD_DIR_PDF_REKENING_KORAN
                    : KoperasiConstants::UPLOAD_DIR_DEBITKREDIT_GAMBAR;

                $bukti_foto = $file->store($storageDir, 'public');
            }

            TrsDebitKredit::create([
                TrsDebitKredit::FIELD_ID_TRANSAKSI => $autoId,
                TrsDebitKredit::FIELD_TANGGAL => $validated['tanggal'],
                TrsDebitKredit::FIELD_TYPE => $validated['type'],
                TrsDebitKredit::FIELD_NOMINAL => $validated['nominal'],
                TrsDebitKredit::FIELD_KETERANGAN => $validated['keterangan'],
                TrsDebitKredit::FIELD_BUKTI_FOTO => $bukti_foto,
                TrsDebitKredit::FIELD_ISACTIVE => KoperasiConstants::VALUE_ACTIVE,
                TrsDebitKredit::FIELD_USER_CREATE => $this->getUsername(),
                TrsDebitKredit::FIELD_USER_UPDATE => $this->getUsername(),
                TrsDebitKredit::FIELD_CREATED_AT => now(),
                TrsDebitKredit::FIELD_UPDATED_AT => now(),
            ]);

            $currentStock = PaketHelper::get();
            $nominalPerPaket = EnumValues::get('nominal_per_paket');

            $currentBalance = $currentStock * $nominalPerPaket;

            $newTransactionAmount = (float) $validated[TrsDebitKredit::FIELD_NOMINAL];
            $transactionType = $validated[TrsDebitKredit::FIELD_TYPE];

            if ($transactionType === KoperasiConstants::TRANSACTION_TYPE_DEBIT) {
                $updatedBalance = $currentBalance + $newTransactionAmount;
            } else {
                $updatedBalance = $currentBalance - $newTransactionAmount;
            }

            $newStock = (int) floor($updatedBalance / $nominalPerPaket);
            $newStock = max(0, $newStock);

            PaketHelper::update($newStock, $this->getUsername(), KoperasiConstants::PACKAGE_OP_SET);
        }, $data, 'Data berhasil ditambahkan');
    }

    public function show($data)
    {
        $data = $this->initialize($data);
        $data = array_merge($data, $this->initializeTableLayout($data));

        $decryptResult = $this->decrypt($data['idencrypt']);
        if (! $decryptResult['success']) {
            return $this->error($data, $decryptResult['error']);
        }

        $record = TrsDebitKredit::where(TrsDebitKredit::FIELD_ID_TRANSAKSI, $decryptResult['id'])->first();

        if (! $record) {
            return $this->redirect($data['url_menu'], 'Data tidak ditemukan', 'danger');
        }

        $data['table_detail'] = $record;

        return view($data['url'], $data);
    }

    public function edit($data)
    {
        $data = $this->initialize($data);
        $data = array_merge($data, $this->initializeTableLayout($data));

        $decryptResult = $this->decrypt($data['idencrypt']);
        if (! $decryptResult['success']) {
            return $this->error($data, $decryptResult['error']);
        }

        $record = TrsDebitKredit::where(TrsDebitKredit::FIELD_ID_TRANSAKSI, $decryptResult['id'])->first();

        if (! $record) {
            return $this->redirect($data['url_menu'], 'Data tidak ditemukan', 'danger');
        }

        $data['table_detail'] = $record;

        return view($data['url'], $data);
    }

    public function update($data)
    {
        $decryptResult = $this->decrypt($data['idencrypt']);
        if (! $decryptResult['success']) {
            return $this->redirect($data['url_menu'], $decryptResult['error'], 'danger');
        }

        $customMessages = [
            'tanggal.required' => 'Tanggal transaksi wajib diisi',
            'tanggal.date' => 'Format tanggal tidak valid',
            'type.required' => 'Tipe transaksi wajib dipilih',
            'type.in' => 'Tipe transaksi harus Debit atau Kredit',
            'nominal.required' => 'Nominal transaksi wajib diisi',
            'nominal.numeric' => 'Nominal harus berupa angka',
            'nominal.min' => 'Nominal minimal adalah Rp 1',
            'nominal.max' => 'Nominal maksimal adalah Rp 1.000.000.000 (1 Milyar)',
            'keterangan.required' => 'Keterangan transaksi wajib diisi',
            'keterangan.string' => 'Keterangan harus berupa teks',
            'keterangan.min' => 'Keterangan minimal 10 karakter',
            'keterangan.max' => 'Keterangan maksimal 500 karakter',
            'bukti_foto.mimes' => 'Format file harus PNG, JPG, JPEG, atau PDF',
            'bukti_foto.max' => 'Ukuran file maksimal 5 MB',
        ];

        $validation = ValidationHelper::validate($data['dmenu'], null, [], $customMessages);
        if (! $validation['success']) {
            $errorMessage = $validation['errors']->first();

            return redirect()->back()
                ->withInput()
                ->with('message', $errorMessage)
                ->with('class', 'danger');
        }
        $validated = $validation['data'];

        return $this->transaction(function () use ($decryptResult, $validated) {
            $debitKredit = TrsDebitKredit::where(TrsDebitKredit::FIELD_ID_TRANSAKSI, $decryptResult['id'])->first();

            if (! $debitKredit) {
                throw new \Exception('Data tidak ditemukan');
            }

            $oldAmount = (float) $debitKredit->{TrsDebitKredit::FIELD_NOMINAL};
            $oldType = $debitKredit->{TrsDebitKredit::FIELD_TYPE};

            $bukti_foto = $debitKredit->{TrsDebitKredit::FIELD_BUKTI_FOTO};
            if (request()->hasFile('bukti_foto')) {
                if ($debitKredit->{TrsDebitKredit::FIELD_BUKTI_FOTO} && Storage::disk('public')->exists($debitKredit->{TrsDebitKredit::FIELD_BUKTI_FOTO})) {
                    Storage::disk('public')->delete($debitKredit->{TrsDebitKredit::FIELD_BUKTI_FOTO});
                }

                $file = request()->file('bukti_foto');
                $extension = strtolower($file->getClientOriginalExtension());

                // Choose storage directory based on file type
                $storageDir = in_array($extension, ['pdf'])
                    ? KoperasiConstants::UPLOAD_DIR_PDF_REKENING_KORAN
                    : KoperasiConstants::UPLOAD_DIR_DEBITKREDIT_GAMBAR;

                $bukti_foto = $file->store($storageDir, 'public');
            }

            $debitKredit->update([
                TrsDebitKredit::FIELD_TANGGAL => $validated['tanggal'],
                TrsDebitKredit::FIELD_TYPE => $validated['type'],
                TrsDebitKredit::FIELD_NOMINAL => $validated['nominal'],
                TrsDebitKredit::FIELD_KETERANGAN => $validated['keterangan'],
                TrsDebitKredit::FIELD_BUKTI_FOTO => $bukti_foto,
                TrsDebitKredit::FIELD_USER_UPDATE => $this->getUsername(),
                TrsDebitKredit::FIELD_UPDATED_AT => now(),
            ]);

            $currentStock = PaketHelper::get();
            $nominalPerPaket = EnumValues::get('nominal_per_paket');

            $newAmount = (float) $validated[TrsDebitKredit::FIELD_NOMINAL];
            $newType = $validated[TrsDebitKredit::FIELD_TYPE];

            $currentBalance = $currentStock * $nominalPerPaket;

            if ($oldType === KoperasiConstants::TRANSACTION_TYPE_DEBIT) {
                $currentBalance -= $oldAmount;
            } else {
                $currentBalance += $oldAmount;
            }

            if ($newType === KoperasiConstants::TRANSACTION_TYPE_DEBIT) {
                $currentBalance += $newAmount;
            } else {
                $currentBalance -= $newAmount;
            }

            $newStock = (int) floor($currentBalance / $nominalPerPaket);
            $newStock = max(0, $newStock);

            PaketHelper::update($newStock, $this->getUsername(), KoperasiConstants::PACKAGE_OP_SET);
        }, $data, 'Data berhasil diperbarui');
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
            $debitKredit = TrsDebitKredit::where(TrsDebitKredit::FIELD_ID_TRANSAKSI, $decryptResult['id'])->first();

            if (! $debitKredit) {
                throw new \Exception('Data tidak ditemukan');
            }

            if ($debitKredit->{TrsDebitKredit::FIELD_BUKTI_FOTO} && Storage::exists('public/'.$debitKredit->{TrsDebitKredit::FIELD_BUKTI_FOTO})) {
                Storage::delete('public/'.$debitKredit->{TrsDebitKredit::FIELD_BUKTI_FOTO});
            }

            $debitKredit->update([
                TrsDebitKredit::FIELD_ISACTIVE => KoperasiConstants::VALUE_INACTIVE,
                TrsDebitKredit::FIELD_USER_UPDATE => $this->getUsername(),
                TrsDebitKredit::FIELD_UPDATED_AT => now(),
            ]);

            $currentStock = PaketHelper::get();
            $nominalPerPaket = EnumValues::get('nominal_per_paket');

            $deletedAmount = (float) $debitKredit->{TrsDebitKredit::FIELD_NOMINAL};
            $deletedType = $debitKredit->{TrsDebitKredit::FIELD_TYPE};

            $currentBalance = $currentStock * $nominalPerPaket;

            if ($deletedType === KoperasiConstants::TRANSACTION_TYPE_DEBIT) {
                $currentBalance -= $deletedAmount;
            } else {
                $currentBalance += $deletedAmount;
            }

            $newStock = (int) floor($currentBalance / $nominalPerPaket);
            $newStock = max(0, $newStock);

            PaketHelper::update($newStock, $this->getUsername(), KoperasiConstants::PACKAGE_OP_SET);
        }, $data, 'Data berhasil dihapus');
    }

    public function getExportData(array $data): array
    {
        $query = TrsDebitKredit::query()
            ->where(TrsDebitKredit::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
            ->orderBy(TrsDebitKredit::FIELD_TANGGAL, 'desc')
            ->orderBy(TrsDebitKredit::FIELD_ID_TRANSAKSI, 'desc');

        $collection = $query->get();

        $data['table_detail'] = $collection;

        return $data;
    }

    /**
     * Get filtered statistics based on date range and type
     */
    private function getFilteredStatistics(?string $startDate, ?string $endDate, string $type): array
    {
        try {
            $query = TrsDebitKredit::query()
                ->where(TrsDebitKredit::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE);

            // Apply date range filter (only if dates are provided)
            if ($startDate && $endDate) {
                $query->whereBetween(TrsDebitKredit::FIELD_TANGGAL, [$startDate, $endDate]);
            } elseif ($startDate) {
                $query->where(TrsDebitKredit::FIELD_TANGGAL, '>=', $startDate);
            } elseif ($endDate) {
                $query->where(TrsDebitKredit::FIELD_TANGGAL, '<=', $endDate);
            }
            // If both dates are null, no date filter is applied (shows all transactions)

            $stats = [
                'debit_bulan_ini' => 0,
                'kredit_bulan_ini' => 0,
                'paket_tersedia' => 0,
                'saldo_saat_ini' => 0,
            ];

            if ($type === 'all' || $type === 'debit') {
                $stats['debit_bulan_ini'] = (clone $query)
                    ->where(TrsDebitKredit::FIELD_TYPE, 'debit')
                    ->sum(TrsDebitKredit::FIELD_NOMINAL) ?? 0;
            }

            if ($type === 'all' || $type === 'kredit') {
                $stats['kredit_bulan_ini'] = (clone $query)
                    ->where(TrsDebitKredit::FIELD_TYPE, 'kredit')
                    ->sum(TrsDebitKredit::FIELD_NOMINAL) ?? 0;
            }

            // Calculate current balance
            $stats['saldo_saat_ini'] = $this->calculateCurrentBalance($startDate, $endDate);

            return $stats;
        } catch (\Exception $e) {
            // Return default stats if error occurs
            return [
                'debit_bulan_ini' => 0,
                'kredit_bulan_ini' => 0,
                'paket_tersedia' => 0,
                'saldo_saat_ini' => 0,
            ];
        }
    }

    /**
     * Calculate current balance based on the formula:
     * Previous month balance (sum(debit) - sum(kredit)) + current month debit - current month kredit
     */
    private function calculateCurrentBalance(?string $startDate, ?string $endDate): float
    {
        try {
            // If no date range provided, calculate balance from all transactions
            if (! $startDate && ! $endDate) {
                $allDebit = TrsDebitKredit::query()
                    ->where(TrsDebitKredit::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
                    ->where(TrsDebitKredit::FIELD_TYPE, 'debit')
                    ->sum(TrsDebitKredit::FIELD_NOMINAL) ?? 0;

                $allKredit = TrsDebitKredit::query()
                    ->where(TrsDebitKredit::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
                    ->where(TrsDebitKredit::FIELD_TYPE, 'kredit')
                    ->sum(TrsDebitKredit::FIELD_NOMINAL) ?? 0;

                return (float) ($allDebit - $allKredit);
            }

            // Use startDate for calculation, or endDate if startDate is null
            $dateForCalculation = $startDate ?? $endDate;
            $startDateObj = new \DateTime($dateForCalculation);
            $previousMonthStart = (clone $startDateObj)->modify('first day of previous month')->format('Y-m-01');
            $previousMonthEnd = (clone $startDateObj)->modify('last day of previous month')->format('Y-m-t');

            // Calculate previous balance (sum(debit) - sum(kredit)) before the date range
            $dateThreshold = $startDate ?? $endDate;
            $previousMonthDebit = TrsDebitKredit::query()
                ->where(TrsDebitKredit::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
                ->where(TrsDebitKredit::FIELD_TYPE, 'debit')
                ->where(TrsDebitKredit::FIELD_TANGGAL, '<', $dateThreshold)
                ->sum(TrsDebitKredit::FIELD_NOMINAL) ?? 0;

            $previousMonthKredit = TrsDebitKredit::query()
                ->where(TrsDebitKredit::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
                ->where(TrsDebitKredit::FIELD_TYPE, 'kredit')
                ->where(TrsDebitKredit::FIELD_TANGGAL, '<', $dateThreshold)
                ->sum(TrsDebitKredit::FIELD_NOMINAL) ?? 0;

            $previousBalance = $previousMonthDebit - $previousMonthKredit;

            // Calculate current period transactions
            if ($startDate && $endDate) {
                $currentPeriodDebit = TrsDebitKredit::query()
                    ->where(TrsDebitKredit::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
                    ->where(TrsDebitKredit::FIELD_TYPE, 'debit')
                    ->whereBetween(TrsDebitKredit::FIELD_TANGGAL, [$startDate, $endDate])
                    ->sum(TrsDebitKredit::FIELD_NOMINAL) ?? 0;

                $currentPeriodKredit = TrsDebitKredit::query()
                    ->where(TrsDebitKredit::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
                    ->where(TrsDebitKredit::FIELD_TYPE, 'kredit')
                    ->whereBetween(TrsDebitKredit::FIELD_TANGGAL, [$startDate, $endDate])
                    ->sum(TrsDebitKredit::FIELD_NOMINAL) ?? 0;
            } elseif ($startDate) {
                $currentPeriodDebit = TrsDebitKredit::query()
                    ->where(TrsDebitKredit::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
                    ->where(TrsDebitKredit::FIELD_TYPE, 'debit')
                    ->where(TrsDebitKredit::FIELD_TANGGAL, '>=', $startDate)
                    ->sum(TrsDebitKredit::FIELD_NOMINAL) ?? 0;

                $currentPeriodKredit = TrsDebitKredit::query()
                    ->where(TrsDebitKredit::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
                    ->where(TrsDebitKredit::FIELD_TYPE, 'kredit')
                    ->where(TrsDebitKredit::FIELD_TANGGAL, '>=', $startDate)
                    ->sum(TrsDebitKredit::FIELD_NOMINAL) ?? 0;
            } else {
                // Only endDate provided
                $currentPeriodDebit = TrsDebitKredit::query()
                    ->where(TrsDebitKredit::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
                    ->where(TrsDebitKredit::FIELD_TYPE, 'debit')
                    ->where(TrsDebitKredit::FIELD_TANGGAL, '<=', $endDate)
                    ->sum(TrsDebitKredit::FIELD_NOMINAL) ?? 0;

                $currentPeriodKredit = TrsDebitKredit::query()
                    ->where(TrsDebitKredit::FIELD_ISACTIVE, KoperasiConstants::VALUE_ACTIVE)
                    ->where(TrsDebitKredit::FIELD_TYPE, 'kredit')
                    ->where(TrsDebitKredit::FIELD_TANGGAL, '<=', $endDate)
                    ->sum(TrsDebitKredit::FIELD_NOMINAL) ?? 0;
            }

            // Calculate current balance using the formula
            $currentBalance = $previousBalance + $currentPeriodDebit - $currentPeriodKredit;

            return (float) $currentBalance;
        } catch (\Exception $e) {
            return 0.0;
        }
    }
}
